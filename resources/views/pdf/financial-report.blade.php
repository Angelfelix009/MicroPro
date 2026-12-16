<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $data['title'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h2 { color: {{ $business->primary_color }}; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th { background-color: {{ $business->primary_color }}; color: #fff; padding: 7px 8px; text-align: left; font-size: 10px; }
        td { padding: 7px 8px; border-bottom: 1px solid #e5e7eb; }
        .summary { margin-top: 16px; text-align: right; font-size: 13px; font-weight: bold; }
    </style>
</head>
<body>
<h2>{{ $business->name }} — {{ $data['title'] }}</h2>
<div>Period: {{ $dateFrom }} to {{ $dateTo }} | Generated: {{ now()->format('d M Y H:i') }}</div>

<table>
    <thead>
    <tr>
        @foreach($data['headers'] as $h)
            <th>{{ $h }}</th>
        @endforeach
    </tr>
    </thead>
    <tbody>
    @foreach($data['rows'] as $row)
        <tr>
            @foreach($row as $cell)
                <td>{{ $cell }}</td>
            @endforeach
        </tr>
    @endforeach
    </tbody>
</table>

<div class="summary">
    Total: {{ $business->currency_symbol }}{{ number_format($data['total'], 2) }}
</div>
</body>
</html>