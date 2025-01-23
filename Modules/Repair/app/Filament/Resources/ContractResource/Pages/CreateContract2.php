<?php

namespace Modules\Repair\Filament\Resources\ContractResource\Pages;

use Cheesegrits\FilamentPhoneNumbers\Forms\Components\PhoneNumber;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Fieldset;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Split;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\Alignment;
use Illuminate\Database\Eloquent\Model;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Repair\Filament\Resources\ContractResource;
use Modules\Repair\Models\AccountNumber;
use Modules\Repair\Models\Cashbox;
use Modules\Repair\Models\Company;
use Modules\Repair\Models\Contract;
use Modules\Repair\Models\Contragent;
use Modules\Repair\Models\DefectOption;
use Modules\Repair\Models\Device;
use Modules\Repair\Models\DeviceModel;
use Modules\Repair\Models\DeviceType;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\RepairPayment;

/**
 * @deprecated
 */
class CreateContract2 extends CreateRecord
{
    protected static string $resource = ContractResource::class;
    protected static bool $canCreateAnother = false;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([

                Split::make([

                    Fieldset::make('Договор')
                        ->schema([

                            TextInput::make('number')
                                ->label('Номер договора')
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
                                        return "МФО: {$account_number->mfo}";
                                    } else {
                                        return '';
                                    }
                                })
                                ->default(1),
                        ])
                        ->extraAttributes([
                            'class' => 'bg-white dark:bg-gray-900',
                        ])->columns(2)->columnSpan(2),

                    Fieldset::make('Абонент')
                        ->schema([
                            TextInput::make('contragent.name')
                                ->label('Имя')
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
                                        return \App\Models\Region::where('province_id', $provinceId)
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

                ])->columns(2)->columnSpan(4),

                Split::make([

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

                            TextInput::make('repair.defect')
                                ->label('Неисправности и деффекты')
                                ->datalist(DefectOption::orderBy('name')->pluck('name', 'name')->toArray())
                                ->columnSpan(2)
                                ->required(),

                            Textarea::make('repair.comment')
                                ->label('Примечание')
                                ->columnSpan(2),
                        ])
                        ->extraAttributes([
                            'class' => 'bg-white dark:bg-gray-900',
                        ]),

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


                ])->columns(2)->columnSpan(4),

            ])->columns(4);
    }

    protected function getRedirectUrl(): string
    {
        return $this->previousUrl ?? static::$resource::getUrl('index');
    }

    protected function handleRecordCreation(array $data): Model
    {
        //contragent
        $contragentData = [
            'address' => $data['contragent']['address'],
            'name' => $data['contragent']['name'],
            'phone' => $data['contragent']['phone'],
        ];

        $contragent = Contragent::create($contragentData);

        $data['contragent_id'] = $contragent->id;

        //contract
        /** @var Contract $contact */
        $contact = static::getModel()::create($data);
        $contractDate = $contact->date;

        //device
        $deviceData = [
            'factory_number' => $data['device']['factory_number'],
            'model_id' => $data['device']['model_id'],
        ];

        $device = Device::create($deviceData);

        //repair
        $repairData = [
            'receipt_date' => $contractDate,
            'region_id' => $data['repair']['region_id'],
            'province_id' => $data['repair']['province_id'],
            'comment' => $data['repair']['comment'],
            'defect' => $data['repair']['defect'],
            'device_id' => $device->id,
            'contract_id' => $contact->id,
        ];

        $repair = Repair::create($repairData);

        //payment
        if (!empty($data['payments'])) {
            foreach ($data['payments'] as $paymentItem) {
                RepairPayment::create([
                    'repair_id' => $repair->id,
                    'date' => $paymentItem['date'],
                    'for_diagnostics' => true,
                    'currency_id' => $paymentItem['currency_id'],
                    'cashbox_id' => $paymentItem['cashbox_id'],
                    'amount' => $paymentItem['amount'],
                    'amount_uzs' => $paymentItem['amount'] * CurrencyRate::getRate($paymentItem['date'], $paymentItem['currency_id']),
                ]);
            }
        }

        return $contact;
    }
}
