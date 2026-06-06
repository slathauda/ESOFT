<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        @page {
            margin: {{ $pagePadding }};
            size: {{ $cssPageSize }};
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: DejaVu Sans, Arial, sans-serif;
        }

        body {
            font-size: 8pt;
            color: #1f2937;
            background: #ffffff;
        }

        /* ── Accent bar (A4/wide only) ── */
        .accent-bar {
            background-color: #2563eb;
            height: 4pt;
            margin-bottom: 10pt;
        }

        /* ── Two-column header (A4/wide) ── */
        .header-table {
            display: table;
            width: 100%;
            margin-bottom: 10pt;
            border-bottom: 1.5px solid #e5e7eb;
            padding-bottom: 8pt;
        }

        .header-cell-left {
            display: table-cell;
            width: 55%;
            vertical-align: middle;
        }

        .header-cell-right {
            display: table-cell;
            width: 45%;
            vertical-align: middle;
            text-align: right;
        }

        .header-logo img {
            max-height: 42pt;
            max-width: 110pt;
        }

        .header-company-text {
            font-size: 7.5pt;
            color: #6b7280;
            margin-top: 4pt;
            white-space: pre-line;
            line-height: 1.6;
        }

        .invoice-wordmark {
            font-size: 20pt;
            font-weight: bold;
            color: #2563eb;
            letter-spacing: 0.08em;
            line-height: 1;
        }

        .invoice-number-wide {
            font-size: 9pt;
            font-weight: bold;
            color: #111827;
            margin-top: 5pt;
        }

        .invoice-meta-wide {
            font-size: 7.5pt;
            color: #6b7280;
            margin-top: 2pt;
            line-height: 1.6;
        }

        /* ── Stacked header (thermal) ── */
        .logo-block {
            text-align: center;
            margin-bottom: 5pt;
        }

        .logo-block img {
            max-height: 40pt;
            max-width: 100%;
        }

        .header-block {
            text-align: center;
            font-size: 7.5pt;
            color: #6b7280;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 4pt;
            margin-bottom: 5pt;
            white-space: pre-line;
            line-height: 1.6;
        }

        .invoice-title-thermal {
            text-align: center;
            font-size: 11pt;
            font-weight: bold;
            color: #1f2937;
            letter-spacing: 0.1em;
            margin: 5pt 0 3pt 0;
        }

        .invoice-number {
            font-size: 9pt;
            font-weight: bold;
            color: #111827;
            text-align: center;
        }

        .invoice-meta {
            margin-bottom: 6pt;
            line-height: 1.5;
        }

        .invoice-meta-sub {
            font-size: 7pt;
            color: #6b7280;
            margin-top: 1.5pt;
            text-align: center;
        }

        /* ── Section / field labels ── */
        .section-label,
        .customer-label,
        .payment-label {
            font-size: 6.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #6b7280;
            margin-bottom: 3pt;
            margin-top: 2pt;
        }

        /* ── Customer block ── */
        .customer-block {
            border: 1px solid #e5e7eb;
            border-radius: 3pt;
            padding: 5pt 7pt;
            margin-bottom: 8pt;
            font-size: 7.5pt;
            color: #374151;
            line-height: 1.6;
        }

        .customer-name {
            font-weight: bold;
            color: #111827;
        }

        /* ── Items table ── */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        .items-table {
            margin-bottom: 8pt;
        }

        .items-table thead th {
            font-size: 6.5pt;
            text-transform: uppercase;
            color: #374151;
            border-bottom: 1px solid #d1d5db;
            border-top: 1px solid #d1d5db;
            padding: 4pt 4pt;
            text-align: left;
            font-weight: bold;
            letter-spacing: 0.04em;
        }

        .items-table thead th.col-right {
            text-align: right;
        }

        .items-table tbody td {
            font-size: 8pt;
            padding: 4pt 4pt;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: top;
            color: #1f2937;
        }

        .items-table tbody td.col-right {
            text-align: right;
        }

        /* ── Totals layout (A4: right-half; thermal: full-width) ── */
        .totals-outer {
            display: table;
            width: 100%;
        }

        .totals-spacer {
            display: table-cell;
            width: 50%;
        }

        .totals-inner {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }

        .totals-table {
            width: 100%;
            margin-top: 0;
            margin-bottom: 0;
        }

        .totals-table td {
            font-size: 8pt;
            padding: 2pt 3pt;
            color: #374151;
        }

        .totals-table td.col-right {
            text-align: right;
        }

        .totals-sub td {
            color: #6b7280;
            font-size: 7.5pt;
        }

        .totals-grand td {
            font-size: 10pt;
            font-weight: bold;
            color: #111827;
            border-top: 1.5px solid #374151;
            padding-top: 4pt;
            padding-bottom: 2pt;
        }

        /* ── Payment ── */
        .payment-badge {
            display: inline-block;
            background-color: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            border-radius: 3pt;
            font-size: 7pt;
            font-weight: bold;
            padding: 1.5pt 5pt;
            margin-top: 2pt;
        }

        .payment-split-row td {
            font-size: 7.5pt;
            color: #374151;
            padding: 1.5pt 3pt;
        }

        /* ── Footer ── */
        .footer-block {
            border-top: 1px solid #e5e7eb;
            padding-top: 6pt;
            margin-top: 10pt;
            font-size: 7pt;
            color: #9ca3af;
            text-align: center;
            white-space: pre-line;
            line-height: 1.6;
        }

        @if($settings['paper_width'] <= 80)
        /* ── Thermal compact overrides ── */
        .section-label,
        .customer-label,
        .payment-label { margin-bottom: 1pt; margin-top: 1pt; }
        .customer-block { padding: 3pt 4pt; margin-bottom: 4pt; }
        .invoice-title-thermal { margin: 3pt 0 2pt 0; font-size: 10pt; }
        .invoice-meta { margin-bottom: 3pt; }
        .items-table { margin-bottom: 4pt; }
        .items-table thead th { padding: 2pt 2pt; }
        .items-table tbody td { padding: 2pt 2pt; }
        .totals-table td { padding: 1pt 2pt; }
        .totals-grand td { padding-top: 2pt; padding-bottom: 1pt; font-size: 9pt; }
        .footer-block { margin-top: 5pt; padding-top: 3pt; }
        @endif
    </style>
</head>
<body>

@if($settings['paper_width'] > 80)
{{-- ══════════════════════════════════════════ --}}
{{--   WIDE PAPER LAYOUT (A4, half_letter)      --}}
{{-- ══════════════════════════════════════════ --}}

    {{-- Accent bar --}}
    <div class="accent-bar"></div>

    {{-- Two-column header --}}
    <div class="header-table">
        <div class="header-cell-left">
            @if($settings['show_logo'] && $logoBase64)
            <div class="header-logo">
                <img src="{{ $logoBase64 }}" alt="Logo">
            </div>
            @endif
            @if($settings['show_header'] && $settings['header_text'])
            <div class="header-company-text">{{ $settings['header_text'] }}</div>
            @endif
        </div>
        <div class="header-cell-right">
            <div class="invoice-wordmark">INVOICE</div>
            <div class="invoice-number-wide">{{ $invoice->invoice_number }}</div>
            <div class="invoice-meta-wide">
                {{ $invoice->created_at?->format('d M Y, H:i') ?? $invoice->invoice_date?->format('d M Y') }}<br>
                @if($invoice->user?->name)
                Billed by: {{ $invoice->user->name }}
                @endif
            </div>
        </div>
    </div>

@else
{{-- ══════════════════════════════════════════ --}}
{{--   THERMAL LAYOUT (50mm, 80mm)             --}}
{{-- ══════════════════════════════════════════ --}}

    @if($settings['show_logo'] && $logoBase64)
    <div class="logo-block">
        <img src="{{ $logoBase64 }}" alt="Logo">
    </div>
    @endif

    @if($settings['show_header'] && $settings['header_text'])
    <div class="header-block">{{ $settings['header_text'] }}</div>
    @endif

    <div class="invoice-title-thermal">INVOICE</div>

    <div class="invoice-meta">
        <div class="invoice-number">{{ $invoice->invoice_number }}</div>
        <div class="invoice-meta-sub">
            {{ $invoice->created_at?->format('Y-m-d h:i:s A') ?? $invoice->invoice_date?->format('Y-m-d') }}
            @if($invoice->user?->name)
                &nbsp;·&nbsp; {{ $invoice->user->name }}
            @endif
        </div>
    </div>

@endif
{{-- ── End header branch ── --}}

{{-- ── Customer info ── --}}
@if($settings['show_customer_info'] && ($invoice->customer_name || $invoice->customer_contact || $invoice->customer_address))
<div class="customer-label">Bill To</div>
<div class="customer-block">
    @if($invoice->customer_name)
    <div class="customer-name">{{ $invoice->customer_name }}</div>
    @endif
    @if($invoice->customer_contact)
    <div>{{ $invoice->customer_contact }}</div>
    @endif
    @if($invoice->customer_address)
    <div>{{ $invoice->customer_address }}</div>
    @endif
    @if($invoice->customer_note)
    <div style="color:#9ca3af; margin-top:2pt;">{{ $invoice->customer_note }}</div>
    @endif
</div>
@endif

{{-- ── Items table ── --}}
<div class="section-label">Items</div>
@php $hasItemDiscount = $invoice->invoiceItems->where('discount', '>', 0)->isNotEmpty(); @endphp
<table class="items-table">
    <thead>
        <tr>
            @if($settings['show_item_code'])
            <th @if($settings['paper_width'] > 80) style="background-color:#f3f4f6;" @endif>Code</th>
            @endif
            <th @if($settings['paper_width'] > 80) style="background-color:#f3f4f6;" @endif>Item</th>
            <th class="col-right" @if($settings['paper_width'] > 80) style="background-color:#f3f4f6;" @endif>Qty</th>
            <th class="col-right" @if($settings['paper_width'] > 80) style="background-color:#f3f4f6;" @endif>Unit Price</th>
            @if($settings['paper_width'] > 80 && $hasItemDiscount)
            <th class="col-right" style="background-color:#f3f4f6;">Disc</th>
            @endif
            <th class="col-right" @if($settings['paper_width'] > 80) style="background-color:#f3f4f6;" @endif>Total</th>
        </tr>
    </thead>
    <tbody>
        @foreach($invoice->invoiceItems as $item)
        <tr @if($settings['paper_width'] > 80 && $loop->even) style="background-color:#f9fafb;" @endif>
            @if($settings['show_item_code'])
            <td style="color:#9ca3af;">{{ $item->product->barcode ?? '—' }}</td>
            @endif
            <td>
                {{ $item->product->name }}
                @if($item->product->brand)
                <br><span style="font-size:6.5pt; color:#9ca3af;">{{ $item->product->brand->name }}</span>
                @endif
                @if($settings['show_product_description'] && $item->product->description)
                <br><span style="font-size:6.5pt; color:#9ca3af;">{{ $item->product->description }}</span>
                @endif
                @if($settings['paper_width'] <= 80 && $item->discount > 0)
                <br><span style="font-size:6pt; color:#ef4444;">-{{ number_format($item->discount, 2) }}@if($item->item_discount_percentage) ({{ $item->item_discount_percentage }}%)@endif</span>
                @endif
            </td>
            <td class="col-right">{{ $item->quantity }}</td>
            <td class="col-right">{{ number_format($item->selling_price, 2) }}</td>
            @if($settings['paper_width'] > 80 && $hasItemDiscount)
            <td class="col-right">
                @if($item->discount > 0)
                −{{ number_format($item->discount, 2) }}@if($item->item_discount_percentage) ({{ $item->item_discount_percentage }}%)@endif
                @else
                —
                @endif
            </td>
            @endif
            <td class="col-right">{{ number_format($item->total, 2) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

{{-- ══════════════════════════════════════════════════════════════ --}}
{{--   TOTALS + PAYMENT — wide: right half; thermal: full width    --}}
{{-- ══════════════════════════════════════════════════════════════ --}}

@if($settings['paper_width'] > 80)

    {{-- Wide: totals in right 50% --}}
    <div class="totals-outer">
        <div class="totals-spacer"></div>
        <div class="totals-inner">
            <table class="totals-table">
                @if($invoice->total_discount > 0)
                <tr class="totals-sub">
                    <td>Subtotal</td>
                    <td class="col-right">Rs. {{ number_format($invoice->subtotal, 2) }}</td>
                </tr>
                <tr class="totals-sub">
                    <td>Discount @if($invoice->discount_type === 'percentage')({{ $invoice->discount_percentage }}%)@endif</td>
                    <td class="col-right">− Rs. {{ number_format($invoice->total_discount, 2) }}</td>
                </tr>
                @endif
                @if($invoice->return_amount > 0)
                <tr class="totals-sub">
                    <td>Return Credit</td>
                    <td class="col-right">− Rs. {{ number_format($invoice->return_amount, 2) }}</td>
                </tr>
                @endif
                <tr class="totals-grand">
                    <td>TOTAL</td>
                    <td class="col-right">Rs. {{ number_format($invoice->total_amount, 2) }}</td>
                </tr>
            </table>
        </div>
    </div>

    {{-- Wide: payment in right 50% --}}
    @if($invoice->invoicePayments->count() > 1 || $invoice->payment_method)
    <div class="totals-outer">
        <div class="totals-spacer"></div>
        <div class="totals-inner">
            <div class="payment-label">Payment</div>
            @if($invoice->invoicePayments->count() > 1)
                <table style="width:100%; margin-bottom:4pt;">
                    @foreach($invoice->invoicePayments as $payment)
                    <tr class="payment-split-row">
                        <td>{{ ucwords(str_replace('_', ' ', $payment->payment_method)) }}</td>
                        <td style="text-align:right;">Rs. {{ number_format($payment->amount, 2) }}</td>
                    </tr>
                    @endforeach
                </table>
            @else
                <div><span class="payment-badge">Paid via {{ ucwords(str_replace('_', ' ', $invoice->payment_method)) }}</span></div>
                <div style="margin-bottom:6pt;"></div>
            @endif
        </div>
    </div>
    @endif

@else

    {{-- Thermal: full-width totals --}}
    <table class="totals-table" style="margin-bottom:6pt;">
        @if($invoice->total_discount > 0)
        <tr class="totals-sub">
            <td>Subtotal</td>
            <td class="col-right">Rs. {{ number_format($invoice->subtotal, 2) }}</td>
        </tr>
        <tr class="totals-sub">
            <td>Discount @if($invoice->discount_type === 'percentage')({{ $invoice->discount_percentage }}%)@endif</td>
            <td class="col-right">− Rs. {{ number_format($invoice->total_discount, 2) }}</td>
        </tr>
        @endif
        @if($invoice->return_amount > 0)
        <tr class="totals-sub">
            <td>Return Credit</td>
            <td class="col-right">− Rs. {{ number_format($invoice->return_amount, 2) }}</td>
        </tr>
        @endif
        <tr class="totals-grand">
            <td>TOTAL</td>
            <td class="col-right">Rs. {{ number_format($invoice->total_amount, 2) }}</td>
        </tr>
    </table>

    {{-- Thermal: full-width payment --}}
    @if($invoice->invoicePayments->count() > 1)
        <div class="payment-label">Payment</div>
        <table style="width:100%; margin-bottom:4pt;">
            @foreach($invoice->invoicePayments as $payment)
            <tr class="payment-split-row">
                <td>{{ ucwords(str_replace('_', ' ', $payment->payment_method)) }}</td>
                <td style="text-align:right;">Rs. {{ number_format($payment->amount, 2) }}</td>
            </tr>
            @endforeach
        </table>
    @elseif($invoice->payment_method)
        <div class="payment-label">Payment</div>
        <div style="font-size:7.5pt; color:#374151; margin-bottom:4pt;">Paid via {{ ucwords(str_replace('_', ' ', $invoice->payment_method)) }}</div>
    @endif

@endif
{{-- ── End totals/payment branch ── --}}

{{-- ── Footer ── --}}
@if($settings['show_footer'] && $settings['footer_text'])
<div class="footer-block">{{ $settings['footer_text'] }}</div>
@endif

    <script>
        window.onload = function () {
            var returnToPos = @json($returnToPos ?? false);
            var posUrl = @json(route('invoices.pos'));
            window.onafterprint = function () {
                if (returnToPos) {
                    if (window.opener && !window.opener.closed) {
                        try { window.opener.focus(); } catch (e) {}
                        window.close();
                        return;
                    }
                    window.location.href = posUrl;
                    return;
                }
                window.close();
            };
            window.print();
        };
    </script>
</body>
</html>
