<?php

namespace Modules\Inventory\Filament\Resources;

use App\Filament\GoodCategoryFields;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Inventory\Filament\Resources\OutFlowResource\Pages\ListOutFlows;
use Modules\Inventory\Models\OutFlow;
use Modules\Trade\Models\OrderItem;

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

    public static function table(Table $table): Table
    {
        return $table
//            ->defaultGroup('date')
            ->groupingDirectionSettingHidden()
            ->groups([
                Group::make('date')
                    ->label('Дата')
                    ->date('d.m.Y')
                    ->orderQueryUsing(function ($query) {
                        $query->orderBy('date', 'desc');
                    }),
            ])
            ->columns([
                TextColumn::make('date')->label('Дата')->date('d.m.Y'),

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
                    ->wrap()
                    ->summarize(Sum::make()->label('Сумма')->numeric())
                    ->sortable(),

                TextColumn::make('note')
                    ->label('Примечание')
                    ->wrap()
                    ->lineClamp(5)
                    ->extraAttributes(['class' => 'max-w-xs wrap-anywhere'])
                    ->sortable(),
            ])
            ->filters([
                GoodCategoryFields::filter(productFilterPath: 'type_item.item_id'),
                Filter::make('type_item')
                    ->schema([

                        Select::make('item_id')
                            ->relationship('item', 'name', modifyQueryUsing: fn (Builder $query, Get $get): Builder => GoodCategoryFields::constrainGoods($query, $get, '../category_id.value'))
                            ->label('Товар')
                            ->searchable()
                            ->preload(),
                    ])->columns(2)
                    ->query(function ($query, $data) {
                        if ($data['item_id']) {
                            $query->where('item_id', $data['item_id']);
                        }
                    }),
                //                Filter::make('type')
                //                    ->form([
                //                        Toggle::make('type')
                //                            ->label('Ремонт')
                //                            ->reactive()
                //                            ->afterStateUpdated(function ($state, callable $set) {
                //                                if ($state) {
                //                                    $set('type', true); // Agar o‘chirib qo‘yilsa, qiymatni tozalang
                //                                }
                //                            }),
                //                    ])->query(function ($query, $data) {
                //                        if ($data['type']) {
                //                            $query->where('type', 'repair');
                //                        }
                //                    })
                //                Filter::make('date')
                //                    ->form([
                //                        DatePicker::make('date')
                //                            ->default(Carbon::today())
                //                            ->locale('uz'),
                //                    ])->query(function ($query, array $data) {
                //                        return $query->where('date', $data);
                //                    })->columns(2),
            ], FiltersLayout::AboveContent)
            ->persistSortInSession(false)
            ->filtersFormColumns(2)
            ->recordActions([
                EditAction::make()
                    ->visible(function ($record) {
                        return $record->type == 'outflow';
                    }),
                DeleteAction::make()
                    ->visible(function ($record) {
                        return $record->type == 'outflow';
                    }),

                Action::make('order')
                    ->label('Продажа')
                    ->url(fn ($record) => url('trade/orders/'.str_replace('oi', '', $record->type_id)))
                    ->openUrlInNewTab()
                    ->visible(function ($record) {
                        return $record->type == 'order';
                    }),
            ])
            ->defaultSort(fn ($query) => $query->orderBy('date', 'desc')->orderBy('created_at', 'desc'))
            ->defaultKeySort(false)
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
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

    public static function getEloquentQuery(): Builder
    {
        $modelAQuery = OutFlow::query()->select([
            DB::raw('"outflow"."id"::TEXT as id'),
            'date',
            'warehouse_id',
            'item_id as item_id',
            'amount',
            'note as note',
            DB::raw("'outflow' as type"),
            'id as type_id',
            'outflow.created_at',
        ]);

        $modelBQuery = OrderItem::query()
            ->joinRelationship('order')
            ->whereNotNull('orders.date')
            ->whereNull('orders.deleted_at')
            ->select([
                DB::raw('("order_items"."id" || \'oi\') as id'),
                DB::raw('orders.date as date'),
                'order_items.warehouse_id',
                'order_items.item_id',
                'order_items.amount',
                DB::raw('orders.note as note'),
                DB::raw("'order' as type"),
                'orders.id as type_id',
                'orders.created_at',
            ]);
        $unionQuery = $modelAQuery->unionAll($modelBQuery);

        return OutFlow::query()->fromSub($unionQuery, 'outflow');
    }
}
