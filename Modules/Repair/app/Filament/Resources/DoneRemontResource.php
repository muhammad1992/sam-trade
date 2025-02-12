<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\ForceDeleteBulkAction;
use Filament\Tables\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Modules\Repair\Enums\RepairStatusesEnum;
use Modules\Repair\Models\DefectOption;
use Modules\Repair\Models\Repair;
use Modules\Repair\Filament\Resources\DoneRemontResource\Pages;
use Modules\Repair\Models\ResultOption;

class DoneRemontResource extends Resource
{
    protected static ?string $model = Repair::class;

    protected static ?string $slug = 'done-remont';

    protected static ?int $navigationSort = 3;

    protected static ?string $label = 'Готовые устройства';
    protected static ?string $pluralLabel = 'Готовые устройства';

    protected static ?string $navigationGroup = 'Ремонт';
    protected static ?string $navigationLabel = 'Готовые устройства';

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('contract.number')
                    ->label('Договор')
                    ->searchable(),

                TextColumn::make('receipt_date')
                    ->label('Дата приема')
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
                    ->searchable(),

                TextColumn::make('defect')
                    ->wrap()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Неисправности и деффекты'),

                TextColumn::make('results')
                    ->default(function ($record) {
                        $selectedServices = $record->repair->usedServices()->with('service')->get()->pluck('service.name')->toArray();

                        $selectedParts = $record->repair->usedParts()->with('part')->get()->pluck('part.name')->toArray();

                        return array_merge($selectedServices, $selectedParts);
                    })
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Результат'),

                TextColumn::make('status')
                    ->formatStateUsing(function ($state) {
                        return RepairStatusesEnum::tryFrom($state)->label();
                    })
                    ->searchable()
                    ->label('Статус'),

                TextColumn::make('comment')
                    ->label('Комментарий')
                    ->searchable()
                    ->toggleable()
                    ->wrap(),

                //diagnostics_payment
                TextColumn::make('payments_sum_amount')
                    ->sum(['payments' => function ($query) {
                        $query->where('for_diagnostics', true);
                    }], 'amount')
                    ->label('Диагностика')
                    ->alignCenter()
                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' '),

                //repaired_at
                TextColumn::make('repaired_at')
                    ->label('Отремонтировано')
                    ->since()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->dateTooltip(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->actions([
                Action::make('sumbit')
                    ->icon('heroicon-o-pencil')
                    ->color('info')
                    ->label('')
                    ->form([
                        TextInput::make('counter_from')
                            ->default(fn($record) => $record->counter_from)
                            ->label('Показание счётчика')
                            ->required(),

                        Select::make('result')
                            ->default(fn($record) => $record->result)
                            ->multiple()
                            ->options(ResultOption::orderBy('name')->pluck('name', 'name')->toArray())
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
                    ->action(function (array $data, $record) {
                        $repaired_date = data_get($data, 'repaired_date');

                        if ($repaired_date == Carbon::today()->format('Y-m-d')) {
                            $repaired_at = Carbon::now();
                        } else {
                            $repaired_at = $repaired_date;
                        }

                        $record->update([
                            'counter_from' => data_get($data, 'counter_from'),
                            'result' => data_get($data, 'result'),
                            'status' => data_get($data, 'status'),
                            'repaired_at' => $repaired_at,
                            'repaired_by' => auth()->id(),
                        ]);
                        Notification::make()
                            ->title('Data saved successfully!')
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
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
            'index' => Pages\ManageDoneRemont::route('/'),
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
            ->withoutGlobalScope(SoftDeletingScope::class);
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['contragent', 'company']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['contragent.name', 'company.name'];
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
