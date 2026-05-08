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
            font-family: 'Arial Black', 'Arial', sans-serif;
            font-size: 13px;
            font-weight: bold;
            color: #000;
            background: #fff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .receipt {
            width: 76mm;
            padding: 4mm 2mm;
            margin: 0 auto;
            font-weight: bold;
            color: #000;
        }

        .center {
            text-align: center;
        }

        .logo {
            display: block;
            margin: 0 auto 8px;
            width: 60mm;
            max-height: 30mm;
            object-fit: contain;
            image-rendering: -webkit-optimize-contrast;
            image-rendering: crisp-edges;
        }

        .company {
            font-weight: 900;
            font-size: 14px;
            margin-bottom: 3px;
            color: #000;
        }

        .address {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 8px;
            color: #000;
        }

        .row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            font-weight: bold;
            margin: 2px 0;
            color: #000;
        }

        .label {
            font-weight: bold;
            color: #000;
        }

        .value {
            font-weight: 900;
            color: #000;
        }

        .divider {
            border-top: 2px solid #000;
            margin: 6px 0;
        }

        .section-title {
            font-weight: 900;
            text-align: center;
            margin: 6px 0;
            font-size: 14px;
            color: #000;
        }

        .item {
            margin: 5px 0;
            font-size: 13px;
            font-weight: bold;
            color: #000;
        }

        .item-name {
            font-weight: 900;
            color: #000;
        }

        .item-amount {
            padding-left: 14px;
            font-weight: bold;
            color: #000;
        }

        .footer {
            text-align: center;
            margin-top: 10px;
            font-weight: 900;
            font-size: 14px;
            color: #000;
        }

        .actions {
            text-align: center;
            margin: 20px 0;
            font-family: Arial, sans-serif;
            font-weight: normal;
        }

        .actions button {
            padding: 8px 18px;
            font-size: 14px;
            cursor: pointer;
            border: 1px solid #333;
            background: #fff;
            border-radius: 4px;
            font-weight: normal;
        }

        @media print {
            .actions {
                display: none;
            }

            .receipt {
                width: 100%;
                padding: 0 2mm;
            }

            * {
                color: #000 !important;
                font-weight: bold !important;
            }

            .company,
            .section-title,
            .footer,
            .item-name,
            .value {
                font-weight: 900 !important;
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
