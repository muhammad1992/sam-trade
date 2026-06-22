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
                            ->reorderable(false)
                            ->live()
                            // Qurilma to'plamini edit'da o'zgartirmaymiz (status qayta-ta'siri murakkab).
                            ->disabled(fn (string $operation): bool => $operation === 'edit')
                            ->required(fn (string $operation): bool => $operation === 'create'),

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
