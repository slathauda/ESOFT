<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Jobs\OpeningBalanceImportJob;
use App\Models\Supplier;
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

class OpeningBalanceImportController extends Controller
{
    public function index(Request $request)
    {
        $suppliers = Supplier::orderBy('name')->get();
        $obJobId   = $request->query('obJobId');

        return view('settings.opening-balance.import', compact('suppliers', 'obJobId'));
    }

    public function template(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Opening Balances');

        // Header row (used for matching products during import)
        $headers = [
            'Product Name',
            'Category',
            'Subcategory',
            'Brand',
            'Quantity',
            'Cost Price',
            'Selling Price',
        ];
        foreach ($headers as $col => $header) {
            $sheet->setCellValue(chr(65 + $col) . '1', $header);
        }

        $headerStyle = [
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '047857']]],
        ];
        $sheet->getStyle('A1:G1')->applyFromArray($headerStyle);

        // Hint row
        $hints = [
            'e.g. Samsung Galaxy S24',
            'e.g. Electronics',
            'e.g. Smartphones',
            'e.g. Samsung',
            'e.g. 50',
            'e.g. 1500.00',
            'e.g. 2000.00',
        ];
        foreach ($hints as $col => $hint) {
            $sheet->setCellValue(chr(65 + $col) . '2', $hint);
        }
        $hintStyle = [
            'font'      => ['italic' => true, 'color' => ['rgb' => '6B7280']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0FDF4']],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1FAE5']]],
        ];
        $sheet->getStyle('A2:G2')->applyFromArray($hintStyle);

        // Data area
        $dataStyle = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']]],
        ];
        $sheet->getStyle('A3:G500')->applyFromArray($dataStyle);

        // Column widths
        $widths = [
            'A' => 35, // Product Name
            'B' => 22, // Category
            'C' => 22, // Subcategory
            'D' => 18, // Brand
            'E' => 14, // Quantity
            'F' => 16, // Cost Price
            'G' => 16, // Selling Price
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->freezePane('A3');

        $writer   = new Xlsx($spreadsheet);
        $response = new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        });
        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment; filename="opening_balance_template.xlsx"');

        return $response;
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'file'        => 'required|file|mimes:xlsx,xls|max:10240',
        ], [
            'supplier_id.required' => 'Please select a supplier.',
            'supplier_id.exists'   => 'The selected supplier is invalid.',
            'file.required'        => 'Please select an Excel file to upload.',
            'file.mimes'           => 'Only .xlsx or .xls files are accepted.',
            'file.max'             => 'File size must not exceed 10 MB.',
        ]);

        $jobId = (string) Str::uuid();
        $path  = $request->file('file')->storeAs('imports/opening-balance', $jobId . '.xlsx');

        Cache::put("ob_import:{$jobId}", [
            'status'      => 'queued',
            'total'       => 0,
            'processed'   => 0,
            'inserted'    => 0,
            'error_count' => 0,
            'errors'      => [],
        ], now()->addHours(2));

        OpeningBalanceImportJob::dispatch($jobId, $path, (int) $request->supplier_id);

        return redirect()->route('settings.opening-balance.import', ['obJobId' => $jobId])
            ->with('ob_upload_success', 'File uploaded. Opening balance import is being processed.');
    }

    public function progress(string $jobId): JsonResponse
    {
        $data = Cache::get("ob_import:{$jobId}");

        if (! $data) {
            return response()->json(['status' => 'not_found'], 404);
        }

        return response()->json($data);
    }
}
