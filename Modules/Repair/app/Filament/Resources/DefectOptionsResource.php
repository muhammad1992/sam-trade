<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Repair\Filament\Resources\DefectOptionsResource\Pages\ListDefectOptions;
use Modules\Repair\Filament\Resources\DefectOptionsResource\Pages\CreateDefectOptions;
use Modules\Repair\Filament\Resources\DefectOptionsResource\Pages\EditDefectOptions;
use App\Filament\Resources\DefectOptionsResource\Pages;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Repair\Models\DefectOption;

class DefectOptionsResource extends Resource
{
    protected static ?string $model = DefectOption::class;

    protected static ?string $label = 'Варианты дефектов';
    protected static ?string $pluralLabel = 'Варианты дефектов';

    protected static ?string $slug = 'defect-options';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static string | \UnitEnum | null $navigationGroup = 'Данные';
    protected static ?int $navigationSort = 1;
    protected static ?string $navigationLabel = 'Варианты дефектов';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Вариант')
                    ->required(),

//                Placeholder::make('created_at')
//                    ->label('Created Date')
//                    ->content(fn(?DefectOption $record): string => $record?->created_at?->diffForHumans() ?? '-'),
//
//                Placeholder::make('updated_at')
//                    ->label('Last Modified Date')
//                    ->content(fn(?DefectOption $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Вариант')
                    ->searchable()
                    ->sortable(),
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
            'index' => ListDefectOptions::route('/'),
            'create' => CreateDefectOptions::route('/create'),
            'edit' => EditDefectOptions::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }
}
