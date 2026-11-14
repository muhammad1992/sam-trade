<?php

namespace Modules\Trade\Filament\Resources\GoodResource;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Cash\Models\Currency;
use Modules\Trade\Filament\Resources\GoodResource\Pages\ListGoods;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\GoodCategory;
use Modules\Trade\Rules\UniqueGoodCategoryName;

class GoodResource extends Resource
{
    protected static ?string $model = Good::class;

    protected static ?string $label = 'Товар';

    protected static ?string $pluralLabel = 'Товары';

    protected static ?string $slug = 'goods';

    protected static string|\UnitEnum|null $navigationGroup = 'Данные';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Товары';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Название')
                    ->required(),

                Select::make('category_id')
                    ->label('Категория')
                    ->relationship(
                        name: 'category',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query
                            ->orderBy('sort_order')
                            ->orderBy('name'),
                    )
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->createOptionAction(fn (Action $action): Action => $action
                        ->authorize('create', GoodCategory::class))
                    ->createOptionForm([
                        TextInput::make('name')
                            ->label('Название')
                            ->required()
                            ->maxLength(255)
                            ->rules([new UniqueGoodCategoryName]),

                        TextInput::make('sort_order')
                            ->label('Порядок сортировки')
                            ->default(1000)
                            ->numeric()
                            ->rules(['required', 'integer'])
                            ->required(),
                    ]),

                Select::make('currency_id')
                    ->label('Валюта')
                    ->default(Currency::UZS_ID)
                    ->relationship('currency', 'name')
                    ->reactive()
                    ->required(),

                TextInput::make('cost')
                    ->label('Себестоимость')
                    ->numeric()
                    ->suffix(fn (Get $get) => $get('currency_id') ? Currency::find($get('currency_id'))->name : ''),

                TextInput::make('price')
                    ->label('Цена')
                    ->numeric()
                    ->suffix(fn (Get $get) => $get('currency_id') ? Currency::find($get('currency_id'))->name : ''),

                TextInput::make('sort_order')
                    ->default(1000)
                    ->label('Порядок сортировки')
                    ->numeric(),

                TextInput::make('units_per_package')
                    ->label('Кол-во в коробке')
                    ->helperText('Стандартное число устройств в одной коробке (напр. 6). Пусто — товар без коробки.')
                    ->numeric()
                    ->minValue(1),

                TextInput::make('min_stock')
                    ->label('Мин. остаток')
                    ->helperText('Если остаток на складе меньше или равен этому числу, товар помечается как «Заканчивается». Пусто — без контроля.')
                    ->integer()
                    ->minValue(0),

                Textarea::make('description')
                    ->label('Описание')
                    ->rows(3)
                    ->nullable(),

                Toggle::make('status')
                    ->label('Актив')
                    ->default(true)
                    ->inline(false)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('category.name')
                    ->label('Категория')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('currency.name')
                    ->label('Валюта')
                    ->sortable(),

                TextColumn::make('cost')
                    ->label('Себестоимость')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, '.', ' '))
                    ->suffix(fn ($record) => $record->currency_id ? " {$record->currency->name}" : '')
                    ->alignRight()
                    ->sortable(),

                TextColumn::make('price')
                    ->label('Цена')
                    ->numeric()
                    ->suffix(fn ($record) => $record->currency_id ? " {$record->currency->name}" : '')
                    ->alignRight()
                    ->sortable(),

                ToggleColumn::make('status')
                    ->label('Актив')
                    ->sortable(),

                TextInputColumn::make('sort_order')
                    ->label('Порядок')
                    ->rules(['required', 'integer'])
                    ->disabled(fn (Good $record): bool => ! auth()->user()?->can('update', $record))
                    ->toggleable()
                    ->toggledHiddenByDefault()
                    ->sortable(),

                TextColumn::make('units_per_package')
                    ->label('В коробке')
                    ->placeholder('—')
                    ->toggleable()
                    ->sortable(),

                TextColumn::make('min_stock')
                    ->label('Мин. остаток')
                    ->placeholder('—')
                    ->toggleable()
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Описание')
                    ->limit(50)
                    ->searchable()
                    ->wrap()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Категория')
                    ->relationship(
                        name: 'category',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query
                            ->orderBy('sort_order')
                            ->orderBy('name'),
                    )
                    ->preload(),

                SelectFilter::make('currency_id')
                    ->label('Валюта')
                    ->relationship('currency', 'name')
                    ->preload(),
            ], FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGoods::route('/'),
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
