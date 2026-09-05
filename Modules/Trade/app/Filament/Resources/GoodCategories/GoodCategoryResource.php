<?php

namespace Modules\Trade\Filament\Resources\GoodCategories;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Trade\Filament\Resources\GoodCategories\Pages\ManageGoodCategories;
use Modules\Trade\Models\GoodCategory;
use Modules\Trade\Rules\UniqueGoodCategoryName;
use UnitEnum;

class GoodCategoryResource extends Resource
{
    protected static ?string $model = GoodCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $label = 'Категория товара';

    protected static ?string $pluralLabel = 'Категории товаров';

    protected static ?string $slug = 'good-categories';

    protected static string|UnitEnum|null $navigationGroup = 'Данные';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Категории товаров';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Название')
                    ->required()
                    ->maxLength(255)
                    ->rules(fn (?GoodCategory $record): array => [
                        new UniqueGoodCategoryName($record?->id),
                    ]),

                TextInput::make('sort_order')
                    ->label('Порядок сортировки')
                    ->default(1000)
                    ->numeric()
                    ->rules(['required', 'integer'])
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('goods_count')
                    ->label('Товары')
                    ->counts('goods')
                    ->sortable(),

                TextInputColumn::make('sort_order')
                    ->label('Порядок')
                    ->rules(['required', 'integer'])
                    ->disabled(fn (GoodCategory $record): bool => ! auth()->user()?->can('update', $record))
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->disabled(fn (GoodCategory $record): bool => (int) $record->getAttribute('goods_count') > 0)
                    ->tooltip(fn (GoodCategory $record): ?string => (int) $record->getAttribute('goods_count') > 0
                        ? 'Сначала уберите товары из этой категории.'
                        : null),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderBy('sort_order')
                ->orderBy('name'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGoodCategories::route('/'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::getModel()::count() > 0 ? 'success' : 'gray';
    }
}
