<?php

namespace App\Jobs;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SubCategory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class ProductImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;
    public int $tries   = 1;

    private const CACHE_TTL        = 7200; // 2 hours
    private const PROGRESS_BATCH   = 10;   // write to cache every N rows
    private const MAX_ERRORS_SHOWN = 50;

    private static array $expectedHeaders = [
        'product name',
        'category',
        'subcategory',
        'brand',
        'description',
    ];

    public function __construct(
        private readonly string $jobId,
        private readonly string $filePath,
    ) {}

    public function handle(): void
    {
        $cacheKey = "product_import:{$this->jobId}";

        $this->updateCache($cacheKey, ['status' => 'processing']);

        try {
            $absolutePath = Storage::path($this->filePath);

            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($absolutePath);

            $sheet = $spreadsheet->getActiveSheet();
            $rows  = $sheet->toArray(null, true, true, false);

            if (empty($rows)) {
                $this->updateCache($cacheKey, [
                    'status'  => 'failed',
                    'message' => 'The uploaded file is empty.',
                ]);
                return;
            }

            // Validate header row (row index 0)
            $headerRow   = array_map(fn($h) => strtolower(trim((string) $h)), $rows[0]);
            $headerIndex = $this->buildHeaderIndex($headerRow);

            if (is_string($headerIndex)) {
                $this->updateCache($cacheKey, [
                    'status'  => 'failed',
                    'message' => $headerIndex,
                ]);
                return;
            }

            // Determine data rows (skip row 0 = headers, row 1 = hint row if it looks like hints)
            $dataRows   = array_slice($rows, 1);
            $sampleHint = 'e.g. samsung galaxy s24';

            // Exclude the template hint row + blank product name rows from totals,
            // so `processed` reaches `total` and the progress bar completes cleanly.
            $totalValid = count(array_filter($dataRows, function ($r) use ($headerIndex, $sampleHint) {
                $productName = trim((string) ($r[$headerIndex['product name']] ?? ''));
                if ($productName === '') {
                    return false;
                }
                return strtolower($productName) !== $sampleHint;
            }));

            $this->updateCache($cacheKey, [
                'status' => 'processing',
                'total'  => $totalValid,
            ]);

            // Preload lookups to minimise DB queries in the loop
            $categoryCache    = [];
            $subCategoryCache = [];
            $brandCache       = [];

            // Dedupe set for within-file duplicates
            $seenInFile = [];

            $inserted          = 0;
            $updated           = 0;
            $skippedDuplicates = 0;
            $errors            = [];
            $processed         = 0;

            foreach ($dataRows as $rowNum => $row) {
                $originalRowNum = $rowNum + 2; // +1 header +1 for 1-based

                $productName  = trim((string) ($row[$headerIndex['product name']] ?? ''));
                $categoryName = trim((string) ($row[$headerIndex['category']] ?? ''));
                $subCatName   = trim((string) ($row[$headerIndex['subcategory']] ?? ''));
                $brandName    = trim((string) ($row[$headerIndex['brand']] ?? ''));
                $description  = trim((string) ($row[$headerIndex['description']] ?? ''));

                // Skip blank rows and the sample hint row
                if ($productName === '' || strtolower($productName) === $sampleHint) {
                    continue;
                }

                // Required fields validation
                if ($categoryName === '') {
                    if (count($errors) < self::MAX_ERRORS_SHOWN) {
                        $errors[] = "Row {$originalRowNum}: Category is required for product \"{$productName}\".";
                    }
                    $processed++;
                    $this->maybePushProgress($cacheKey, $processed, $totalValid, $inserted, $updated, $skippedDuplicates, count($errors), $errors);
                    continue;
                }

                try {
                    // Resolve/create related entities (cached per job)
                    $category    = $this->resolveCategory($categoryName, $categoryCache);
                    $subCategory = $this->resolveSubCategory($subCatName, $category->id, $subCategoryCache);
                    $brand       = $this->resolveBrand($brandName, $category->id, $brandCache);

                    // Build dedupe composite key
                    $dedupeKey = strtolower(implode('|', [
                        $productName,
                        $category->name,
                        $subCategory?->name ?? '',
                        $brand?->name ?? '',
                    ]));

                    // Check within-file duplicates
                    if (isset($seenInFile[$dedupeKey])) {
                        if (count($errors) < self::MAX_ERRORS_SHOWN) {
                            $errors[] = "Row {$originalRowNum}: Duplicate within file — \"{$productName}\" with same category/subcategory/brand already appeared in this import (skipped).";
                        }
                        $skippedDuplicates++;
                        $processed++;
                        $this->maybePushProgress($cacheKey, $processed, $totalValid, $inserted, $updated, $skippedDuplicates, count($errors), $errors);
                        continue;
                    }
                    $seenInFile[$dedupeKey] = true;

                    // Check existing product in DB (case-insensitive name match with same category/subcategory/brand)
                    $existing = Product::whereRaw('LOWER(name) = ?', [strtolower($productName)])
                        ->where('category_id', $category->id)
                        ->where(function ($q) use ($subCategory) {
                            if ($subCategory) {
                                $q->where('sub_category_id', $subCategory->id);
                            } else {
                                $q->whereNull('sub_category_id');
                            }
                        })
                        ->where(function ($q) use ($brand) {
                            if ($brand) {
                                $q->where('brand_id', $brand->id);
                            } else {
                                $q->whereNull('brand_id');
                            }
                        })
                        ->first();

                    if ($existing) {
                        // Update description if provided and different
                        if ($description !== '' && $existing->description !== $description) {
                            $existing->update(['description' => $description]);
                            $updated++;
                        }
                        $skippedDuplicates++;
                    } else {
                        Product::create([
                            'name'            => $productName,
                            'category_id'     => $category->id,
                            'sub_category_id' => $subCategory?->id,
                            'brand_id'        => $brand?->id,
                            'description'     => $description !== '' ? $description : null,
                        ]);
                        $inserted++;
                    }
                } catch (Throwable $e) {
                    Log::warning("ProductImportJob: row {$originalRowNum} failed: " . $e->getMessage());
                    if (count($errors) < self::MAX_ERRORS_SHOWN) {
                        $errors[] = "Row {$originalRowNum}: " . $e->getMessage();
                    }
                }

                $processed++;
                $this->maybePushProgress($cacheKey, $processed, $totalValid, $inserted, $updated, $skippedDuplicates, count($errors), $errors);
            }

            // Final state
            Cache::put($cacheKey, [
                'status'            => 'completed',
                'total'             => $totalValid,
                'processed'         => $processed,
                'inserted'          => $inserted,
                'updated'           => $updated,
                'skipped_duplicates'=> $skippedDuplicates,
                'error_count'       => count($errors),
                'errors'            => $errors,
            ], now()->addSeconds(self::CACHE_TTL));

        } catch (Throwable $e) {
            Log::error("ProductImportJob: fatal error for job {$this->jobId}: " . $e->getMessage());
            Cache::put($cacheKey, [
                'status'            => 'failed',
                'message'           => 'Import failed: ' . $e->getMessage(),
                'total'             => 0,
                'processed'         => 0,
                'inserted'          => 0,
                'updated'           => 0,
                'skipped_duplicates'=> 0,
                'error_count'       => 1,
                'errors'            => [$e->getMessage()],
            ], now()->addSeconds(self::CACHE_TTL));
        } finally {
            // Clean up uploaded file
            Storage::delete($this->filePath);
        }
    }

    // ── Helpers ────────────────────────────────────────────────────────────────

    /** Returns a header-name => column-index map, or an error string. */
    private function buildHeaderIndex(array $headerRow): array|string
    {
        $map = [];
        foreach (self::$expectedHeaders as $expected) {
            $found = false;
            foreach ($headerRow as $idx => $actual) {
                if (strtolower(trim($actual)) === $expected) {
                    $map[$expected] = $idx;
                    $found = true;
                    break;
                }
            }
            if (! $found && in_array($expected, ['product name', 'category'], true)) {
                return "Invalid template: required column \"{$expected}\" not found in header row. Please use the provided template.";
            }
            if (! $found) {
                // Optional column: default to a non-existent index so reads return null safely
                $map[$expected] = -1;
            }
        }
        return $map;
    }

    private function resolveCategory(string $name, array &$cache): Category
    {
        $key = strtolower($name);
        if (! isset($cache[$key])) {
            $cache[$key] = Category::firstOrCreate(
                ['name' => $name],
                ['name' => $name]
            );
        }
        return $cache[$key];
    }

    private function resolveSubCategory(?string $name, int $categoryId, array &$cache): ?SubCategory
    {
        if ($name === null || $name === '') {
            return null;
        }
        $key = $categoryId . '|' . strtolower($name);
        if (! isset($cache[$key])) {
            $cache[$key] = SubCategory::firstOrCreate(
                ['category_id' => $categoryId, 'name' => $name],
                ['category_id' => $categoryId, 'name' => $name]
            );
        }
        return $cache[$key];
    }

    private function resolveBrand(?string $name, int $categoryId, array &$cache): ?Brand
    {
        if ($name === null || $name === '') {
            return null;
        }
        $key = $categoryId . '|' . strtolower($name);
        if (! isset($cache[$key])) {
            $cache[$key] = Brand::firstOrCreate(
                ['category_id' => $categoryId, 'name' => $name],
                ['category_id' => $categoryId, 'name' => $name]
            );
        }
        return $cache[$key];
    }

    private function updateCache(string $cacheKey, array $data): void
    {
        $current = Cache::get($cacheKey, []);
        Cache::put($cacheKey, array_merge($current, $data), now()->addSeconds(self::CACHE_TTL));
    }

    private function maybePushProgress(
        string $cacheKey,
        int $processed,
        int $total,
        int $inserted,
        int $updated,
        int $skippedDuplicates,
        int $errorCount,
        array $errors,
    ): void {
        if ($processed % self::PROGRESS_BATCH === 0 || $processed === $total) {
            Cache::put($cacheKey, [
                'status'            => 'processing',
                'total'             => $total,
                'processed'         => $processed,
                'inserted'          => $inserted,
                'updated'           => $updated,
                'skipped_duplicates'=> $skippedDuplicates,
                'error_count'       => $errorCount,
                'errors'            => $errors,
            ], now()->addSeconds(self::CACHE_TTL));
        }
    }
}
