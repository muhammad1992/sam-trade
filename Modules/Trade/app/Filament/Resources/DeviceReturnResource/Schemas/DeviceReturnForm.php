<?php

namespace Modules\Trade\Filament\Resources\DeviceReturnResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;

class DeviceReturnForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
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

                TagsInput::make('barcodes')
                    ->label('Штрих-коды устройств')
                    ->placeholder('Отсканируйте штрих-код и нажмите Enter')
                    ->reorderable(false)
                    ->required()
                    ->columnSpanFull(),

                Toggle::make('is_resellable')
                    ->label('Годен к продаже')
                    ->helperText('Выключите, если устройство брак (в продажу не вернётся)')
                    ->default(true)
                    ->inline(false),

                TextInput::make('amount')
                    ->label('Сумма возврата')
                    ->numeric()
                    ->step('0.01')
                    ->minValue(0)
                    ->default(0)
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

                Textarea::make('note')
                    ->label('Заметка')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }
}
