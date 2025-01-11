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
    protected static ?string $navigationLabel = 'Отремонтированные';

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
                    ->label('Неисправности и деффекты'),

                TextColumn::make('result')
                    ->wrap()
                    ->searchable()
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
                    ->wrap(),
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

                        TextInput::make('result')
                            ->default(fn($record) => $record->result)
                            ->datalist(ResultOption::all()->pluck('name', 'name')->toArray())
                            ->label('Результат')
                            ->required(),

                        Select::make('status')
                            ->default(fn($record) => $record->status)
                            ->label('Статус')
                            ->options(RepairStatusesEnum::getAllAsOptions())
                            ->required(),

                        DatePicker::make('verification_date')
                            ->default(fn($record) => $record->verification_date)
                            ->native(false)
                            ->default(Carbon::today())
                            ->label('Дата проверки')
                            ->required(),
                    ])
//                    ->beforeFormFilled(function ($record, $data) {
//                        dd($record->toArray());
//                    })
                    ->action(function (array $data, $record) {
                        $record->update([
                            'counter_from' => data_get($data, 'counter_from'),
                            'result' => data_get($data, 'result'),
                            'status' => data_get($data, 'status'),
                            'verification_date' => data_get($data, 'verification_date'),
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
                $query->orderBy('verification_date')
                    ->orderBy('id');
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDoneRemont::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('result', '!=', '')
            ->where('result', '!=', null)
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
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
