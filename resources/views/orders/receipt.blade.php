<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Чек № {{ $order->id }}</title>
    <style>
        @page {
            size: 80mm auto;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            color: #000;
            background: #fff;
        }

        .receipt {
            width: 76mm;
            padding: 4mm 2mm;
            margin: 0 auto;
        }

        .center {
            text-align: center;
        }

        .logo {
            display: block;
            margin: 0 auto 6px;
            max-width: 40mm;
            max-height: 20mm;
        }

        .company {
            font-weight: bold;
            font-size: 13px;
            margin-bottom: 2px;
        }

        .address {
            font-size: 11px;
            margin-bottom: 8px;
        }

        .row {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            margin: 1px 0;
        }

        .label {
            font-weight: normal;
        }

        .value {
            font-weight: bold;
        }

        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        .section-title {
            font-weight: bold;
            text-align: center;
            margin: 4px 0;
            font-size: 13px;
        }

        .item {
            margin: 4px 0;
            font-size: 12px;
        }

        .item-name {
            font-weight: bold;
        }

        .item-amount {
            padding-left: 14px;
        }

        .footer {
            text-align: center;
            margin-top: 10px;
            font-weight: bold;
            font-size: 12px;
        }

        .actions {
            text-align: center;
            margin: 20px 0;
        }

        .actions button {
            padding: 8px 18px;
            font-size: 14px;
            cursor: pointer;
            border: 1px solid #333;
            background: #fff;
            border-radius: 4px;
        }

        @media print {
            .actions {
                display: none;
            }

            .receipt {
                width: 100%;
                padding: 0 2mm;
            }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()">Печать</button>
        <button onclick="window.close()">Закрыть</button>
    </div>

    <div class="receipt">
        <div class="center">
            @if (file_exists(public_path('images/logo3.png')))
                <img src="{{ asset('images/logo3.png') }}" alt="Logo" class="logo">
            @endif
            <div class="company">SAM ELEKTROHISOBLAGICH MCHJ</div>
            <div class="address">
                SAMARQAND VILOYATI, SAMARQAND<br>
                SHAHAR, AMIR TEMUR 152-UY
            </div>
        </div>

        <div class="divider"></div>

        <div class="row">
            <span class="label">Sana:</span>
            <span class="value">{{ \Illuminate\Support\Carbon::parse($order->date)->format('Y-m-d') }}</span>
        </div>
        <div class="row">
            <span class="label">Mijoz:</span>
            <span class="value">{{ $order->customer?->name ?? '—' }}</span>
        </div>

        <div class="divider"></div>

        <div class="section-title">Mahsulotlar</div>

        @foreach ($order->items as $item)
            <div class="item">
                <div class="item-name">{{ $item->item->name }}</div>
                <div class="item-amount">{{ (int) $item->amount }} dona</div>
            </div>
        @endforeach

        <div class="divider"></div>

        <div class="footer">
            XARIDINGIZ UCHUN RAXMAT!
        </div>
    </div>

    <script>
        window.addEventListener('load', () => {
            // Brauzer renderlashga ulgursin uchun ozgina kutamiz
            setTimeout(() => window.print(), 200);
        });
    </script>
</body>
</html>
