<?php

namespace Modules\Trade\Filament\Resources\DeviceReturnResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Trade\Models\Device;

class DeviceReturnForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Возврат')
                    ->columns(2)
                    ->schema([
                        DatePicker::make('date')
                            ->label('Дата')
                            ->default(now())
                            ->required(),

                        TextInput::make('returner_name')
                            ->label('Кто вернул')
                            ->required()
                            ->maxLength(255),

                        Toggle::make('is_resellable')
                            ->label('Годен к продаже')
                            ->helperText('Выключите, если устройство брак (в продажу не вернётся)')
                            ->default(true)
                            ->inline(false)
                            // Holatni keyin o'zgartirish qurilma statusiga ta'sir qiladi —
                            // edit'da qulflanadi (kerak bo'lsa o'chirib qayta yaratiladi).
                            ->disabled(fn (string $operation): bool => $operation === 'edit'),

                        Textarea::make('note')
                            ->label('Заметка')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Устройства')
                    ->schema([
                        TagsInput::make('barcodes')
                            ->label('Штрих-коды устройств')
                            ->placeholder('Отсканируйте штрих-код и нажмите Enter')
                            ->helperText('Аппаратный сканер работает даже без фокуса на поле.')
                            ->reorderable(false)
                            ->live()
                            // Apparat skaner / kamera shu maydonni nishonga oladi.
                            ->extraAttributes(['data-barcode-scan-target' => 'true'])
                            // Qurilma to'plamini edit'da o'zgartirmaymiz (status qayta-ta'siri murakkab).
                            ->disabled(fn (string $operation): bool => $operation === 'edit')
                            ->required(fn (string $operation): bool => $operation === 'create'),

                        Placeholder::make('scan_camera')
                            ->label('')
                            ->visible(fn (string $operation): bool => $operation === 'create')
                            ->content(self::cameraButton()),

                        Placeholder::make('devices_preview')
                            ->label('Товары')
                            ->content(fn (Get $get): HtmlString => self::devicesPreview($get('barcodes'))),
                    ]),

                Section::make('Возврат денег')
                    ->description('Сколько денег вернули. Можно несколькими платежами (из разных касс/валют).')
                    ->schema([
                        Repeater::make('payments')
                            ->label('')
                            ->relationship()
                            ->addActionLabel('Добавить оплату')
                            ->defaultItems(1)
                            ->columns(4)
                            ->schema([
                                TextInput::make('amount')
                                    ->label('Сумма')
                                    ->numeric()
                                    ->step('0.01')
                                    ->minValue(0)
                                    ->required(),

                                Select::make('currency_id')
                                    ->label('Валюта')
                                    ->relationship('currency', 'name')
                                    ->default(Currency::UZS_ID)
                                    ->required(),

                                Select::make('cashbox_id')
                                    ->label('Касса')
                                    ->relationship('cashbox', 'name')
                                    ->default(Cashbox::DEFAULT_ID)
                                    ->searchable()
                                    ->preload()
                                    ->required(),

                                DatePicker::make('date')
                                    ->label('Дата')
                                    ->default(now())
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    /**
     * Telefon kamerasi orqali skanerlash tugmasi (SamBarcodeScanner -> SamScan.deliver).
     * Kamera HTTPS yoki localhost talab qiladi.
     */
    private static function cameraButton(): HtmlString
    {
        $style = 'display:inline-flex;align-items:center;gap:.45rem;background:#4f46e5;color:#fff;'
            .'font-size:.875rem;font-weight:600;line-height:1.25rem;padding:.5rem .85rem;border:0;'
            .'border-radius:.5rem;cursor:pointer;box-shadow:0 1px 2px rgba(0,0,0,.08);';

        return new HtmlString(
            '<button type="button" style="'.$style.'"'
            .' onmouseover="this.style.background=\'#4338ca\'" onmouseout="this.style.background=\'#4f46e5\'"'
            .' onclick="window.SamBarcodeScanner && window.SamBarcodeScanner.open(function(c){window.SamScan && window.SamScan.deliver(c);})">'
            .'<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" style="width:1.25rem;height:1.25rem;">'
            .'<path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z"/>'
            .'<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z"/>'
            .'</svg>Сканировать камерой</button>'
        );
    }

    /**
     * Skanlangan barcode'larni qurilma -> товар (goods.name) ga yechib ko'rsatish.
     *
     * @param  array<int, string>|null  $barcodes
     */
    private static function devicesPreview(?array $barcodes): HtmlString
    {
        $barcodes = collect($barcodes ?? [])
            ->map(fn ($barcode): string => trim((string) $barcode))
            ->filter()
            ->unique()
            ->values();

        if ($barcodes->isEmpty()) {
            return new HtmlString('<span class="text-gray-400">—</span>');
        }

        $devices = Device::query()->with('model')->whereIn('barcode', $barcodes)->get()->keyBy('barcode');

        $rows = $barcodes->map(function (string $barcode) use ($devices): string {
            $name = $devices->get($barcode)?->model?->name;

            return $name !== null
                ? '<div><span class="font-medium">'.e($barcode).'</span> — '.e($name).'</div>'
                : '<div><span class="font-medium">'.e($barcode).'</span> — <span class="text-danger-600">не найдено</span></div>';
        });

        return new HtmlString('<div class="space-y-1 text-sm">'.$rows->implode('').'</div>');
    }
}
