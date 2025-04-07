<?php

namespace Modules\Repair\Filament\Resources;

use App\Models\Province;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Modules\Repair\Filament\Resources\ProvinceResource\Pages;

class ProvinceResource extends Resource
{
    protected static ?string $model = Province::class;

    protected static ?string $slug = 'provinces';

    protected static ?string $label = 'Область';
    protected static ?string $pluralLabel = 'Области';

    protected static ?string $navigationGroup = 'Данные';
    protected static ?int $navigationSort = 3;
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::getModel()::count() > 0 ? 'info' : 'gray';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')
                    ->label('Область')
                    ->required(),

                Toggle::make('status')
                    ->label('Актив')
                    ->default(1)
                    ->required(),

//                Placeholder::make('created_at')
//                    ->label('Created Date')
//                    ->hidden(fn($operation) => $operation === 'create')
//                    ->content(fn(?Province $record): string => $record?->created_at?->diffForHumans() ?? '-'),
//
//                Placeholder::make('updated_at')
//                    ->label('Last Modified Date')
//                    ->hidden(fn($operation) => $operation === 'create')
//                    ->content(fn(?Province $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextInputColumn::make('name')
                    ->searchable()
                    ->sortable(),

                ToggleColumn::make('status')
                    ->alignCenter()
                    ->label('Актив'),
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
            'index' => Pages\ManageProvinces::route('/'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }
}
