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

    $itemsStr = '';
    foreach ($order->items as $item) {
        $itemsStr .= $item->item->name . "\n" . '          ' . (int) $item->amount . " dona\n";
    }

    $headerStr = "SAM ELEKTROHISOBLAGICH MCHJ\n"
        . "SAMARQAND VILOYATI, SAMARQAND\n"
        . "SHAHAR, AMIR TEMUR 152-UY\n\n"
        . 'Sana:           ' . \Illuminate\Support\Carbon::parse($order->date)->format('Y-m-d') . "\n"
        . 'Mijoz:          ' . ($order->customer?->name ?? '—') . "\n\n"
        . "-----------------------\n"
        . "Заказ\n\n";

    $footerStr = "\n-----------------------\n\nXARIDINGIZ UCHUN RAXMAT!\n\n\n\n\n";
@endphp

<div x-data="PrintOrderReceipt">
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

    <canvas id="myCanvas" width="576" height="800" style="display: none;"></canvas>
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
    }

    const printLabel = async (printerName) => {
        const config = qz.configs.create(printerName, {encoding: 'UTF-8'});

        const data = [
            {type: 'raw', format: 'hex', data: '1B40'}, // ESC @ printer reset
        ];
        await qz.print(config, data).then(async () => {

            const imagePrintData = [
                {type: 'pixel', format: 'image', flavor: 'base64', data: '{{getLogoBase64()}}', options: {}}
            ];

            await qz.print(config, imagePrintData).then(async () => {
                const headerData = [
                    {
                        type: 'raw',
                        format: 'plain',
                        data: {{ Js::from($headerStr) }},
                    },
                ];

                await qz.print(config, headerData)
            }).then(async () => {
                const canvas = document.getElementById('myCanvas');
                const ctx = canvas.getContext('2d');

                const scale = 2;
                canvas.width = 384 * scale;
                canvas.height = 600 * scale;
                ctx.scale(scale, scale);

                ctx.fillStyle = "black";
                ctx.font = "28px Arial";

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

                wrapText(ctx, {{ Js::from($itemsStr) }}, 10, 50, 32, 30);

                const base64data = canvas.toDataURL('image/png').split(',')[1];

                const imagePrintData = [
                    {type: 'pixel', format: 'image', flavor: 'base64', data: base64data, options: {}}
                ];

                await qz.print(config, imagePrintData)
            }).then(async () => {
                const data = [
                    {
                        type: 'raw',
                        format: 'plain',
                        data: {{ Js::from($footerStr) }},
                    }
                ];

                await qz.print(config, data)
            });
        });
    }

    Alpine.data('PrintOrderReceipt', () => ({
        printers: [],
        selectedPrinter: '',
        async init() {
            this.$wire.$refresh()
            this.printers = await getPrinters();

            const selected = window.localStorage.getItem('selectedPrinter');
            if (selected) {
                this.selectedPrinter = selected;
            }

            this.$watch('selectedPrinter', value => value && localStorage.setItem('selectedPrinter', value));
        },
        print() {
            if (!this.selectedPrinter) {
                alert('Пожалуйста, выберите принтер для печати.');
                return;
            }

            printLabel(this.selectedPrinter)
                .then(() => {
                    console.log('Print job sent successfully');
                })
                .catch(error => {
                    console.error(error);
                });
        }
    }))
</script>
@endscript
