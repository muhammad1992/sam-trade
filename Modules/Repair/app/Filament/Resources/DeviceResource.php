<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Repair\Filament\Resources\DeviceResource\Pages;
use Modules\Repair\Models\Device;

class DeviceResource extends Resource
{
    protected static ?string $model = Device::class;

    protected static ?string $slug = 'devices';

    protected static ?string $label = 'Счетчик';
    protected static ?string $pluralLabel = 'Счетчики';

    protected static ?string $navigationGroup = 'Карточка';
    protected static ?int $navigationSort = 1;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('factory_number')
                    ->required(),

                TextInput::make('model')
                    ->required(),

                Placeholder::make('created_at')
                    ->label('Created Date')
                    ->hidden(fn($operation) => $operation === 'create')
                    ->content(fn(?Device $record): string => $record?->created_at?->diffForHumans() ?? '-'),

                Placeholder::make('updated_at')
                    ->label('Last Modified Date')
                    ->hidden(fn($operation) => $operation === 'create')
                    ->content(fn(?Device $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('factory_number'),

                TextColumn::make('model'),
            ])
            ->filters([
                //
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDevices::route('/'),
            'create' => Pages\CreateDevice::route('/create'),
            'edit' => Pages\EditDevice::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return [];
    }
}
