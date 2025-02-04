<?php

namespace Modules\Inventory\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Modules\Inventory\Filament\Resources\OutFlowResource\Pages;
use Modules\Inventory\Filament\Resources\OutFlowResource\RelationManagers;
use Modules\Inventory\Models\OutFlow;
use Modules\Inventory\Repositories\OutflowRepair;
use Modules\Repair\Models\DevicePart;
use Modules\Repair\Models\DeviceType;
use Modules\Repair\Models\RepairUsedPart;

class OutFlowResource extends Resource
{
    protected static ?string $model = OutFlow::class;

    protected static ?string $modelLabel = 'Расход';

    protected static ?string $breadcrumb = 'Расходы';

    protected static ?string $navigationLabel = 'Расходы';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Склад';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make(3)
                    ->schema([
                        Forms\Components\Select::make('warehouse_id')
                            ->label('Склад')
                            ->relationship('warehouse', 'name')
                            ->required(),

                        Select::make('type_id')
                            ->label('Тип устройства')
                            ->searchable()
                            ->reactive()
                            ->options(DeviceType::all()->pluck('name', 'id'))
                            ->afterStateUpdated(fn(callable $set) => $set('item_id', null))
                            ->default(fn($record) => $record?->item?->type_id)
                            ->required(),

                        Forms\Components\Select::make('item_id')
                            ->label('Запчасть')
                            ->reactive()
                            ->searchable()
                            ->options(function (callable $get) {
                                $typeId = $get('type_id'); // Type ID ni oladi
                                if (!$typeId) {
                                    return []; // Agar type tanlanmagan bo‘lsa, bo‘sh array
                                }
                                return DeviceType::find($typeId)->parts()
                                    ->select('device_parts.id', 'device_parts.name')
                                    ->pluck('name', 'id');
                            })
                            ->default(fn($record) => $record?->item_id),
                        Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('amount')
                                    ->label('Количество')
                                    ->required(),

                                DatePicker::make('date')
                                    ->label('Дата создания')
                                    ->default(now()),
                            ]),

                        Grid::make(1)
                            ->columnSpan(3)
                            ->schema([
                                Forms\Components\Textarea::make('note')
                                    ->label('Примечание')
                            ])
                    ])
            ]);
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

                TextColumn::make('item.types.name')
                    ->label('Тип устройства')
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('item.name')
                    ->label('Запчасть')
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
                    ->sortable(),
            ])
            ->filters([
                Filter::make('type_item')
                    ->form([
                        Select::make('type_id')
                            ->label('Тип устройства')
                            ->searchable()
                            ->options(DeviceType::all()->pluck('name', 'id'))
                            ->reactive()
                            ->afterStateUpdated(fn($state, callable $set) => $set('item_id', null)),

                        Select::make('item_id')
                            ->label('Запчасть')
                            ->searchable()
                            ->optionsLimit(200)
                            ->options(function (Forms\Get $get) {
                                $typeId = $get('type_id');
                                if ($typeId) {
                                    return DevicePart::whereHas('types', function ($q) use ($typeId) {
                                        $q->where('device_types.id', $typeId);
                                    })
                                        ->select(['device_parts.id', 'device_parts.name'])
                                        ->pluck('name', 'id');
                                }
                                return [];
                            })
                    ])->columns(2)
                    ->query(function ($query, $data) {
                        if ($data['type_id']) {
                            $query->whereHas('item', function ($q) use ($data) {
                                $q->whereHas('types', function ($q) use ($data) {
                                    $q->where('device_types.id', $data['type_id']);
                                });
                            });
                        }
                        if ($data['item_id']) {
                            $query->where('item_id', $data['item_id'])
                                ->whereHas('item', function ($q) use ($data) {
                                    $q->where('type_id', $data['type_id']);
                                });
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
            ->actions([
                Tables\Actions\EditAction::make()
                    ->mutateRecordDataUsing(function (array $data): array {
                        $data['type_id'] = DevicePart::whereId($data['item_id'])->first()->type_id;
                        return $data;
                    })->visible(function ($record) {
                        return $record->type == 'outflow';
                    }),
                Tables\Actions\DeleteAction::make()
                    ->visible(function ($record) {
                        return $record->type == 'outflow';
                    }),

                Tables\Actions\Action::make('remont')
                    ->label('Remont')
                    ->url(fn($record) => url('repair/certificate-page?repair_id=' . $record->id))
                    ->openUrlInNewTab()
                    ->visible(function ($record) {
                        return $record->type == 'repair';
                    })


            ])
            ->defaultSort('date', 'desc')
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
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
            'index' => Pages\ListOutFlows::route('/'),
//            'create' => Pages\CreateOutFlow::route('/create'),
//            'edit' => Pages\EditOutFlow::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $modelAQuery = OutFlow::query()->select([
            DB::raw('"outflow"."id"::TEXT as id'),
            'date',
            'warehouse_id',
            'item_id as item_id',
            'amount',
            'note as note',
            DB::raw("'outflow' as type"),
        ]);

        $modelBQuery = RepairUsedPart::query()
            ->joinRelationship('repair')
            ->whereNotNull('repairs.repaired_at')
            ->select([
                DB::raw('("repairs"."id" || \'r\') as id'),
                DB::raw('repairs.repaired_at as date'),
                'warehouse_id',
                'part_id as item_id',
                'amount',
                DB::raw('repairs.seal_number as note'),
                DB::raw("'repair' as type"),
            ]);
        $unionQuery = $modelAQuery->unionAll($modelBQuery);
//        return OutFlow::query()->fromSub($unionQuery, 'combined');
        return $unionQuery;
    }
}
