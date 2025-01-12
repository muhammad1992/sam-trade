<?php

namespace Modules\Repair\Filament\Resources;

use App\Filament\Resources\DefectOptionsResource\Pages;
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
use Modules\Repair\Models\DefectOption;

class DefectOptionsResource extends Resource
{
    protected static ?string $model = DefectOption::class;

    protected static ?string $label = 'Варианты дефектов';
    protected static ?string $pluralLabel = 'Варианты дефектов';

    protected static ?string $slug = 'defect-options';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Данные';
    protected static ?int $navigationSort = 1;
    protected static ?string $navigationLabel = 'Варианты дефектов';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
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
            'index' => \Modules\Repair\Filament\Resources\DefectOptionsResource\Pages\ListDefectOptions::route('/'),
            'create' => \Modules\Repair\Filament\Resources\DefectOptionsResource\Pages\CreateDefectOptions::route('/create'),
            'edit' => \Modules\Repair\Filament\Resources\DefectOptionsResource\Pages\EditDefectOptions::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }
}
