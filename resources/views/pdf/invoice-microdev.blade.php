<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; margin: 0; padding: 24px; }
        .accent { color: {{ $invoice->businessProfile->primary_color }}; }
        .bg-accent { background-color: {{ $invoice->businessProfile->primary_color }}; color: #ffffff; }
        .header-table, .meta-table, .items-table, .totals-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: top; }
        .invoice-title { font-size: 26px; font-weight: bold; text-align: right; letter-spacing: 1px; }
        .box-section { margin-top: 22px; border-top: 2px solid {{ $invoice->businessProfile->primary_color }}; padding-top: 12px; }
        .items-table { margin-top: 24px; }
        .items-table th { padding: 9px 10px; text-align: left; font-size: 11px; text-transform: uppercase; }
        .items-table td { padding: 9px 10px; border-bottom: 1px solid #e5e7eb; }
        .text-right { text-align: right; }
        .totals-wrapper { margin-top: 18px; width: 45%; float: right; }
        .totals-table td { padding: 6px 8px; }
        .balance-row { font-size: 14px; font-weight: bold; border-top: 2px solid {{ $invoice->businessProfile->primary_color }}; }
        .footer-box { clear: both; margin-top: 40px; padding: 12px; background: #f8fafc; border-left: 4px solid {{ $invoice->businessProfile->primary_color }}; }
    </style>
</head>
<body>
@php $biz = $invoice->businessProfile; $sym = $biz->currency_symbol; @endphp

<!-- Header -->
<table class="header-table">
    <tr>
        <td style="width: 60%;">
            @if($biz->logo_path && file_exists(storage_path('app/public/' . $biz->logo_path)))
                <img src="{{ storage_path('app/public/' . $biz->logo_path) }}" style="max-height: 55px; margin-bottom: 6px;">
            @endif
            <div class="accent" style="font-size: 20px; font-weight: bold;">{{ $biz->name }}</div>
            @if($biz->tagline)<div style="font-size: 11px; color: #6b7280;">{{ $biz->tagline }}</div>@endif
        </td>
        <td style="width: 40%;">
            <div class="invoice-title accent">INVOICE</div>
            <table style="width: 100%; margin-top: 6px; font-size: 11px;">
                <tr><td class="text-right"><strong>Invoice #:</strong></td><td class="text-right">{{ $invoice->invoice_number }}</td></tr>
                <tr><td class="text-right"><strong>Date:</strong></td><td class="text-right">{{ $invoice->issue_date->format('d F Y') }}</td></tr>
                @if($invoice->due_date)
                    <tr><td class="text-right"><strong>Due Date:</strong></td><td class="text-right">{{ $invoice->due_date->format('d F Y') }}</td></tr>
                @endif
                <tr><td class="text-right"><strong>Status:</strong></td><td class="text-right" style="text-transform: uppercase;">{{ str_replace('_', ' ', $invoice->status) }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<!-- BILL FROM / BILL TO -->
<div class="box-section">
    <table class="meta-table">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <div class="accent" style="font-weight: bold; font-size: 11px; margin-bottom: 4px;">BILL FROM</div>
                <strong>{{ $biz->name }}</strong><br>
                {!! nl2br(e($biz->address)) !!}<br>
                @if($biz->phone)Tel: {{ $biz->phone }}<br>@endif
                @if($biz->email)Email: {{ $biz->email }}@endif
            </td>
            <td style="width: 50%; vertical-align: top;">
                <div class="accent" style="font-weight: bold; font-size: 11px; margin-bottom: 4px;">BILL TO</div>
                <strong>{{ $invoice->customer->name }}</strong><br>
                @if($invoice->customer->company_name){{ $invoice->customer->company_name }}<br>@endif
                {!! nl2br(e($invoice->customer->billing_address)) !!}<br>
                @if($invoice->customer->phone)Tel: {{ $invoice->customer->phone }}<br>@endif
                @if($invoice->customer->email)Email: {{ $invoice->customer->email }}@endif
            </td>
        </tr>
    </table>
</div>

<!-- Itemized Table -->
<table class="items-table">
    <thead class="bg-accent">
    <tr>
        <th style="width: 6%;">#</th>
        <th style="width: 48%;">Description</th>
        <th class="text-right" style="width: 12%;">Qty</th>
        <th class="text-right" style="width: 17%;">Unit Price</th>
        <th class="text-right" style="width: 17%;">Amount</th>
    </tr>
    </thead>
    <tbody>
    @foreach($invoice->items as $idx => $item)
        <tr>
            <td>{{ $idx + 1 }}</td>
            <td>{{ $item->description }}</td>
            <td class="text-right">{{ number_format($item->quantity, 2) }}</td>
            <td class="text-right">{{ $sym }}{{ number_format($item->unit_price, 2) }}</td>
            <td class="text-right">{{ $sym }}{{ number_format($item->line_total, 2) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<!-- Totals -->
<div class="totals-wrapper">
    <table class="totals-table">
        <tr>
            <td>Subtotal:</td>
            <td class="text-right">{{ $sym }}{{ number_format($invoice->subtotal, 2) }}</td>
        </tr>
        @if($invoice->discount_amount > 0)
            <tr>
                <td>Discount:</td>
                <td class="text-right">-{{ $sym }}{{ number_format($invoice->discount_amount, 2) }}</td>
            </tr>
        @endif
        @if($invoice->tax_amount > 0)
            <tr>
                <td>Tax ({{ number_format($invoice->tax_rate, 2) }}%):</td>
                <td class="text-right">{{ $sym }}{{ number_format($invoice->tax_amount, 2) }}</td>
            </tr>
        @endif
        <tr>
            <td><strong>Total:</strong></td>
            <td class="text-right"><strong>{{ $sym }}{{ number_format($invoice->total_amount, 2) }}</strong></td>
        </tr>
        <tr>
            <td>Amount Paid:</td>
            <td class="text-right">{{ $sym }}{{ number_format($invoice->amount_paid, 2) }}</td>
        </tr>
        <tr class="balance-row accent">
            <td>Balance Due:</td>
            <td class="text-right">{{ $sym }}{{ number_format($invoice->balance_due, 2) }}</td>
        </tr>
    </table>
</div>

<!-- Payment Instructions -->
<div class="footer-box">
    <div class="accent" style="font-weight: bold; margin-bottom: 4px;">PAYMENT INSTRUCTIONS</div>
    <div style="font-size: 11px;">{!! nl2br(e($biz->bank_details)) !!}</div>
    @if($invoice->payment_terms)
        <div style="margin-top: 8px; font-size: 11px; color: #4b5563;"><strong>Terms:</strong> {{ $invoice->payment_terms }}</div>
    @endif
    @if($invoice->notes)
        <div style="margin-top: 4px; font-size: 11px; color: #4b5563;"><strong>Note:</strong> {{ $invoice->notes }}</div>
    @endif
</div>
</body>
</html>