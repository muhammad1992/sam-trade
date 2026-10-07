<?php

namespace Modules\Cash\Filament\Resources;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Cash\Filament\Resources\CashboxesResource\Pages\ManageCashboxes;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxCategory;

class CashboxesResource extends Resource
{
    protected static ?string $model = Cashbox::class;

    protected static ?string $slug = 'cashboxes';

    protected static ?string $label = 'Касса';

    protected static ?string $pluralLabel = 'Кассы';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Касса';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Кассы';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Название кассы')
                    ->required(),

                Select::make('status')
                    ->label('Статус')
                    ->options(Cashbox::statusOptions())
                    ->default(Cashbox::STATUS_ACTIVE)
                    ->required(),

                Select::make('category_id')
                    ->label('Категория')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload()
                    ->createOptionForm([
                        TextInput::make('name')
                            ->label('Название категории')
                            ->required()
                            ->maxLength(255)
                            ->unique(CashboxCategory::class, 'name'),
                    ]),

                TextInput::make('sort_order')
                    ->label('Порядок сортировки')
                    ->helperText('Меньшие значения отображаются выше.')
                    ->default(1000)
                    ->integer()
                    ->minValue(0)
                    ->maxValue(2147483647)
                    ->required(),

                //                Placeholder::make('created_at')
                //                    ->label('Created Date')
                //                    ->content(fn(?Cashbox $record): string => $record?->created_at?->diffForHumans() ?? '-'),
                //
                //                Placeholder::make('updated_at')
                //                    ->label('Last Modified Date')
                //                    ->content(fn(?Cashbox $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('category.name')
                    ->label('Категория')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Название кассы')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Статус')
                    ->formatStateUsing(fn (string $state): string => Cashbox::statusOptions()[$state])
                    ->badge()
                    ->color(fn (string $state): string => $state === Cashbox::STATUS_ACTIVE ? 'success' : 'gray')
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->label('Порядок сортировки')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(Cashbox::statusOptions()),
                SelectFilter::make('category_id')
                    ->label('Категория')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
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
            'index' => ManageCashboxes::route('/'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }
}
