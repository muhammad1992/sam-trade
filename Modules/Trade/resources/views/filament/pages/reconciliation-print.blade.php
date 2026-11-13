<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Акт сверки взаиморасчётов</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: dejavusans, sans-serif; font-size: 11px; color: #172033; }
        h1 { font-size: 22px; margin: 0 0 16px; }
        p { margin: 6px 0; }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        th { background: #eef2f7; font-size: 10px; }
        .amount { text-align: right; white-space: nowrap; }
        .description { white-space: pre-line; }
        .summary { font-weight: bold; }
        .signatures { margin-top: 40px; }
    </style>
</head>
<body>
    @php
        $number = fn ($value) => number_format($value, 2, ',', ' ');
        $date = fn ($value) => \Carbon\Carbon::parse($value)->format('d.m.Y');
        $currencyLabel = fn (string $code): string => strtoupper($code) === 'USD' ? '$' : $code;
    @endphp
    <h1>Акт сверки взаиморасчётов</h1>
    <p><strong>Клиент:</strong> {{ $report['customer']['name'] }}</p>
    @if($report['customer']['address'])
        <p><strong>Адрес:</strong> {{ $report['customer']['address'] }}</p>
    @endif
    <p><strong>Период:</strong> {{ $date($report['start']) }} — {{ $date($report['end']) }}</p>
    <table>
        <thead>
            <tr><th>№</th><th>Дата</th><th>Тип операции</th><th>Документ</th><th>Описание</th><th>Валюта</th><th class="amount">Сумма</th><th class="amount">Баланс</th></tr>
        </thead>
        <tbody>
            @foreach($report['rows'] as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td><td>{{ $date($row['date']) }}</td><td>{{ $row['label'] }}</td>
                    <td>{{ $row['document'] }}</td><td class="description">{{ $row['description'] }}</td><td>{{ $currencyLabel($row['currency_code']) }}</td>
                    <td class="amount">{{ $row['amount'] === null ? '—' : $number($row['amount']) }}</td>
                    <td class="amount">{{ $number($row['balance']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @foreach($report['summaries'] as $summary)
        <h2>{{ $currencyLabel($summary['currency']['code']) }}</h2>
        <p>Сумма продаж: <strong>{{ $number($summary['sales']) }}</strong> / Сумма оплат: <strong>{{ $number($summary['payments']) }}</strong></p>
        <p class="summary">Сальдо на {{ $date($report['end']) }}: {{ $number($summary['closing']) }} {{ $currencyLabel($summary['currency']['code']) }}</p>
        <p>Задолженность клиента перед нами: {{ $number($summary['customer_debt']) }} {{ $currencyLabel($summary['currency']['code']) }}</p>
        <p>Наша задолженность перед клиентом: {{ $number($summary['our_debt']) }} {{ $currencyLabel($summary['currency']['code']) }}</p>
        <p class="summary">Итого к оплате: {{ $number($summary['customer_debt']) }} {{ $currencyLabel($summary['currency']['code']) }}</p>
    @endforeach
    <p class="signatures">От нас: ____________________ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; От клиента: ____________________</p>
</body>
</html>
