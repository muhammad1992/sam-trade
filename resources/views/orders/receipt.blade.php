@php
    /**
     * Logoni 1-bit qora-oq rasmga aylantirib base64 qaytaradi.
     * Thermal printerlar grayscale piksellari xira chiqaradi —
     * shuning uchun threshold orqali har piksel yo qora yo oq qilinadi.
     */
    if (!function_exists('getReceiptLogoBase64')) {
        function getReceiptLogoBase64(): ?string {
            $path = public_path('images/logo3.png');
            if (!file_exists($path)) {
                return null;
            }

            $cachePath = storage_path('app/receipt-logo.png');
            if (!file_exists($cachePath) || filemtime($cachePath) < filemtime($path)) {
                if (extension_loaded('imagick')) {
                    $img = new \Imagick($path);
                    if ($img->getImageAlphaChannel()) {
                        $bg = new \Imagick();
                        $bg->newImage($img->getImageWidth(), $img->getImageHeight(), new \ImagickPixel('white'));
                        $bg->compositeImage($img, \Imagick::COMPOSITE_OVER, 0, 0);
                        $img = $bg;
                    }
                    $img->setImageColorspace(\Imagick::COLORSPACE_GRAY);
                    $img->thresholdImage(0.65 * \Imagick::getQuantum());
                    $img->setImageFormat('png');
                    $img->setImageType(\Imagick::IMGTYPE_BILEVEL);
                    file_put_contents($cachePath, $img->getImageBlob());
                } else {
                    $src = imagecreatefrompng($path);
                    $w = imagesx($src);
                    $h = imagesy($src);
                    imagepalettetotruecolor($src);
                    $dst = imagecreatetruecolor($w, $h);
                    imagefilledrectangle($dst, 0, 0, $w, $h, imagecolorallocate($dst, 255, 255, 255));
                    imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);
                    for ($y = 0; $y < $h; $y++) {
                        for ($x = 0; $x < $w; $x++) {
                            $rgb = imagecolorat($dst, $x, $y);
                            $r = ($rgb >> 16) & 0xFF;
                            $g = ($rgb >> 8) & 0xFF;
                            $b = $rgb & 0xFF;
                            $luma = ($r * 0.299 + $g * 0.587 + $b * 0.114);
                            $color = $luma < 165 ? imagecolorallocate($dst, 0, 0, 0) : imagecolorallocate($dst, 255, 255, 255);
                            imagesetpixel($dst, $x, $y, $color);
                        }
                    }
                    imagepng($dst, $cachePath);
                    imagedestroy($src);
                    imagedestroy($dst);
                }
            }

            return 'data:image/png;base64,' . base64_encode(file_get_contents($cachePath));
        }
    }

    $logoBase64 = getReceiptLogoBase64();
@endphp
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
            image-rendering: pixelated;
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

        .delivery-info {
            white-space: pre-line;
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
            @if ($logoBase64)
                <img src="{{ $logoBase64 }}" alt="Logo" class="logo">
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

        @if (filled($order->delivery_information))
            <div class="divider"></div>

            <div class="section-title">Yetkazib berish malumotlari</div>

            <div class="item delivery-info">{{ $order->delivery_information }}</div>
        @endif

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
