<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Modules\Repair\Filament\Resources\DoneRemontResource\Pages\ManageDoneRemont;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Modules\Repair\Enums\RepairStatusesEnum;
use Modules\Repair\Enums\WarehousesEnum;
use Modules\Repair\Filament\Resources\DoneRemontResource\Pages;
use Modules\Repair\Models\Contract;
use Modules\Repair\Models\DevicePart;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\ResultOption;
use Modules\Repair\Models\Service;

class DoneRemontResource extends Resource
{
    protected static ?string $model = Repair::class;

    protected static ?string $slug = 'done-remont';

    protected static ?int $navigationSort = 3;

    protected static ?string $label = 'Готовые устройства';
    protected static ?string $pluralLabel = 'Готовые устройства';

    protected static string | \UnitEnum | null $navigationGroup = 'Ремонт';
    protected static ?string $navigationLabel = 'Готовые устройства';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                //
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
                    ->description(function ($record) {
                        return $record->contract?->contragent?->phone;
                    })
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('device.factory_number')
                    ->label('Счетчик')
                    ->description(function ($record) {
                        return $record->device->model->name;
                    })
                    ->sortable()
                    ->searchable(),

                TextColumn::make('defect')
                    ->wrap()
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Неисправности и деффекты'),

                TextColumn::make('results')
                    ->getStateUsing(function ($record) {
                        $selectedServices = $record->usedServices()->with('service')->get()->pluck('service.name')->toArray();

                        $selectedParts = $record->usedParts()->with('part')->get()->pluck('part.name')->toArray();

                        return array_merge($selectedServices, $selectedParts);
                    })
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Результат'),

                TextColumn::make('status')
                    ->formatStateUsing(function ($state) {
                        return RepairStatusesEnum::tryFrom($state)->label();
                    })
                    ->sortable()
                    ->searchable()
                    ->label('Статус'),

                //repaired_at
                TextColumn::make('repaired_at')
                    ->label('Отремонтировано')
                    ->since()
                    ->sortable()
                    ->description(function (Repair $record) {
                        return $record->repairedBy?->name;
                    })
                    ->toggleable()
                    ->dateTimeTooltip(),

                TextColumn::make('counter_from')
                    ->label('Показания счётчика')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('payment')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Плата за услугу')
                    ->sortable()
                    ->alignRight()
                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' '),

                //diagnostics_payment
                TextColumn::make('payments_sum_amount')
                    ->sum(['payments' => function ($query) {
                        $query->where('for_diagnostics', true);
                    }], 'amount')
                    ->label('Диагностика')
                    ->alignCenter()
                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' '),

                TextColumn::make('debt')
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->label('Долг')
                    ->alignRight()
                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' '),

                TextColumn::make('comment')
                    ->label('Комментарий')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->wrap(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('edit-remont')
                    ->icon('heroicon-o-pencil')
                    ->color('info')
                    ->label('')
                    ->schema([
                        TextInput::make('counter_from')
                            ->default(fn($record) => $record->counter_from)
                            ->label('Показание счётчика')
                            ->required(),

                        Select::make('result')
                            ->default(function ($record) {
                                $res = [];

                                $existingServiceIds = $record->usedServices()->pluck('service_id')->toArray();
                                $existingPartIds = $record->usedParts()->pluck('part_id')->toArray();

                                foreach ($existingPartIds as $partId) {
                                    $res[] = 'p_' . $partId;
                                }
                                foreach ($existingServiceIds as $serviceId) {
                                    $res[] = 's_' . $serviceId;
                                }
                                return $res;
                            })
                            ->multiple()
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
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Результат')
                                    ->required(),
                            ])->createOptionUsing(function ($data) {
                                return ResultOption::create($data)->name;
                            })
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
                            ->default(fn($record) => $record->repaired_at)
                            ->native(false)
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

                        //add services.type_id=null if not exists in repair_used_services
                        $analyseService = Service::whereNull('type_id')->orderBy('id')->first();
                        if ($analyseService) {
                            $record->usedServices()->firstOrCreate(['service_id' => $analyseService->id], [
                                'price' => $analyseService->price,
                                'amount' => 1,
                            ]);
                        }

                        $existingPartIds = $record->usedParts()->pluck('part_id')->toArray();
                        $newPartIds = array_diff($devicePartIds, $existingPartIds);
                        $removedPartIds = array_diff($existingPartIds, $devicePartIds);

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
                $query->orderByDesc('repaired_at');
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDoneRemont::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereNotNull('repaired_at')
            ->where(function (Builder $query) {
                $query->where('status', '!=', RepairStatusesEnum::UNFIXABLE)
                    ->orWhereNull('status');
            })
            ->whereNull('issued_at')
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
            $details['Contract'] = $record->contract->number;
        }

        return $details;
    }
}
