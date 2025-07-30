<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Set;
use App\Models\Region;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Actions\ActionGroup;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Modules\Repair\Filament\Resources\ContractResource\Pages\ListContracts;
use Modules\Repair\Filament\Resources\ContractResource\Pages\CreateContract;
use Modules\Repair\Filament\Resources\ContractResource\Pages\EditContract;
use Carbon\Carbon;
use Cheesegrits\FilamentPhoneNumbers\Forms\Components\PhoneNumber;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Repair\Enums\RepairStatusesEnum;
use Modules\Repair\Filament\Resources\ContractResource\Pages;
use Modules\Repair\Models\AccountNumber;
use Modules\Repair\Models\Cashbox;
use Modules\Repair\Models\Company;
use Modules\Repair\Models\Contract;
use Modules\Repair\Models\DefectOption;
use Modules\Repair\Models\DeviceModel;
use Modules\Repair\Models\DeviceType;
use Modules\Repair\Models\RepairPayment;

class ContractResource extends Resource
{
    protected static ?string $model = Contract::class;

    protected static ?string $slug = 'contracts';

    protected static ?int $navigationSort = 2;

    protected static ?string $label = 'Договор';
    protected static ?string $pluralLabel = 'Договоры';


    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string | \UnitEnum | null $navigationGroup = 'Ремонт';

    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([

                Flex::make([
                    Fieldset::make('Абонент')
                        ->schema([
                            TextInput::make('contragent.name')
                                ->label('Ф.И.О')
                                ->required(),

                            PhoneNumber::make('contragent.phone')
//                                ->placeholder('+998 (XX) XXX-XXXX')
                                ->label('Телефон')
                                ->required(),

                            Select::make('repair.province_id')
                                ->optionsLimit(200)
                                ->relationship('repair.province', 'name', modifyQueryUsing: function ($query) {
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
                                    $set('repair.region_id', null);
                                })
                                ->label('Область')
                                ->required()
                                ->reactive(),

                            Select::make('repair.region_id')
                                ->relationship('repair.region', 'name')
                                ->options(function ($get) {
                                    $provinceId = $get('repair.province_id');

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

                            Textarea::make('contragent.address')
                                ->label('Адрес')
                                ->columnSpan(2)
                                ->required(),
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

                            Select::make('repair.defect')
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
                                ->columnSpan(2)
                                ->required(),

                            Textarea::make('repair.comment')
                                ->label('Примечание')
                                ->columnSpan(2),
                        ])
                        ->extraAttributes([
                            'class' => 'bg-white dark:bg-gray-900',
                        ]),

                ])->columns(2)->columnSpan(4),

                Flex::make([

                    Fieldset::make('Договор')
                        ->schema([

                            TextInput::make('number')
                                ->label('Номер договора')
                                ->default(function () {
                                    $currentMonth = Carbon::now()->format('m');

                                    $lastRecord = Contract::where('created_at', '>=', Carbon::now()->startOfMonth())
                                        ->latest('created_at')
                                        ->first();

                                    if ($lastRecord && preg_match('/(\d+)$/', $lastRecord->number, $matches)) {
                                        $nextNumber = (int)$matches[1] + 1;
                                        $paddedNumber = Str::padLeft($nextNumber, 3, '0');
                                        return $currentMonth . '/' . $paddedNumber;
                                    }

                                    return $currentMonth . '/001';
                                })
                                ->required(),

                            DatePicker::make('date')
                                ->native(false)
                                ->label('Дата')
                                ->default(date('Y-m-d'))
                                ->required(),
                            Select::make('accountNumber.company_id')
                                ->label('Исполнитель')
                                ->optionsLimit(200)
                                ->reactive()
                                ->default(1)
                                ->options(Company::all()->pluck('name', 'id'))
                                ->afterStateUpdated(function (Set $set, $state) {
                                    $account_number_id = AccountNumber::where('company_id', $state)
                                        ->orderBy('id')
                                        ->value('id');

                                    //todo: bu joy ishlaymayapti, ishlating
                                    $set('account_number_id', $account_number_id);
                                })
                                ->searchable()
                                ->required(),

                            Select::make('account_number_id')
                                ->label('Счет')
                                ->required()
                                ->relationship('accountNumber', 'account_number')
                                ->options(function (Get $get) {
                                    $company_id = $get('accountNumber.company_id');
                                    if ($company_id) {
                                        return AccountNumber::where('company_id', $company_id)
                                            ->pluck('account_number', 'id')
                                            ->toArray();
                                    }
                                    return [];
                                })
                                ->reactive()
                                ->hint(function ($state) {
                                    if ($state) {
                                        $account_number = AccountNumber::find($state);
                                        return "МФО: {$account_number?->mfo}";
                                    } else {
                                        return '';
                                    }
                                })
                                ->default(1),
                        ])
                        ->extraAttributes([
                            'class' => 'bg-white dark:bg-gray-900',
                        ])
                        ->columnSpan(1),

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
                                        ->reactive()
                                        ->required(),

                                    Select::make('currency_id')
                                        ->label('Валюта')
                                        ->reactive()
                                        ->default(1)
                                        ->options(Currency::query()->pluck('name', 'id'))
                                        ->required(),

                                    Select::make('cashbox_id')
                                        ->label('Касса')
                                        ->reactive()
                                        ->default(1)
                                        ->options(fn() => Cashbox::query()->pluck('name', 'id'))
                                        ->required(),

                                    DatePicker::make('date')
                                        ->default(date('Y-m-d'))
                                        ->native(false)
                                        ->reactive()
                                        ->label('Дата')
                                        ->required(),

                                    Placeholder::make('total_sum')
                                        ->label('')
                                        ->content(function ($get, $record) {
                                            $totalSum = 0;
                                            $amount = $get('amount') ?? 0;
                                            if ($amount > 0 && $get('date') != '') {
                                                $currencyId = $get('currency_id') ?? 1;

                                                if ($currencyId == Currency::UZS_ID) {
                                                    $totalSum += $amount;
                                                } elseif ($currencyId == Currency::USD_ID) {
                                                    $currencyRate = (int)CurrencyRate::getRate(substr($get('date'), 0, 10));
                                                    $totalSum += $amount * $currencyRate;
                                                }
                                            }

                                            return "Сум: " . number_format($totalSum, 0, '.', ' ');
                                        })
                                        ->columnSpan(4)
                                        ->extraAttributes([
                                            'class' => 'text-right font-bold',
                                        ]),
                                ]),
//                        ]),
                        ])->columns(2)->columnSpan(4),
                ])->columnSpan(4),

                Flex::make([
                    Fieldset::make('Документы')
                        ->schema([
                            Repeater::make('documents')
                                ->label('')
                                ->relationship()
                                ->itemLabel('')
                                ->schema([
                                    TextInput::make('name')
                                        ->label('Название документа'),

                                    FileUpload::make('file')
                                        ->label('Документ')
                                        ->directory('contractFiles')
                                        ->downloadable()
                                        ->disk('public')
                                        ->multiple(false)
                                        ->openable(),

                                    Textarea::make('note')
                                        ->label('Примечание')
                                        ->columnSpanFull()
                                        ->maxLength(255)
                                        ->rows(3),
                                ])
                                ->columns(2)
                                ->defaultItems(0)
                                ->columnSpanFull(),
//                        ]),
                        ])->columns(2)->columnSpan(2),
                ])->columnSpan(1),


            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')
                    ->label('Номер')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('date')
                    ->label('Дата')
                    ->sortable()
                    ->date(),

                TextColumn::make('contragent.name')
                    ->label('Абонент')
                    ->description(function ($record) {
                        return $record->contragent->phone;
                    })
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('repair.device.factory_number')
                    ->label('Счетчик')
                    ->description(function ($record) {
                        return $record->repair->device->model->name;
                    })
                    ->sortable()
                    ->searchable(),

                TextColumn::make('repair.defect')
                    ->searchable()
                    ->sortable()
                    ->visible(fn($livewire) => $livewire->activeTab === 'Отремонтировано' || $livewire->activeTab === 'Сертифицированный' || $livewire->activeTab === 'Закрыто')
                    ->label('Неисправности и деффекты')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->wrap(),

                TextColumn::make('repair.results')
                    ->default(function ($record) {
                        $selectedServices = $record->repair->usedServices()->with('service')->get()->pluck('service.name')->toArray();

                        $selectedParts = $record->repair->usedParts()->with('part')->get()->pluck('part.name')->toArray();

                        return array_merge($selectedServices, $selectedParts);
                    })
                    ->visible(fn($livewire) => $livewire->activeTab === 'Отремонтировано' || $livewire->activeTab === 'Сертифицированный' || $livewire->activeTab === 'Закрыто')
                    ->label('Результат')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->wrap(),

                TextColumn::make('repair.status')
                    ->label('Статус')
                    ->sortable()
                    ->formatStateUsing(function ($state) {
                        return RepairStatusesEnum::tryFrom($state)->label();
                    })
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->badge()
                    ->visible(fn($livewire) => $livewire->activeTab === 'Отремонтировано' || $livewire->activeTab === 'Сертифицированный' || $livewire->activeTab === 'Закрыто')
                    ->color(function ($state) {
                        return match ($state) {
                            RepairStatusesEnum::FIXED->value => 'success',
                            RepairStatusesEnum::CHECKED->value => 'info',
                            RepairStatusesEnum::UNFIXABLE->value => 'danger',
                            default => 'secondary',
                        };
                    }),

                //repaired_at
                TextColumn::make('repair.repaired_at')
                    ->label('Отремонтировано')
                    ->since()
                    ->sortable()
                    ->description(function (Contract $record) {
                        return $record->repair->repairedBy?->name;
                    })
                    ->visible(fn($livewire) => $livewire->activeTab === 'Отремонтировано' || $livewire->activeTab === 'Сертифицированный' || $livewire->activeTab === 'Закрыто')
                    ->toggleable()
                    ->dateTimeTooltip(),

                //certified_at
                TextColumn::make('repair.certified_at')
                    ->label('Сертифицировано')
                    ->since()
                    ->sortable()
                    ->description(function (Contract $record) {
                        return $record->repair->certifiedBy?->name;
                    })
                    ->visible(fn($livewire) => $livewire->activeTab === 'Сертифицированный' || $livewire->activeTab === 'Закрыто')
                    ->toggleable()
                    ->dateTimeTooltip(),


                //diagnostics_payment
//                TextColumn::make('payments_sum_amount')
//                    ->sum('payments', 'amount')
//                    ->label('Оплата, сум')
//                    ->alignCenter()
//                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' '),

                TextColumn::make('repair.payment')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Плата за услугу')
                    ->sortable()
                    ->alignRight()
                    ->visible(fn($livewire) => $livewire->activeTab === 'Сертифицированный' || $livewire->activeTab === 'Отремонтировано' || $livewire->activeTab === 'Закрыто')
                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' '),

                //diagnostics_payment
                TextColumn::make('payments_sum_amount')
                    ->sum(['payments' => function ($query) {
                        $query->where('for_diagnostics', true);
                    }], 'amount')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Диагностика')
                    ->alignCenter()
                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' '),

                TextColumn::make('repair.debt')
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->label('Долг')
                    ->alignRight()
                    ->visible(fn($livewire) => $livewire->activeTab === 'Сертифицированный' || $livewire->activeTab === 'Отремонтировано')
                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' '),

                TextColumn::make('repair.counter_from')
                    ->label('Показания счётчика')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('repair.comment')
                    ->label('Комментарий')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable()
                    ->toggleable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('repair.seal_number')
                    ->label('№ пломбы')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->visible(fn($livewire) => $livewire->activeTab === 'Сертифицированный' || $livewire->activeTab === 'Закрыто')
                    ->searchable(),

//                TextColumn::make('company.name')
//                    ->label('Компания')
//                    ->searchable()
//                    ->sortable(),
            ])
            ->filters([
                Filter::make('dates')
                    ->columns(2)
                    ->schema([
                        DatePicker::make('date_from')->label('От'),
                        DatePicker::make('date_to')->label('До')
                    ])
                    ->query(function ($query, $data) {
                        if ($data['date_from']) {
                            $query->where('date', '>=', $data['date_from']);
                        }
                        if ($data['date_to']) {
                            $query->where('date', '<=', $data['date_to']);
                        }
                    }),
                TrashedFilter::make()
            ], FiltersLayout::AboveContent)
            ->recordActions([

                //print
                ActionGroup::make([
                    Action::make('print')
                        ->label('Шартнома')
                        ->icon('heroicon-o-printer')
                        ->url(fn(Model $record) => route('repair.contract.print', $record->id))
                        ->openUrlInNewTab()
                        ->color('success'),

                    Action::make('print')
                        ->label('Договор')
                        ->icon('heroicon-o-printer')
                        ->url(fn(Model $record) => route('repair.contract.print', [$record->id, 'ru']))
                        ->openUrlInNewTab()
                        ->color('success'),

                    Action::make('receipt')
                        ->label('Квитанция')
                        ->icon('heroicon-o-printer')
                        ->url(fn(Model $record) => route('repair.contract.receipt', $record->id))
                        ->openUrlInNewTab()
                        ->color('info'),

                ])->icon('heroicon-o-printer')
                    ->link()
                    ->color('success')
                    ->tooltip('Печать')
                    ->label(''),

                Action::make('payment')
                    ->label('')
                    ->tooltip('Оплата')
                    ->color('info')
                    ->icon('heroicon-o-banknotes')
                    ->action(function ($record, $data) {
                        $existing_payment_ids = collect($data['payment'])->pluck('id')->filter()->toArray();
                        RepairPayment::whereNotIn('id', $existing_payment_ids)
                            ->where('for_diagnostics', false)
                            ->where('repair_id', $record->repair->id)
                            ->delete();

                        foreach ($data['payment'] as $payment) {
                            if (isset($payment['id'])) {
                                $repair_payment = RepairPayment::find($payment['id']);
                                $repair_payment->update([
                                    'repair_id' => $record->repair->id,
                                    'date' => $payment['date'],
                                    'for_diagnostics' => false,
                                    'currency_id' => $payment['currency_id'],
                                    'cashbox_id' => $payment['cashbox_id'],
                                    'amount' => $payment['amount'],
                                ]);
                            } else {
                                RepairPayment::create([
                                    'repair_id' => $record->repair->id,
                                    'date' => $payment['date'],
                                    'for_diagnostics' => false,
                                    'currency_id' => $payment['currency_id'],
                                    'cashbox_id' => $payment['cashbox_id'],
                                    'amount' => $payment['amount'],
                                ]);
                            }
                        }
                    })
                    ->schema([
                        Placeholder::make('contract_sum')
                            ->label('')
                            ->extraAttributes([
                                'class' => 'text-right font-bold',
                            ])
                            ->content(function (Contract $record) {
                                $repair = $record->repair;

                                if (!$repair) {
                                    return 'Repair not found';
                                }

                                $repair_total = $repair->totalContractSum();

                                return 'Сумма договора: ' . number_format($repair_total, 0, thousands_separator: ' ');
                            }),


                        Placeholder::make('diagnostics_payment')
                            ->label('')
                            ->extraAttributes([
                                'class' => 'text-right font-bold',
                            ])
                            ->content(fn(Contract $record) => "Оплата за диагностику: " . number_format($record->repair->diagnosticsPayment(), 0, thousands_separator: ' ')),

                        Fieldset::make('Оплата')
                            ->columns(4)
                            ->schema([
                                Repeater::make('payment')
                                    ->default(function ($record) {
                                        return RepairPayment::with('currency')
                                            ->where('repair_id', $record->repair->id)
                                            ->where('for_diagnostics', false)
                                            ->orderBy('created_at')->get()
                                            ->map(function ($payment) {
                                                return [
                                                    'amount' => $payment->amount,
                                                    'currency_id' => $payment->currency_id,
                                                    'cashbox_id' => $payment->cashbox_id,
                                                    'date' => $payment->date,
                                                    'id' => $payment->id,
                                                ];
                                            })->toArray();
                                    })
                                    ->addActionLabel('Добавить оплату')
                                    ->label('')
                                    ->columnSpan(4)
                                    ->columns(4)
                                    ->schema([
                                        TextInput::make('amount')
                                            ->label('Сумма')
                                            ->numeric()
                                            ->reactive()
                                            ->required(),
                                        Select::make('currency_id')
                                            ->label('Валюта')
                                            ->default(1)
                                            ->options(Currency::query()->pluck('name', 'id'))
                                            ->reactive()
                                            ->required(),
                                        Select::make('cashbox_id')
                                            ->label('Касса')
                                            ->default(1)
                                            ->reactive()
                                            ->options(fn() => Cashbox::query()->pluck('name', 'id'))
                                            ->required(),
                                        DatePicker::make('date')
                                            ->default(date('Y-m-d'))
                                            ->native(false)
                                            ->reactive()
                                            ->label('Дата')
                                            ->required(),

                                        Placeholder::make('total_sum')
                                            ->label('')
                                            ->content(function ($get, $record) {
                                                $totalSum = 0;
                                                $amount = $get('amount') ?? 0;
                                                if ($amount > 0 && $get('date') != '') {
                                                    $currencyId = $get('currency_id') ?? 1;

                                                    if ($currencyId == Currency::UZS_ID) {
                                                        $totalSum = $amount;
                                                    } elseif ($currencyId == Currency::USD_ID) {
                                                        $currencyRate = (int)CurrencyRate::getRate(substr($get('date'), 0, 10));
                                                        $totalSum = $amount * $currencyRate;
                                                    }
                                                }

                                                return "Сум: " . number_format($totalSum, 0, '.', ' ');
                                            })
                                            ->columnSpan(4)
                                            ->extraAttributes([
                                                'class' => 'text-right font-bold',
                                            ]),
                                    ])
                                    ->reactive(),
                            ])
                            ->extraAttributes([
                                'class' => 'bg-white dark:bg-gray-900',
                            ]),
                        Placeholder::make('total_sum')
                            ->label('')
                            ->content(function ($get, Contract $record) {
                                $repair = $record->repair;

                                if (!$repair) {
                                    return 'Repair not found';
                                }

                                $payments = $get('payment') ?? [];
                                $totalPayment = 0;

                                foreach ($payments as $payment) {
                                    $amount = $payment['amount'] ?? 0;
                                    if ($amount > 0) {
                                        $currencyId = $payment['currency_id'] ?? 1;

                                        if ($currencyId == Currency::UZS_ID) {
                                            $totalPayment += $amount;
                                        } elseif ($currencyId == Currency::USD_ID) {
                                            $currencyRate = (int)CurrencyRate::getRate(substr($payment['date'], 0, 10));
//                                            dd($currencyRate, $amount);
                                            $totalPayment += ($amount * $currencyRate);
                                        }
                                    }
                                }

                                $diagnosticsPayment = $record->repair->diagnosticsPayment();
                                $contractSum = $repair->totalContractSum();

                                $debt = $contractSum - $diagnosticsPayment - $totalPayment;

                                return "Долг: " . number_format($debt, 0, '.', ' ');
                            })
                            ->extraAttributes([
                                'class' => 'text-right font-bold',
                            ]),
                    ]),

                Action::make('certificate')
                    ->color('success')
                    ->tooltip('Сертификат')
                    ->icon('tni-certificate-o')
                    ->visible(fn($livewire, Contract $record) => ($livewire->activeTab === 'Сертифицированный' || $livewire->activeTab === 'Закрыто') && !!$record->repair->certificate_url)
                    ->url(fn(Contract $record) => $record->repair->certificate_url, true)
                    ->label(''),

                Action::make('sumbit')
                    ->color('info')
                    ->tooltip('Выдача')
                    ->icon('fas-person-arrow-up-from-line')
//                    ->label('Дата выдачи')
                    ->label('')
                    ->action(function ($record, $data) {
                        $record->repair->update([
                            'issued_at' => $data['date'],
                            'issued_by' => auth()->user()->id,
                            'status' => $data['status'],
                        ]);

                        Notification::make()
                            ->title('успешно завершен')
                            ->success()
                            ->send();
                    })
                    ->schema([
                        DatePicker::make('date')
                            ->default(fn(Contract $record) => $record->repair->issued_at ? substr($record->repair->issued_at, 0, 10) : null)
                            ->label('Дата выдачи')
                            ->native(false)
//                            ->default(date('Y-m-d'))
                            ->required(),

                        Select::make('status')
                            ->default(fn($record) => $record->repair->status)
                            ->options([
                                RepairStatusesEnum::FIXED->value => 'Исправлено',
                                RepairStatusesEnum::CHECKED->value => 'Проверено',
                                RepairStatusesEnum::UNFIXABLE->value => 'Не исправимо',
                            ])
                            ->label('Статус')
                            ->native(false)
                            ->required(),
                    ]),

                ActionGroup::make([
                    EditAction::make()->color('warning'),
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ])
//                    ->icon('heroicon-m-ellipsis-horizontal')
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort(function (Builder $query): Builder {
                return $query
                    ->orderByDesc('date')
                    ->orderByDesc('id');
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContracts::route('/'),
            'create' => CreateContract::route('/create'),
//            'create2' => Pages\CreateContract2::route('/create2'),
            'edit' => EditContract::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScope(SoftDeletingScope::class);
    }

//    public static function getGlobalSearchEloquentQuery(): Builder
//    {
//        return parent::getGlobalSearchEloquentQuery()->with(['contragent', 'company']);
//    }
//
//    public static function getGloballySearchableAttributes(): array
//    {
//        return ['contragent.name', 'company.name'];
//    }
//
//    public static function getGlobalSearchResultDetails(Model $record): array
//    {
//        $details = [];
//
//        if ($record->contragent) {
//            $details['Contragent'] = $record->contragent->name;
//        }
//
//        if ($record->company) {
//            $details['Company'] = $record->company->name;
//        }
//
//        return $details;
//    }
}
