<?php

namespace Modules\Inventory\Filament\Resources;

use App\Filament\GoodCategoryFields;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Actions\MergeReceipts;
use Modules\Inventory\Filament\Resources\ReceiptResource\Pages\BatchReceipt;
use Modules\Inventory\Filament\Resources\ReceiptResource\Pages\ListReceipts;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Models\Good;

class ReceiptResource extends Resource
{
    protected static ?string $model = Receipt::class;

    protected static ?string $navigationLabel = 'Приход';

    protected static ?string $modelLabel = 'Приход';

    protected static ?string $breadcrumb = 'Приход';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Склад';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                GoodCategoryFields::select(),

                Select::make('item_id')
                    ->relationship('item', 'name', modifyQueryUsing: fn (Builder $query, Get $get): Builder => GoodCategoryFields::constrainGoods($query, $get))
                    ->label('Товар')
                    ->searchable()
                    ->preload()
                    ->reactive()
                    ->required()
                    ->afterStateUpdated(function ($state, Get $get, Set $set) {
                        if ($state) {
                            $item = Good::find($state);
                            if ($item) {
                                $set('cost', $item->cost);
                            }
                        } else {
                            $set('cost', null);
                        }
                    }),

                TextInput::make('amount')
                    ->label('Количество')
                    ->live(onBlur: true)
                    ->helperText(function (Get $get): ?string {
                        $itemId = $get('item_id');
                        $amount = (float) ($get('amount') ?? 0);
                        if (! $itemId || $amount <= 0) {
                            return null;
                        }
                        $units = Good::find($itemId)?->units_per_package;
                        if (! $units || $units < 1) {
                            return null;
                        }

                        return Good::formatPackageBreakdown($amount, $units);
                    })
                    ->required(),

                TextInput::make('cost')
                    ->label('Цена')
                    ->hint('(*Себестоимость)')
                    ->numeric()
                    ->suffix(fn (Get $get) => $get('item_id') ? Good::find($get('item_id'))->currency->name : '')
                    ->required(),

                Select::make('warehouse_id')
                    ->label('Склад')
                    ->default(Warehouse::MainId)
                    ->relationship('warehouse', 'name')
                    ->columnSpan(1)
                    ->required(),

                DatePicker::make('date')
                    ->label('Дата создания')
                    ->required()
                    ->default(now()),

                Grid::make(1)
                    ->columnSpan(2)
                    ->schema([
                        Textarea::make('note')
                            ->label('Примечание'),
                    ]),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->groups([
                Group::make('date')
                    ->label('Дата')
                    ->date('d.m.Y')
                    ->orderQueryUsing(function ($query) {
                        $query->orderBy('date', 'desc');
                    }),
            ])
            ->defaultGroup('date')
            ->groupingDirectionSettingHidden()
            ->columns([
                TextColumn::make('date')->label('Дата')
                    ->sortable()
                    ->date('d.m.Y'),

                TextColumn::make('warehouse.name')
                    ->label('Склад')
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('item.category.name')
                    ->label('Категория')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('item.name')
                    ->label('Товар')
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('amount')
                    ->label('Количество')
                    ->alignCenter()
//                    ->summarize(Sum::make()->label('Сумма')->numeric())
                    ->sortable(),

                TextColumn::make('package_breakdown')
                    ->label('В коробках')
                    ->alignCenter()
                    ->state(fn (Receipt $record): string => $record->item?->units_per_package
                        ? Good::formatPackageBreakdown($record->amount, $record->item->units_per_package)
                        : '—'),

                TextColumn::make('cost')
                    ->label('Цена')
                    ->numeric()
                    ->alignRight()
                    ->sortable(),

                TextColumn::make('item.currency.name')
                    ->label('Валюта')
                    ->alignLeft()
                    ->sortable(),

                TextColumn::make('note')
                    ->label('Примечание')
                    ->limit(30)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->wrap()
                    ->sortable(),
            ])
            ->filters([
                GoodCategoryFields::filter(productFilterPath: 'item.item_id'),
                Filter::make('item')
                    ->schema([
                        Select::make('item_id')
                            ->label('Товар')
                            ->searchable()
                            ->options(fn (Get $get): array => GoodCategoryFields::constrainGoods(Good::query(), $get, '../category_id.value')->pluck('name', 'id')->all()),
                    ])
                    ->query(function ($query, $data) {
                        if ($data['item_id']) {
                            $query->where('item_id', $data['item_id']);
                        }
                    }),
            ], FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->recordActions([
                Action::make('edit')
                    ->label('Изменить')
//                    ->icon('heroicon-pencil-square')
                    ->icon(Heroicon::PencilSquare)
                    ->url(fn (Receipt $record) => static::getUrl('batch-edit', ['record' => $record])),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkAction::make('merge')
                    ->label('Объединить')
                    ->icon('heroicon-o-squares-plus')
                    ->color('warning')
                    ->authorize(fn (): bool => auth()->user()->can('Update:Receipt') && auth()->user()->can('Delete:Receipt'))
                    ->requiresConfirmation()
                    ->modalHeading('Объединить приходы')
                    ->modalDescription('Выберите минимум два прихода одного товара с одинаковыми складом, датой и ценой. Количество, примечания и заводские номера будут объединены в первый приход.')
                    ->modalSubmitActionLabel('Объединить')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records, BulkAction $action): void {
                        try {
                            MergeReceipts::run($records);
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title($exception->getMessage())->send();
                            $action->halt();
                        }

                        Notification::make()->success()->title('Приходы объединены')->send();
                    }),
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort(fn ($query) => $query->orderBy('date', 'desc')->orderBy('created_at', 'desc'))
            ->defaultKeySort(false);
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
            'index' => ListReceipts::route('/'),
            'batch' => BatchReceipt::route('/batch'),
            'batch-edit' => BatchReceipt::route('/{record}/batch-edit'),
        ];
    }
}
