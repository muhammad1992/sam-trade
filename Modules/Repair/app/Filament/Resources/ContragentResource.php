<?php

namespace Modules\Repair\Filament\Resources;

use Modules\Repair\Filament\Resources\ContragentResource\Pages;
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
use Modules\Repair\Models\Contragent;

class ContragentResource extends Resource
{
    protected static ?string $model = Contragent::class;

    protected static ?string $slug = 'contragents';

    protected static ?string $label = 'Контрагент';
    protected static ?string $pluralLabel = 'Контрагенты';

    protected static ?string $navigationGroup = 'Карточка';
    protected static ?int $navigationSort = 11;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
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
            'index' => Pages\ListContragents::route('/'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }
}
