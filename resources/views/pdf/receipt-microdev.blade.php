<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $receipt->receipt_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; margin: 0; padding: 28px; }
        .accent { color: {{ $receipt->businessProfile->primary_color }}; }
        .bg-accent { background-color: {{ $receipt->businessProfile->primary_color }}; color: #ffffff; }
        .header-table, .items-table { width: 100%; border-collapse: collapse; }
        .receipt-badge { font-size: 24px; font-weight: bold; text-align: right; letter-spacing: 1px; }
        .box { margin-top: 20px; border-top: 2px solid {{ $receipt->businessProfile->primary_color }}; padding-top: 12px; }
        .items-table { margin-top: 22px; }
        .items-table th { padding: 9px 10px; text-align: left; font-size: 11px; text-transform: uppercase; }
        .items-table td { padding: 10px; border-bottom: 1px solid #e5e7eb; }
        .text-right { text-align: right; }
        .paid-stamp { display: inline-block; margin-top: 24px; padding: 6px 14px; border: 2px solid #16a34a; color: #16a34a; font-weight: bold; font-size: 13px; letter-spacing: 1px; border-radius: 4px; }
    </style>
</head>
<body>
@php $biz = $receipt->businessProfile; $sym = $biz->currency_symbol; @endphp

<table class="header-table">
    <tr>
        <td style="width: 60%; vertical-align: top;">
            <div class="accent" style="font-size: 20px; font-weight: bold;">{{ $biz->name }}</div>
            @if($biz->tagline)<div style="font-size: 11px; color: #6b7280;">{{ $biz->tagline }}</div>@endif
            <div style="font-size: 11px; margin-top: 4px;">
                {!! nl2br(e($biz->address)) !!}<br>
                {{ $biz->phone }} | {{ $biz->email }}
            </div>
        </td>
        <td style="width: 40%; vertical-align: top;">
            <div class="receipt-badge accent">PAYMENT RECEIPT</div>
            <table style="width: 100%; margin-top: 6px; font-size: 11px;">
                <tr><td class="text-right"><strong>Receipt #:</strong></td><td class="text-right">{{ $receipt->receipt_number }}</td></tr>
                <tr><td class="text-right"><strong>Date Issued:</strong></td><td class="text-right">{{ $receipt->issue_date->format('d F Y') }}</td></tr>
                <tr><td class="text-right"><strong>Issued By:</strong></td><td class="text-right">{{ $receipt->issuer->name }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<div class="box">
    <div class="accent" style="font-weight: bold; font-size: 11px; margin-bottom: 4px;">RECEIVED FROM</div>
    <strong>{{ $receipt->customer->name }}</strong><br>
    @if($receipt->customer->company_name){{ $receipt->customer->company_name }}<br>@endif
    @if($receipt->customer->phone)Tel: {{ $receipt->customer->phone }}<br>@endif
    @if($receipt->customer->email)Email: {{ $receipt->customer->email }}@endif
</div>

<table class="items-table">
    <thead class="bg-accent">
    <tr>
        <th>Payment Date</th>
        <th>Reference / Invoice</th>
        <th>Method</th>
        <th>Transaction Ref</th>
        <th class="text-right">Amount Paid</th>
    </tr>
    </thead>
    <tbody>
    @foreach($receipt->payments as $payment)
        <tr>
            <td>{{ $payment->payment_date->format('d M Y') }}</td>
            <td>
                @if($payment->invoice)
                    Invoice <strong>{{ $payment->invoice->invoice_number }}</strong>
                    (Remaining Balance: {{ $sym }}{{ number_format($payment->invoice->balance_due, 2) }})
                @else
                    Standalone Payment
                @endif
            </td>
            <td style="text-transform: uppercase;">{{ str_replace('_', ' ', $payment->payment_method) }}</td>
            <td>{{ $payment->transaction_reference ?? '—' }}</td>
            <td class="text-right"><strong>{{ $sym }}{{ number_format($payment->amount, 2) }}</strong></td>
        </tr>
    @endforeach
    </tbody>
</table>

<div style="margin-top: 20px; text-align: right; font-size: 15px;">
    <strong>Total Received: <span class="accent">{{ $sym }}{{ number_format($receipt->total_amount, 2) }}</span></strong>
</div>

@if($receipt->notes)
    <div style="margin-top: 16px; font-size: 11px; color: #4b5563;">
        <strong>Notes:</strong> {{ $receipt->notes }}
    </div>
@endif

<div class="paid-stamp">PAYMENT ACKNOWLEDGED</div>
</body>
</html>