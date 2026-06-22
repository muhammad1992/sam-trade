@assets
<script src="{{ asset('js/qz-tray.min.js') }}"></script>
@endassets

@php
    use Illuminate\Support\Js;

    if (!function_exists('getLogoBase64')) {
        function getLogoBase64() {
            $path = public_path('images/logo3.png');
            $type = pathinfo($path, PATHINFO_EXTENSION);
            $data = file_get_contents($path);
            return 'data:image/' . $type . ';base64,' . base64_encode($data);
        }
    }

    // Canvas (image) — supports any Unicode (Cyrillic etc.)
    $canvasStr = 'Дата:   ' . \Illuminate\Support\Carbon::parse($order->date)->format('d.m.Y') . "\n"
        . 'Клиент: ' . ($order->customer?->name ?? '—') . "\n\n"
        . "-----------------------\n"
        . "Товары\n\n";

    foreach ($order->items as $item) {
        $canvasStr .= $item->item->name . "\n" . '          ' . (int) $item->amount . " шт\n";
    }

    if (filled($order->delivery_information)) {
        $canvasStr .= "\n-----------------------\n"
            . "Информация о доставке\n\n"
            . $order->delivery_information . "\n";
    }

    $canvasStr .= "\n-----------------------\n\nСПАСИБО ЗА ПОКУПКУ!\n";

    // Raw plain (ASCII only — printer codepage) — header company info
    $headerStr = "SAM ELEKTROHISOBLAGICH MCHJ\n"
        . "SAMARQAND VILOYATI, SAMARQAND\n"
        . "SHAHAR, AMIR TEMUR 152-UY\n\n";

    // Footer — printer feed lines only (Cyrillic moved into canvas above)
    $footerStr = "\n\n\n\n\n";

    $logoBase64 = getLogoBase64();
@endphp

<div x-data="PrintOrderReceipt({
    headerStr: {{ Js::from($headerStr) }},
    canvasStr: {{ Js::from($canvasStr) }},
    footerStr: {{ Js::from($footerStr) }},
    logoBase64: {{ Js::from($logoBase64) }},
})">
    <label for="printer-select" class="font-bold">Выберите принтер:</label>
    <x-filament::input.wrapper>
        <x-filament::input.select id="printer-select" x-model="selectedPrinter">
            <template x-for="printer in printers" :key="printer">
                <option :value="printer" x-text="printer"></option>
            </template>
        </x-filament::input.select>
    </x-filament::input.wrapper>

    <div class="flex justify-end mt-10">
        <x-filament::button
            icon="heroicon-m-printer"
            icon-position="after"
            @click="print()"
        >
            Печать чека
        </x-filament::button>
    </div>

    <canvas x-ref="canvas" width="576" height="800" style="display: none;"></canvas>
</div>

@script
<script>
    const connectQZTray = async () => {
        if (!qz.websocket.isActive()) {
            try {
                qz.security.setCertificatePromise(function (resolve, reject) {
                    fetch("/assets/qz-tray/digital-certificate.txt", {
                        cache: 'no-store',
                        headers: {'Content-Type': 'text/plain'}
                    })
                        .then(function (data) {
                            data.ok ? resolve(data.text()) : reject(data.text());
                        });
                });

                qz.security.setSignatureAlgorithm("SHA512");
                qz.security.setSignaturePromise(function (toSign) {
                    return function (resolve, reject) {
                        fetch("/api/qz-tray/sign?request=" + toSign, {
                            cache: 'no-store',
                            headers: {'Content-Type': 'text/plain'}
                        })
                            .then(function (data) {
                                data.ok ? resolve(data.text()) : reject(data.text());
                            });
                    };
                });

                await qz.websocket.connect();
                console.log('Connected to QZ Tray');
            } catch (error) {
                console.error('Failed to connect to QZ Tray:', error);
                throw error;
            }
        }
    };

    const getPrinters = async () => {
        await connectQZTray();
        return qz.printers.find();
    };

    function wrapText(context, text, x, y, maxCharsPerLine, lineHeight) {
        const lines = text.split('\n');
        let newY = y;

        lines.forEach(line => {
            let currentLine = '';
            let isFirstLineOfItem = true;
            const words = line.split(' ');

            for (let i = 0; i < words.length; i++) {
                const word = words[i];
                const testLine = currentLine.length > 0 ? currentLine + ' ' + word : word;

                if (testLine.length <= maxCharsPerLine) {
                    currentLine = testLine;
                } else {
                    const xPos = isFirstLineOfItem ? x : x + 15;
                    context.fillText(currentLine, xPos, newY);
                    newY += lineHeight;

                    currentLine = word;
                    isFirstLineOfItem = false;
                }
            }

            const xPos = isFirstLineOfItem ? x : x + 15;
            context.fillText(currentLine, xPos, newY);
            newY += lineHeight;
        });

        return newY;
    }

    Alpine.data('PrintOrderReceipt', (data) => ({
        printers: [],
        selectedPrinter: '',
        headerStr: data.headerStr,
        canvasStr: data.canvasStr,
        footerStr: data.footerStr,
        logoBase64: data.logoBase64,
        async init() {
            this.$wire.$refresh();
            this.printers = await getPrinters();

            const selected = window.localStorage.getItem('selectedPrinter');
            if (selected) {
                this.selectedPrinter = selected;
            }

            this.$watch('selectedPrinter', value => value && localStorage.setItem('selectedPrinter', value));
        },
        async printLabel(printerName) {
            const config = qz.configs.create(printerName, {encoding: 'UTF-8'});

            // ESC @ printer reset
            await qz.print(config, [
                {type: 'raw', format: 'hex', data: '1B40'},
            ]);

            // Logo
            await qz.print(config, [
                {type: 'pixel', format: 'image', flavor: 'base64', data: this.logoBase64, options: {}},
            ]);

            // Header (raw plain)
            await qz.print(config, [
                {type: 'raw', format: 'plain', data: this.headerStr},
            ]);

            // Cyrillic + items via canvas (printer raw doesn't support Unicode)
            const canvas = this.$refs.canvas;
            const ctx = canvas.getContext('2d');

            // Estimate height based on number of lines (lineHeight 30, +50 top padding)
            const lineCount = (this.canvasStr.match(/\n/g) || []).length + 1;
            const estimatedHeight = Math.max(600, 50 + lineCount * 30 + 50);

            const scale = 2;
            canvas.width = 384 * scale;
            canvas.height = estimatedHeight * scale;
            ctx.scale(scale, scale);

            ctx.fillStyle = 'black';
            ctx.font = '28px Arial';

            wrapText(ctx, this.canvasStr, 10, 50, 32, 30);

            const base64data = canvas.toDataURL('image/png').split(',')[1];

            await qz.print(config, [
                {type: 'pixel', format: 'image', flavor: 'base64', data: base64data, options: {}},
            ]);

            // Footer (raw plain)
            await qz.print(config, [
                {type: 'raw', format: 'plain', data: this.footerStr},
            ]);
        },
        print() {
            if (!this.selectedPrinter) {
                alert('Пожалуйста, выберите принтер для печати.');
                return;
            }

            this.printLabel(this.selectedPrinter)
                .then(() => {
                    console.log('Print job sent successfully');
                })
                .catch(error => {
                    console.error(error);
                });
        },
    }));
</script>
@endscript
