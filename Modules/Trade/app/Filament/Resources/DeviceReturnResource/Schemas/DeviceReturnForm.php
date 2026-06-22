<?php

namespace Modules\Trade\Filament\Resources\DeviceReturnResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;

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
                            ->inline(false),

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
                            ->required(),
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
}
