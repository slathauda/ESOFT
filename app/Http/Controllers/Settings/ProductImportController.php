<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Jobs\ProductImportJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductImportController extends Controller
{
    public function index(Request $request)
    {
        $jobId = $request->query('jobId');
        return view('settings.products.import', compact('jobId'));
    }

    public function template(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Products');

        // Header row
        $headers = ['Product Name', 'Category', 'Subcategory', 'Brand', 'Description'];
        foreach ($headers as $col => $header) {
            $cellRef = chr(65 + $col) . '1';
            $sheet->setCellValue($cellRef, $header);
        }

        // Header styles
        $headerStyle = [
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2563EB']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1D4ED8']]],
        ];
        $sheet->getStyle('A1:E1')->applyFromArray($headerStyle);

        // Hint row (row 2)
        $hints = [
            'e.g. Samsung Galaxy S24',
            'e.g. Electronics',
            'e.g. Smartphones (leave blank if none)',
            'e.g. Samsung (leave blank if none)',
            'Optional description',
        ];
        foreach ($hints as $col => $hint) {
            $cellRef = chr(65 + $col) . '2';
            $sheet->setCellValue($cellRef, $hint);
        }
        $hintStyle = [
            'font'      => ['italic' => true, 'color' => ['rgb' => '6B7280']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F9FAFB']],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']]],
        ];
        $sheet->getStyle('A2:E2')->applyFromArray($hintStyle);

        // Data area borders from row 3 to row 500
        $dataStyle = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']]],
        ];
        $sheet->getStyle('A3:E500')->applyFromArray($dataStyle);

        // Column widths
        $widths = ['A' => 35, 'B' => 20, 'C' => 20, 'D' => 20, 'E' => 40];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Freeze header
        $sheet->freezePane('A3');

        $writer = new Xlsx($spreadsheet);
        // Avoid StreamedResponse::withHeaders() incompatibilities across Symfony versions.
        $response = new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        });
        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment; filename="products_import_template.xlsx"');

        return $response;
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:10240',
        ], [
            'file.required' => 'Please select an Excel file to upload.',
            'file.mimes'    => 'Only .xlsx or .xls files are accepted.',
            'file.max'      => 'File size must not exceed 10 MB.',
        ]);

        $jobId = (string) Str::uuid();
        $path  = $request->file('file')->storeAs('imports/product-imports', $jobId . '.xlsx');

        // Seed initial progress state so the UI can poll immediately
        Cache::put("product_import:{$jobId}", [
            'status'            => 'queued',
            'total'             => 0,
            'processed'         => 0,
            'inserted'          => 0,
            'updated'           => 0,
            'skipped_duplicates'=> 0,
            'error_count'       => 0,
            'errors'            => [],
        ], now()->addHours(2));

        ProductImportJob::dispatch($jobId, $path);

        return redirect()->route('settings.products.import', ['jobId' => $jobId])
            ->with('upload_success', 'File uploaded. Import is being processed.');
    }

    public function progress(string $jobId): JsonResponse
    {
        $data = Cache::get("product_import:{$jobId}");

        if (! $data) {
            return response()->json(['status' => 'not_found'], 404);
        }

        return response()->json($data);
    }
}
