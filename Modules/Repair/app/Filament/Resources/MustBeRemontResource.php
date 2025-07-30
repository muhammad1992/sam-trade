<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Set;
use App\Models\Region;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Modules\Repair\Filament\Resources\MustBeRemontResource\Pages\ManageMustBeRemont;
use Modules\Repair\Filament\Resources\MustBeRemontResource\Pages\CreateMustBeRemont;
use Modules\Repair\Filament\Resources\MustBeRemontResource\Pages\EditMustBeRemontRegion;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Modules\Cash\Models\Currency;
use Modules\Repair\Enums\RepairStatusesEnum;
use Modules\Repair\Enums\WarehousesEnum;
use Modules\Repair\Filament\Resources\MustBeRemontResource\Pages;
use Modules\Repair\Models\Cashbox;
use Modules\Repair\Models\DefectOption;
use Modules\Repair\Models\DeviceModel;
use Modules\Repair\Models\DevicePart;
use Modules\Repair\Models\DeviceType;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\Service;

class MustBeRemontResource extends Resource
{
    protected static ?string $model = Repair::class;

    protected static ?string $slug = 'must-be-remont';

    protected static ?int $navigationSort = 2;

    protected static ?string $label = 'Ремонтируемые устройства';
    protected static ?string $pluralLabel = 'Ремонтируемые устройства';

    protected static string | \UnitEnum | null $navigationGroup = 'Ремонт';
    protected static ?string $navigationLabel = 'Ремонтируемые устройства';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-wrench';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([

                Flex::make([
                    Fieldset::make('Абонент')
                        ->schema([
                            Select::make('province_id')
                                ->optionsLimit(200)
                                ->relationship('province', 'name', modifyQueryUsing: function ($query) {
                                    return $query->orderBy('name');
                                })
                                ->default(1)
                                ->createOptionForm([
                                    TextInput::make('name')
                                        ->label('Область')
                                        ->required(),
                                    Toggle::make('status')
                                        ->label('Актив')
                                        ->default(1)
                                        ->required(),
                                ])
                                ->afterStateUpdated(function (Set $set) {
                                    $set('region_id', null);
                                })
                                ->label('Область')
                                ->required()
                                ->reactive(),

                            Select::make('region_id')
                                ->relationship('region', 'name')
                                ->options(function ($get) {
                                    $provinceId = $get('province_id');

                                    if ($provinceId) {
                                        return Region::where('province_id', $provinceId)
                                            ->orderBy('power_station_number')
                                            ->orderBy('name')
                                            ->pluck('name', 'id')
                                            ->toArray();
                                    }

                                    return [];
                                })
                                ->createOptionForm([
                                    Select::make('province_id')
                                        ->relationship('province', 'name')
                                        ->default(1)
                                        ->label('Область')
                                        ->required()
                                        ->reactive(),
                                    TextInput::make('name')
                                        ->label('Регион / ЭСП')
                                        ->required(),
                                    Toggle::make('status')
                                        ->default(1)
                                        ->label('Актив')
                                        ->required(),
                                ])
                                ->label('Регион / ЭСП')
                                ->required()
                                ->reactive(),
                        ])
                        ->extraAttributes([
                            'class' => 'bg-white dark:bg-gray-900',
                        ])
                        ->columns(2),

                    Fieldset::make('Счетчик')
                        ->columns(2)
                        ->schema([
                            TextInput::make('device.factory_number')
                                ->label('Заводской номер')
                                ->required(),

                            Select::make('device.model_id')
                                ->searchable()
                                ->options(DeviceModel::query()->orderBy('name')->pluck('name', 'id'))
                                ->optionsLimit(200)
                                ->label('Тип счетчика')
                                //todo: bu joy ishlaymayapti, ishlating
                                ->createOptionForm(function () {
                                    return [
                                        Select::make('type_id')
                                            ->label('Тип устройства')
                                            ->options(DeviceType::query()->orderBy('name')->pluck('name', 'id')),
                                        //todo: qo'shgandan keyin options da chiqmayapti
//                                        ->createOptionForm(function () {
//                                            return [
//                                                TextInput::make('name')
//                                                    ->label('Тип устройства')
//                                                    ->required(),
//                                            ];
//                                        })
//                                        ->createOptionUsing(function ($data) {
//                                            return DeviceType::create($data)->getKey();
//                                        })
                                        TextInput::make('name')
                                            ->label('Тип счетчика')
                                            ->required(),
                                    ];
                                })
                                ->createOptionUsing(function ($data) {
                                    return DeviceModel::create($data)->getKey();
                                })
                                ->required(),

                            Select::make('defect')
                                ->multiple()
                                ->options(DefectOption::orderBy('name')->pluck('name', 'name')->toArray())
                                ->optionsLimit(200)
                                ->searchable()
                                ->label('Неисправности и деффекты')
                                ->optionsLimit(200)
                                ->createOptionForm([
                                    TextInput::make('name')
                                        ->label('Неисправность')
                                        ->required(),
                                ])->createOptionUsing(function ($data) {
                                    return DefectOption::create($data)->name;
                                })
                                ->columnSpan(2),

                            Textarea::make('comment')
                                ->label('Примечание')
                                ->columnSpan(2),
                        ])
                        ->extraAttributes([
                            'class' => 'bg-white dark:bg-gray-900',
                        ]),

                ])->columns(2)->columnSpan(4),

                Flex::make([
                    Fieldset::make('Оплата за диагностику')
                        ->schema([
                            Repeater::make('payments')
                                ->label('')
                                ->addActionLabel('Добавить')
                                ->addActionAlignment(Alignment::Start)
                                ->reorderable(false)
                                ->defaultItems(1)
                                ->columnSpan(4)
                                ->columns(4)
                                ->schema([
                                    TextInput::make('amount')
                                        ->label('Сумма')
                                        ->numeric()
                                        ->required(),

                                    Select::make('currency_id')
                                        ->label('Валюта')
                                        ->default(1)
                                        ->options(Currency::query()->pluck('name', 'id'))
                                        ->required(),

                                    Select::make('cashbox_id')
                                        ->label('Касса')
                                        ->default(1)
                                        ->options(Cashbox::query()->pluck('name', 'id'))
                                        ->required(),

                                    DatePicker::make('date')
                                        ->default(date('Y-m-d'))
                                        ->native(false)
                                        ->label('Дата')
                                        ->required()
                                ]),
//                        ]),
                        ])->columns(2)->columnSpan(4),

                    Fieldset::make('')
                        ->extraAttributes([
                            'class' => 'border-none',
                        ])

                ])->columnSpan(4),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('contract.number')
                    ->label('Договор')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('receipt_date')
                    ->label('Дата приема')
                    ->sortable()
                    ->date(),

                TextColumn::make('contract.contragent.name')
                    ->label('Абонент')
                    ->sortable()
                    ->description(function ($record) {
                        return $record->contract?->contragent?->phone;
                    })
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('device.model.type.name')
                    ->label('Тип счетчика')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('device.factory_number')
                    ->label('Счетчик')
                    ->sortable()
                    ->description(function ($record) {
                        return $record->device->model->name;
                    })
                    ->searchable(),

                TextColumn::make('defect')
                    ->sortable()
                    ->searchable()
                    ->label('Неисправности и деффекты')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->wrap(),

                TextColumn::make('counter_from')
                    ->label('Показания счётчика')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                ToggleColumn::make('mr_teibo')
                    ->label('Mr. Teibo')
                    ->afterStateUpdated(fn($record, $state) => $record->update(['mr_teibo' => $state])),

                //diagnostics_payment
                TextColumn::make('payments_sum_amount')
                    ->sum(['payments' => function ($query) {
                        $query->where('for_diagnostics', true);
                    }], 'amount')
                    ->label('Диагностика')
                    ->alignCenter()
                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' '),

                TextColumn::make('comment')
                    ->label('Комментарий')
                    ->sortable()
                    ->searchable()
                    ->toggleable()
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('type_id')
                    ->options(DeviceType::orderBy('name')->pluck('name', 'id')->toArray())
                    ->label('Тип устройства')
                    ->query(function ($query, $data) {
                        $typeId = $data['value'];
                        if ($typeId) {
                            $query->whereHas('device', function ($query) use ($typeId) {
                                $query->whereHas('model', function ($query) use ($typeId) {
                                    $query->where('type_id', $typeId);
                                });
                            });
                        }
                    }),
                TrashedFilter::make(),
                TernaryFilter::make('mr_teibo')
                    ->label('Mr.Tiebo')
                    ->nullable()
                    ->placeholder('Все')
                    ->trueLabel('только Mr.Tiebo')
                    ->falseLabel('кроме Mr.Tiebo')
            ])
            ->recordActions([
                EditAction::make(),

                Action::make('repair')
                    ->label('Ремонт')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->color('info')
                    ->schema([
                        TextInput::make('counter_from')
                            ->default(fn($record) => $record->counter_from)
                            ->label('Показание счётчика')
                            ->required(),

                        Select::make('result')
                            ->multiple()
                            //todo: default
                            ->default(function ($record) {
                                $selectedServices = $record->usedServices()->pluck('service_id')->toArray();
                                $selectedParts = $record->usedParts()->pluck('part_id')->toArray();

                                $defaultValues = [];

                                foreach ($selectedServices as $serviceId) {
                                    $defaultValues[] = 's_' . $serviceId;
                                }

                                foreach ($selectedParts as $partId) {
                                    $defaultValues[] = 'p_' . $partId;
                                }

                                return $defaultValues;
                            })
                            ->options(function ($record) {
                                //todo get by repair.device.model.type_id
                                $services = Service::where('type_id', $record->device->model->type_id)
                                    ->orWhereNull('type_id')
                                    ->orderBy('name')
                                    ->get();

                                //todo get by repair.device.model.type_id
                                $deviceParts = DevicePart::whereHas('types', function ($query) use ($record) {
                                    $query->where('device_types.id', $record->device->model->type_id);
                                })
                                    ->orderBy('name')
                                    ->get();

                                $options = [];

                                foreach ($services as $service) {
                                    $options['s_' . $service->id] = $service->name;
                                }

                                foreach ($deviceParts as $devicePart) {
                                    $options['p_' . $devicePart->id] = $devicePart->name;
                                }

                                return $options;
                            })
                            ->optionsLimit(200)
                            ->searchable()
                            ->label('Результат')
                            ->required(),

                        Textarea::make('comment')
                            ->default(fn($record) => $record->comment)
                            ->label('Комментарий')
                            ->nullable(),

                        Select::make('status')
                            ->default(fn($record) => $record->status)
                            ->label('Статус')
                            ->options(RepairStatusesEnum::getAllAsOptions())
                            ->required(),

                        DatePicker::make('repaired_date')
                            ->native(false)
                            ->default(Carbon::today())
                            ->closeOnDateSelection()
                            ->label('Дата проверки')
                            ->required(),
                    ])
                    ->action(function (array $data, Repair $record) {
                        $repaired_date = data_get($data, 'repaired_date');

                        if ($repaired_date == Carbon::today()->format('Y-m-d')) {
                            $repaired_at = Carbon::now();
                        } else {
                            $repaired_at = $repaired_date;
                        }

                        $selectedResults = data_get($data, 'result', []);

                        $serviceIds = [];
                        $devicePartIds = [];

                        foreach ($selectedResults as $id) {
                            if (str_starts_with($id, 's_')) {
                                $serviceIds[] = str_replace('s_', '', $id);
                            } elseif (str_starts_with($id, 'p_')) {
                                $devicePartIds[] = str_replace('p_', '', $id);
                            }
                        }

                        //todo fix
                        $services = Service::whereIn('id', $serviceIds)->get();

                        //todo fix
                        $deviceParts = DevicePart::whereIn('id', $devicePartIds)->get();


                        $record->update([
                            'counter_from' => data_get($data, 'counter_from'),
                            'status' => data_get($data, 'status'),
                            'comment' => data_get($data, 'comment'),
                            'repaired_at' => $repaired_at,
                            'repaired_by' => auth()->id(),
                        ]);

                        //add services.type_id=null if not exists in repair_used_services
                        $analyseService = Service::whereNull('type_id')->orderBy('id')->first();
                        if ($analyseService) {
                            $record->usedServices()->firstOrCreate(['service_id' => $analyseService->id], [
                                'price' => $analyseService->price,
                                'amount' => 1,
                            ]);
                        }
                        $existingServiceIds = $record->usedServices()->pluck('service_id')->toArray();
                        $serviceIds[] = $analyseService->id;
                        //todo yo'qlarini qo'shish
                        $newServiceIds = array_diff($serviceIds, $existingServiceIds);
                        //todo kerak emaslarni o'chirish
                        $removedServiceIds = array_diff($existingServiceIds, $serviceIds);

                        if (!empty($removedServiceIds)) {
                            $record->usedServices()->whereIn('service_id', $removedServiceIds)->delete();
                        }
                        foreach ($newServiceIds as $serviceId) {
                            $service = $services->firstWhere('id', $serviceId);
                            if ($service) {
                                $record->usedServices()->create([
                                    'service_id' => $service->id,
                                    'price' => $service->price,
                                    'amount' => 1,
                                ]);
                            }
                        }

                        $existingPartIds = $record->usedParts()->pluck('part_id')->toArray();
                        $newPartIds = array_diff($devicePartIds, $existingPartIds);
                        $removedPartIds = array_diff($existingPartIds, $devicePartIds);

                        if (!empty($removedPartIds)) {
                            $record->usedParts()->whereIn('part_id', $removedPartIds)->delete();
                        }

                        foreach ($newPartIds as $partId) {
                            $devicePart = $deviceParts->firstWhere('id', $partId);
                            if ($devicePart) {
                                $record->usedParts()->create([
                                    'warehouse_id' => WarehousesEnum::OFFICE,
                                    'part_id' => $devicePart->id,
                                    'price' => $devicePart->price,
                                    'amount' => 1,
                                ]);
                            }
                        }

                        Notification::make()
                            ->title('Data saved successfully!')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort(function ($query) {
                $query->orderBy('receipt_date', 'asc')
                    ->orderBy('id', 'asc');
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMustBeRemont::route('/'),
            'create' => CreateMustBeRemont::route('/create'),
            'edit' => EditMustBeRemontRegion::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereNull('repaired_at')
            ->where(function (Builder $query) {
                $query->where('status', '!=', RepairStatusesEnum::UNFIXABLE)
                    ->orWhereNull('status');
            })
            ->withoutGlobalScope(SoftDeletingScope::class);
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['contragent', 'contract']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['contragent.name', 'contract.number'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = [];

        if ($record->contragent) {
            $details['Contragent'] = $record->contragent->name;
        }

        if ($record->company) {
            $details['Company'] = $record->company->name;
        }

        return $details;
    }
}
