<?php

namespace App\Jobs;

use App\Models\Grn;
use App\Models\Product;
use App\Models\StockTransaction;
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

class OpeningBalanceImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;
    public int $tries   = 1;

    private const CACHE_TTL        = 7200;
    private const PROGRESS_BATCH   = 10;
    private const MAX_ERRORS_SHOWN = 50;

    private static array $expectedHeaders = [
        'product name',
        'category',
        'subcategory',
        'brand',
        'quantity',
        'cost price',
        'selling price',
    ];

    public function __construct(
        private readonly string $jobId,
        private readonly string $filePath,
        private readonly int    $supplierId,
    ) {}

    public function handle(): void
    {
        $cacheKey = "ob_import:{$this->jobId}";

        $this->updateCache($cacheKey, ['status' => 'processing']);

        try {
            $absolutePath = Storage::path($this->filePath);

            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($absolutePath);

            $sheet = $spreadsheet->getActiveSheet();
            $rows  = $sheet->toArray(null, true, true, false);

            if (empty($rows)) {
                $this->updateCache($cacheKey, ['status' => 'failed', 'message' => 'The uploaded file is empty.']);
                return;
            }

            // Validate + map header row
            $headerRow   = array_map(fn($h) => strtolower(trim((string) $h)), $rows[0]);
            $headerIndex = $this->buildHeaderIndex($headerRow);

            if (is_string($headerIndex)) {
                $this->updateCache($cacheKey, ['status' => 'failed', 'message' => $headerIndex]);
                return;
            }

            $sampleHint = 'e.g. samsung galaxy s24';
            $dataRows   = array_slice($rows, 1);

            $totalValid = count(array_filter($dataRows, function ($r) use ($headerIndex, $sampleHint) {
                $name = trim((string) ($r[$headerIndex['product name']] ?? ''));
                return $name !== '' && strtolower($name) !== $sampleHint;
            }));

            if ($totalValid === 0) {
                $this->updateCache($cacheKey, [
                    'status'  => 'failed',
                    'message' => 'No data rows found in the file. Please fill in at least one product row.',
                ]);
                return;
            }

            $this->updateCache($cacheKey, ['status' => 'processing', 'total' => $totalValid]);

            // Pre-load categories for lookup
            $categoryMap = DB::table('categories')->pluck('id', DB::raw('LOWER(name)'))->all();
            $subCategoryMap = DB::table('sub_categories')->pluck(
                'id',
                DB::raw('CONCAT(LOWER(name),":",category_id)')
            )->all();
            $brandMap = DB::table('brands')->pluck(
                'id',
                DB::raw('CONCAT(LOWER(name),":",category_id)')
            )->all();

            $inserted  = 0;
            $errors    = [];
            $processed = 0;

            DB::transaction(function () use (
                $dataRows, $headerIndex, $sampleHint, $totalValid,
                $categoryMap, $subCategoryMap, $brandMap, $cacheKey,
                &$inserted, &$errors, &$processed
            ) {
                // Generate GRN number
                $latestId  = Grn::latest('id')->value('id') ?? 0;
                $grnNumber = 'OB-' . str_pad($latestId + 1, 4, '0', STR_PAD_LEFT);

                $grn = Grn::create([
                    'grn_number'  => $grnNumber,
                    'supplier_id' => $this->supplierId,
                    'grn_date'    => now()->toDateString(),
                ]);

                foreach ($dataRows as $rowNum => $row) {
                    $originalRowNum = $rowNum + 2;

                    $productName  = trim((string) ($row[$headerIndex['product name']] ?? ''));
                    $categoryName = trim((string) ($row[$headerIndex['category']] ?? ''));
                    $subCategoryName = trim((string) ($row[$headerIndex['subcategory']] ?? ''));
                    $brandName = trim((string) ($row[$headerIndex['brand']] ?? ''));
                    $quantityRaw  = trim((string) ($row[$headerIndex['quantity']] ?? ''));
                    $costRaw      = trim((string) ($row[$headerIndex['cost price']] ?? ''));
                    $sellingRaw   = trim((string) ($row[$headerIndex['selling price']] ?? ''));

                    // Skip blank / hint rows
                    if ($productName === '' || strtolower($productName) === $sampleHint) {
                        continue;
                    }

                    // --- Validate required fields ---
                    if ($categoryName === '') {
                        $this->addError($errors, "Row {$originalRowNum}: Category is required for product \"{$productName}\".");
                        $processed++;
                        $this->maybePushProgress($cacheKey, $processed, $totalValid, $inserted, count($errors), $errors);
                        continue;
                    }

                    if ($subCategoryName === '') {
                        $this->addError($errors, "Row {$originalRowNum}: Subcategory is required for product \"{$productName}\".");
                        $processed++;
                        $this->maybePushProgress($cacheKey, $processed, $totalValid, $inserted, count($errors), $errors);
                        continue;
                    }

                    if ($brandName === '') {
                        $this->addError($errors, "Row {$originalRowNum}: Brand is required for product \"{$productName}\".");
                        $processed++;
                        $this->maybePushProgress($cacheKey, $processed, $totalValid, $inserted, count($errors), $errors);
                        continue;
                    }

                    if (! is_numeric($quantityRaw) || (int) $quantityRaw < 1) {
                        $this->addError($errors, "Row {$originalRowNum}: Quantity must be a positive integer (got \"{$quantityRaw}\").");
                        $processed++;
                        $this->maybePushProgress($cacheKey, $processed, $totalValid, $inserted, count($errors), $errors);
                        continue;
                    }

                    if (! is_numeric($costRaw) || (float) $costRaw < 0) {
                        $this->addError($errors, "Row {$originalRowNum}: Cost Price must be a non-negative number (got \"{$costRaw}\").");
                        $processed++;
                        $this->maybePushProgress($cacheKey, $processed, $totalValid, $inserted, count($errors), $errors);
                        continue;
                    }

                    if (! is_numeric($sellingRaw) || (float) $sellingRaw < 0) {
                        $this->addError($errors, "Row {$originalRowNum}: Selling Price must be a non-negative number (got \"{$sellingRaw}\").");
                        $processed++;
                        $this->maybePushProgress($cacheKey, $processed, $totalValid, $inserted, count($errors), $errors);
                        continue;
                    }

                    // --- Resolve category ---
                    $categoryId = $categoryMap[strtolower($categoryName)] ?? null;
                    if (! $categoryId) {
                        $this->addError($errors, "Row {$originalRowNum}: Category \"{$categoryName}\" not found in the system.");
                        $processed++;
                        $this->maybePushProgress($cacheKey, $processed, $totalValid, $inserted, count($errors), $errors);
                        continue;
                    }

                    // --- Resolve subcategory + brand within the selected category ---
                    $subCategoryKey = strtolower($subCategoryName) . ':' . $categoryId;
                    $subCategoryId = $subCategoryMap[$subCategoryKey] ?? null;
                    if (! $subCategoryId) {
                        $this->addError($errors, "Row {$originalRowNum}: Subcategory \"{$subCategoryName}\" not found for category \"{$categoryName}\".");
                        $processed++;
                        $this->maybePushProgress($cacheKey, $processed, $totalValid, $inserted, count($errors), $errors);
                        continue;
                    }

                    $brandKey = strtolower($brandName) . ':' . $categoryId;
                    $brandId = $brandMap[$brandKey] ?? null;
                    if (! $brandId) {
                        $this->addError($errors, "Row {$originalRowNum}: Brand \"{$brandName}\" not found for category \"{$categoryName}\".");
                        $processed++;
                        $this->maybePushProgress($cacheKey, $processed, $totalValid, $inserted, count($errors), $errors);
                        continue;
                    }

                    // --- Resolve product (name + category + subcategory + brand) ---
                    $product = Product::whereRaw('LOWER(name) = ?', [strtolower($productName)])
                        ->where('category_id', $categoryId)
                        ->where('sub_category_id', $subCategoryId)
                        ->where('brand_id', $brandId)
                        ->first();

                    if (! $product) {
                        $this->addError($errors, "Row {$originalRowNum}: Product \"{$productName}\" not found for Category \"{$categoryName}\", Subcategory \"{$subCategoryName}\", Brand \"{$brandName}\". Please import the product first.");
                        $processed++;
                        $this->maybePushProgress($cacheKey, $processed, $totalValid, $inserted, count($errors), $errors);
                        continue;
                    }

                    // --- Create GRN item ---
                    $grnItem = $grn->grnItems()->create([
                        'product_id'    => $product->id,
                        'cost_price'    => (float) $costRaw,
                        'selling_price' => (float) $sellingRaw,
                        'quantity'      => (int) $quantityRaw,
                    ]);

                    // --- Create stock transaction (type=in) —
                    // NO SupplierPayable is created; opening balances are pre-existing stock.
                    StockTransaction::create([
                        'product_id'     => $product->id,
                        'reference_type' => Grn::class,
                        'reference_id'   => $grn->id,
                        'grn_item_id'    => $grnItem->id,
                        'type'           => 'in',
                        'cost_price'     => (float) $costRaw,
                        'selling_price'  => (float) $sellingRaw,
                        'quantity'       => (int) $quantityRaw,
                    ]);

                    $inserted++;
                    $processed++;
                    $this->maybePushProgress($cacheKey, $processed, $totalValid, $inserted, count($errors), $errors);
                }
            });

            Cache::put($cacheKey, [
                'status'      => 'completed',
                'total'       => $totalValid,
                'processed'   => $processed,
                'inserted'    => $inserted,
                'error_count' => count($errors),
                'errors'      => $errors,
            ], now()->addSeconds(self::CACHE_TTL));

        } catch (Throwable $e) {
            Log::error("OpeningBalanceImportJob: fatal error for job {$this->jobId}: " . $e->getMessage());
            Cache::put($cacheKey, [
                'status'      => 'failed',
                'message'     => 'Import failed: ' . $e->getMessage(),
                'total'       => 0,
                'processed'   => 0,
                'inserted'    => 0,
                'error_count' => 1,
                'errors'      => [$e->getMessage()],
            ], now()->addSeconds(self::CACHE_TTL));
        } finally {
            Storage::delete($this->filePath);
        }
    }

    // ── Helpers ────────────────────────────────────────────────────────────────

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
            if (! $found) {
                return "Invalid template: required column \"{$expected}\" not found. Please use the provided Opening Balance template.";
            }
        }
        return $map;
    }

    private function addError(array &$errors, string $message): void
    {
        if (count($errors) < self::MAX_ERRORS_SHOWN) {
            $errors[] = $message;
        }
    }

    private function updateCache(string $cacheKey, array $data): void
    {
        $current = Cache::get($cacheKey, []);
        Cache::put($cacheKey, array_merge($current, $data), now()->addSeconds(self::CACHE_TTL));
    }

    private function maybePushProgress(
        string $cacheKey,
        int    $processed,
        int    $total,
        int    $inserted,
        int    $errorCount,
        array  $errors,
    ): void {
        if ($processed % self::PROGRESS_BATCH === 0 || $processed === $total) {
            Cache::put($cacheKey, [
                'status'      => 'processing',
                'total'       => $total,
                'processed'   => $processed,
                'inserted'    => $inserted,
                'error_count' => $errorCount,
                'errors'      => $errors,
            ], now()->addSeconds(self::CACHE_TTL));
        }
    }
}
