<?php

namespace Modules\Inventory\Filament\Resources;

use App\Filament\GoodCategoryFields;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Modules\Inventory\Filament\Resources\OutFlowResource\Pages\ListOutFlows;
use Modules\Inventory\Models\OutFlow;

class OutFlowResource extends Resource
{
    protected static ?string $model = OutFlow::class;

    protected static ?string $modelLabel = 'Расход';

    protected static ?string $breadcrumb = 'Расход';

    protected static ?string $navigationLabel = 'Расход';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Склад';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([

                GoodCategoryFields::select(),

                Select::make('item_id')
                    ->label('Товар')
                    ->reactive()
                    ->searchable()
                    ->relationship('item', 'name', modifyQueryUsing: fn (Builder $query, Get $get): Builder => GoodCategoryFields::constrainGoods($query, $get))
                    ->preload()
                    ->default(fn ($record) => $record?->item_id),

                TextInput::make('amount')
                    ->label('Количество')
                    ->required(),

                DatePicker::make('date')
                    ->label('Дата создания')
                    ->default(now()),

                Select::make('warehouse_id')
                    ->label('Склад')
                    ->relationship('warehouse', 'name')
                    ->required(),
                Textarea::make('note')
                    ->label('Примечание')
                    ->rows(4)
                    ->columnSpan(2),
            ])
            ->columns(2);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOutFlows::route('/'),
            //            'create' => Pages\CreateOutFlow::route('/create'),
            //            'edit' => Pages\EditOutFlow::route('/{record}/edit'),
        ];
    }
}
