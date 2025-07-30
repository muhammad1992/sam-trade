<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Repair\Filament\Resources\ContragentResource\Pages\ListContragents;
use Modules\Repair\Filament\Resources\ContragentResource\Pages;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Repair\Models\Contragent;

class ContragentResource extends Resource
{
    protected static ?string $model = Contragent::class;

    protected static ?string $slug = 'contragents';

    protected static ?string $label = 'Абонент';
    protected static ?string $pluralLabel = 'Абоненты';

    protected static string | \UnitEnum | null $navigationGroup = 'Данные';
    protected static ?int $navigationSort = 10;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Имя')
                    ->required(),

                TextInput::make('phone')
                    ->label('Телефон'),

                TextInput::make('address')
                    ->label('Адрес'),

                Placeholder::make('created_at')
                    ->label('Дата создания')
                    ->hidden(fn($operation) => $operation === 'create')
                    ->content(fn(?Contragent $record): string => $record?->created_at?->diffForHumans() ?? '-'),

                Placeholder::make('updated_at')
                    ->label('Дата последнего изменения')
                    ->hidden(fn($operation) => $operation === 'create')
                    ->content(fn(?Contragent $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Имя')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('phone')
                    ->label('Телефон')
                    ->searchable(),

                TextColumn::make('address')
                    ->label('Адрес')
                    ->searchable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContragents::route('/'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }
}
