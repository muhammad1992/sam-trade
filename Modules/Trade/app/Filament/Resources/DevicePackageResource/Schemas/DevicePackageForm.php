<?php

namespace Modules\Trade\Filament\Resources\DevicePackageResource\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DevicePackageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Select::make('model_id')
                    ->label('Товар')
                    ->relationship('good', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),

                TextInput::make('barcode')
                    ->label('Штрих-код коробки')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),

                TextInput::make('container_number')
                    ->label('Номер контейнера')
                    ->maxLength(255),

                Textarea::make('note')
                    ->label('Заметка')
                    ->rows(2),
            ]);
    }
}
