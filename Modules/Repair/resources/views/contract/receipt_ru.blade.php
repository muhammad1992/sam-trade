<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice</title>
    <style>
        body {
            font-family: Arial, sans-serif;
        }

        .header {
            margin-bottom: 5px;
            overflow: hidden;
        }

        .logo {
            width: 100px;
            float: left;
        }

        .company-details {
            float: right;
            text-align: right;
        }

        .invoice-number {
            text-align: center;
            font-size: 15px;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: center;
        }

        table, th, td {
            border: 1px solid black;
            text-align: center;
        }

        th, td {
            padding: 2px;
            text-align: left;
        }

        .total {
            font-weight: bold;
        }

        .footer {
            overflow: hidden;
        }

        .footer div {
            width: 45%;
            float: left;
            text-align: center;
        }

        .footer div:last-child {
            margin-right: 0;
        }
    </style>
</head>
<body>
<div class="header">
    <div class="company-details">
        <p style="font-size: 10px; font-weight: bold">{{ $contract->accountNumber->company->name }}</p>
        <p style="font-size: 10px; font-weight: bold">{{ $contract->accountNumber->company->address }}</p>
        <p style="font-size: 10px; font-weight: bold">ИНН: {{ $contract->accountNumber->company->tin }} МФО: {{ $contract->accountNumber->mfo }}</p>
    </div>
    <img src="{{ public_path('/assets/img/logo.png') }}" style="margin-top: -7rem" alt="Logo" class="logo" >
</div>

<div class="invoice-number">КВИТАНЦИЯ № {{ $contract->number }}</div>

<div class="customer-details">
    <p style="font-weight: bold; font-size: 10px">Ф.И.О. заказчика: {{ $contract->contragent->name }}</p>
    <p style="font-size: 10px"><span style="font-weight: bold;">Модель оборудования:</span> {{ $contract->repair->device->model->name }}</p>
    <p style="font-size: 10px"><span style="font-weight: bold; font-size: 10px">Номер счетчика:</span> {{ $contract->accountNumber->account_number }}</p>
</div>

<table>
    <thead>
    <tr>
        <th style="font-size: 12px; text-align: center">Наименование услуги</th>
        <th style="font-size: 12px; text-align: center">Цена</th>
        <th style="font-size: 12px; text-align: center">Сумма</th>
    </tr>
    </thead>
    <tbody>
    @foreach($usedParts as $part)
        <tr>
            <td style="font-size: 12px;">{{ $part->part->name }}</td>
            <td style="font-size: 12px; text-align: center">{{ $part->price }}</td>
            <td style="font-size: 12px; text-align: center">{{ $part->amount * $part->price }}</td>
        </tr>
    @endforeach
    @foreach($usedServices as $service)
        <tr>
            <td style="font-size: 12px;">{{ $service->service->name }}</td>
            <td style="font-size: 12px; text-align: center">{{ $service->price }}</td>
            <td style="font-size: 12px; text-align: center">{{ $service->amount * $service->price }}</td>
        </tr>
    @endforeach
    <tr>
        <td style="font-size: 12px;">За диагностику</td>
        <td style="font-size: 12px; text-align: center">55000</td>
        <td style="font-size: 12px; text-align: center">55000</td>
    </tr>
    <tr>
        <td style="font-size: 12px;">Гос.Стандарт</td>
        <td style="font-size: 12px; text-align: center">{{ $gost }}</td>
        <td style="font-size: 12px; text-align: center">{{ $gost }}</td>
    </tr>
    </tbody>
    <tfoot>
    <tr>
        <td class="total" style="font-size: 12px; text-align: center">Итого:</td>
        <td class="total" style="font-size: 12px; text-align: center">{{ $totalAmount }}</td>
        <td class="total" style="font-size: 12px; text-align: center">{{ $summa }}</td>
    </tr>
    </tfoot>
</table>

<p style="font-size: 12px;">Сумма прописью: {{ $summa }} sum</p>

<div class="footer">
    <div>
        <p style="font-size: 12px; text-align: center">Оплатил _____________________________</p>
    </div>
    <div>
        <p style="font-size: 12px; text-align: center">Получил _____________________________</p>
    </div>
</div>

<p style="font-size: 12px;">Дата оплаты: "____" ___________ 20___ г.</p>

<br>
<br>
<br>

<div class="header">
    <div class="company-details">
        <p style="font-size: 10px; font-weight: bold">{{ $contract->accountNumber->company->name }}</p>
        <p style="font-size: 10px; font-weight: bold">{{ $contract->accountNumber->company->address }}</p>
        <p style="font-size: 10px; font-weight: bold">ИНН: {{ $contract->accountNumber->company->tin }} МФО: {{ $contract->accountNumber->mfo }}</p>
    </div>
    <img src="{{ public_path('/assets/img/logo.png') }}" style="margin-top: -7rem" alt="Logo" class="logo" >
</div>

<div class="invoice-number">КВИТАНЦИЯ № {{ $contract->number }}</div>

<div class="customer-details">
    <p style="font-weight: bold; font-size: 10px">Ф.И.О. заказчика: {{ $contract->contragent->name }}</p>
    <p style="font-size: 10px"><span style="font-weight: bold;">Модель оборудования:</span> {{ $contract->repair->device->model->name }}</p>
    <p style="font-size: 10px"><span style="font-weight: bold; font-size: 10px">Номер счетчика:</span> {{ $contract->accountNumber->account_number }}</p>
</div>

<table>
    <thead>
    <tr>
        <th style="font-size: 12px; text-align: center">Наименование услуги</th>
        <th style="font-size: 12px; text-align: center">Цена</th>
        <th style="font-size: 12px; text-align: center">Сумма</th>
    </tr>
    </thead>
    <tbody>
    @foreach($usedParts as $part)
        <tr>
            <td style="font-size: 12px;">{{ $part->part->name }}</td>
            <td style="font-size: 12px; text-align: center">{{ $part->price }}</td>
            <td style="font-size: 12px; text-align: center">{{ $part->amount * $part->price }}</td>
        </tr>
    @endforeach
    @foreach($usedServices as $service)
        <tr>
            <td style="font-size: 12px;">{{ $service->service->name }}</td>
            <td style="font-size: 12px; text-align: center">{{ $service->price }}</td>
            <td style="font-size: 12px; text-align: center">{{ $service->amount * $service->price }}</td>
        </tr>
    @endforeach
    <tr>
        <td style="font-size: 12px;">За диагностику</td>
        <td style="font-size: 12px; text-align: center">55000</td>
        <td style="font-size: 12px; text-align: center">55000</td>
    </tr>
    <tr>
        <td style="font-size: 12px;">Гос.Стандарт</td>
        <td style="font-size: 12px; text-align: center">{{ $gost }}</td>
        <td style="font-size: 12px; text-align: center">{{ $gost }}</td>
    </tr>
    </tbody>
    <tfoot>
    <tr>
        <td class="total" style="font-size: 12px; text-align: center">Итого:</td>
        <td class="total" style="font-size: 12px; text-align: center">{{ $totalAmount }}</td>
        <td class="total" style="font-size: 12px; text-align: center">{{ $summa }}</td>
    </tr>
    </tfoot>
</table>

<p style="font-size: 12px;">Сумма прописью: {{ $summa }} sum</p>

<div class="footer">
    <div>
        <p style="font-size: 12px; text-align: center">Оплатил _____________________________</p>
    </div>
    <div>
        <p style="font-size: 12px; text-align: center">Получил _____________________________</p>
    </div>
</div>

<p style="font-size: 12px;">Дата оплаты: "____" ___________ 20___ г.</p>
</body>
</html>
