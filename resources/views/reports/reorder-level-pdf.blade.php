<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Reorder Level Report</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9pt;
            color: #1f2937;
            background: #ffffff;
        }

        /* ── Page header ── */
        .page-header {
            border-bottom: 2px solid #d97706;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .page-header h1 {
            font-size: 16pt;
            font-weight: bold;
            color: #92400e;
            margin-bottom: 2px;
        }

        .page-header .meta {
            font-size: 8pt;
            color: #6b7280;
        }

        /* ── Summary box ── */
        .summary-box {
            background-color: #fffbeb;
            border: 1px solid #fcd34d;
            border-radius: 4px;
            padding: 8px 12px;
            margin-bottom: 16px;
        }

        .summary-box .summary-text {
            font-size: 10pt;
            font-weight: bold;
            color: #92400e;
        }

        .summary-box .summary-sub {
            font-size: 8pt;
            color: #b45309;
            margin-top: 2px;
        }

        /* ── Supplier section ── */
        .supplier-section {
            margin-bottom: 18px;
            page-break-inside: avoid;
        }

        .supplier-header {
            background-color: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-bottom: none;
            padding: 6px 10px;
            border-radius: 4px 4px 0 0;
        }

        .supplier-header .supplier-name {
            font-size: 10pt;
            font-weight: bold;
            color: #374151;
            display: inline;
        }

        .supplier-header .item-count {
            font-size: 8pt;
            color: #6b7280;
            float: right;
        }

        /* ── Table ── */
        table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #e5e7eb;
            border-top: none;
            border-radius: 0 0 4px 4px;
        }

        thead tr {
            background-color: #f9fafb;
        }

        thead th {
            padding: 6px 8px;
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #6b7280;
            border-bottom: 1px solid #e5e7eb;
        }

        thead th.right { text-align: right; }
        thead th.left  { text-align: left; }

        tbody tr { border-bottom: 1px solid #f3f4f6; }
        tbody tr:last-child { border-bottom: none; }

        tbody tr.out-of-stock { background-color: #fef2f2; }
        tbody tr.low-stock    { background-color: #fffbeb; }

        tbody td {
            padding: 6px 8px;
            vertical-align: top;
        }

        td.right { text-align: right; }
        td.left  { text-align: left; }

        .product-name {
            font-weight: bold;
            color: #111827;
        }

        .product-desc {
            font-size: 7.5pt;
            color: #9ca3af;
            margin-top: 1px;
        }

        .badge-out {
            background-color: #fee2e2;
            color: #b91c1c;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 7.5pt;
            font-weight: bold;
        }

        .badge-low {
            background-color: #fef3c7;
            color: #92400e;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 7.5pt;
            font-weight: bold;
        }

        .gap-value {
            color: #dc2626;
            font-weight: bold;
        }

        /* ── Empty state ── */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #6b7280;
            font-size: 10pt;
        }

        /* ── Footer ── */
        .page-footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            border-top: 1px solid #e5e7eb;
            padding: 5px 0;
            font-size: 7.5pt;
            color: #9ca3af;
            text-align: center;
        }
    </style>
</head>
<body>

    <div class="page-footer">
        Generated on {{ now()->format('d M Y, h:i A') }} &nbsp;|&nbsp; Reorder Level Report
    </div>

    {{-- Header --}}
    <div class="page-header">
        <h1>Reorder Level Report</h1>
        <div class="meta">
            Generated on {{ now()->format('d M Y, h:i A') }}
            &nbsp;&middot;&nbsp;
            Products at or below their configured reorder level, grouped by supplier
        </div>
    </div>

    {{-- Summary --}}
    <div class="summary-box">
        @if($totalProducts > 0)
            <div class="summary-text">{{ $totalProducts }} {{ Str::plural('product', $totalProducts) }} need reordering</div>
            <div class="summary-sub">These products are at or below their configured reorder level.</div>
        @else
            <div class="summary-text" style="color:#065f46;">All products are above their reorder levels</div>
            <div class="summary-sub" style="color:#059669;">No action required at this time.</div>
        @endif
    </div>

    @if($groupedBySupplier->isEmpty())
        <div class="empty-state">All products are above their reorder levels. Nothing to reorder.</div>
    @else
        @foreach($groupedBySupplier as $supplierName => $rows)
            <div class="supplier-section">
                <div class="supplier-header">
                    <span class="supplier-name">{{ $supplierName }}</span>
                    <span class="item-count">{{ $rows->count() }} {{ Str::plural('item', $rows->count()) }}</span>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th class="left" style="width:32%">Product</th>
                            <th class="left" style="width:15%">Category</th>
                            <th class="right" style="width:14%">Current Stock</th>
                            <th class="right" style="width:14%">Reorder Level</th>
                            <th class="right" style="width:11%">Gap</th>
                            <th class="right" style="width:14%">Last GRN Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr class="{{ $row['current_stock'] <= 0 ? 'out-of-stock' : 'low-stock' }}">
                                <td class="left">
                                    <div class="product-name">{{ $row['product']->name }}</div>
                                    @if($row['product']->description)
                                        <div class="product-desc">{{ Str::limit($row['product']->description, 60) }}</div>
                                    @endif
                                </td>
                                <td class="left" style="color:#4b5563;">{{ $row['product']->category?->name ?? '—' }}</td>
                                <td class="right">
                                    @if($row['current_stock'] <= 0)
                                        <span class="badge-out">Out of Stock</span>
                                    @else
                                        <span class="badge-low">{{ number_format($row['current_stock']) }}</span>
                                    @endif
                                </td>
                                <td class="right" style="color:#374151;font-weight:bold;">{{ number_format($row['reorder_level']) }}</td>
                                <td class="right"><span class="gap-value">+{{ number_format($row['stock_gap']) }}</span></td>
                                <td class="right" style="color:#6b7280;">
                                    {{ $row['last_grn_date'] ? \Carbon\Carbon::parse($row['last_grn_date'])->format('d M Y') : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    @endif

</body>
</html>
