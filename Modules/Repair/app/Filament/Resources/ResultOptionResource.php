<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Repair\Filament\Resources\ResultOptionResource\Pages;
use Modules\Repair\Models\ResultOption;

class ResultOptionResource extends Resource
{
    protected static ?string $model = ResultOption::class;

    protected static ?string $label = 'Варианты результатов';
    protected static ?string $pluralLabel = 'Варианты результатов';

    protected static ?string $slug = 'result-options';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Данные';
    protected static ?int $navigationSort = 2;
    protected static ?string $navigationLabel = 'Варианты результатов';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //name
                TextInput::make('name')
                    ->label('Вариант')
                    ->required()
                    ->autofocus(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //name
                TextColumn::make('name')
                    ->label('Вариант')
                    ->searchable()
                    ->sortable(),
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
            'index' => Pages\ListResultOptions::route('/'),
            'create' => Pages\CreateResultOption::route('/create'),
            'edit' => Pages\EditResultOption::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return [];
    }
}
