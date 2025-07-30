<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Schemas\Schema;
use Modules\Repair\Filament\Resources\BeholdenResource\Pages\ListBeholdens;
use App\Models\CurrencyInnerRate;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Fieldset;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ForceDeleteAction;
use Filament\Tables\Actions\ForceDeleteBulkAction;
use Filament\Tables\Actions\RestoreAction;
use Filament\Tables\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Database\Eloquent\Model;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Repair\Enums\RepairStatusesEnum;
use Modules\Repair\Filament\Resources\BeholdenResource\Pages;

//use Modules\Repair\Filament\Resources\BeholdenResource\RelationManagers;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Repair\Models\Cashbox;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\RepairPayment;

class BeholdenResource extends Resource
{
    protected static ?string $model = Repair::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $slug = 'beholden';

    protected static ?int $navigationSort = 6;

    protected static ?string $label = 'Дебитор';
    protected static ?string $pluralLabel = 'Дебитор';

    protected static string | \UnitEnum | null $navigationGroup = 'Ремонт';
    protected static ?string $navigationLabel = 'Дебиторы';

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
                    ->label('Номер')
                    ->searchable(),

                TextColumn::make('debt')
                    ->label('Долг')
                    ->searchable(),

                TextColumn::make('contract.date')
                    ->label('Дата')
                    ->date(),

                TextColumn::make('contract.contragent.name')
                    ->label('Абонент')
                    ->description(function ($record) {
                        return $record->contract->contragent->phone;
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
                    ->searchable()
                    ->visible(fn($livewire) => $livewire->activeTab === 'Отремонтировано' || $livewire->activeTab === 'Сертифицированный' || $livewire->activeTab === 'Закрыто')
                    ->label('Неисправности и деффекты')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->wrap(),

                TextColumn::make('result')
                    ->searchable()
                    ->visible(fn($livewire) => $livewire->activeTab === 'Отремонтировано' || $livewire->activeTab === 'Сертифицированный' || $livewire->activeTab === 'Закрыто')
                    ->label('Результат')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->wrap(),

                TextColumn::make('status')
                    ->label('Статус')
                    ->formatStateUsing(function ($state) {
                        return RepairStatusesEnum::tryFrom($state)->label();
                    })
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

                TextColumn::make('comment')
                    ->label('Комментарий')
                    ->searchable()
                    ->toggleable()
                    ->wrap(),

                TextColumn::make('seal_number')
                    ->label('№ пломбы')
                    ->visible(fn($livewire) => $livewire->activeTab === 'Сертифицированный' || $livewire->activeTab === 'Закрыто')
                    ->searchable(),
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
            ->recordActions([])
            ->toolbarActions([])
            ->defaultSort(function (Builder $query): Builder {
                return $query
                    ->orderByDesc('created_at')
                    ->orderByDesc('id');
            });
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        // todo: deleted at
        return parent::getEloquentQuery()
            ->whereNotNull('issued_at')
            ->whereRaw('
                (SELECT repairs.payment - COALESCE(SUM(repair_payments.amount), 0)
                FROM repair_payments
                WHERE repair_payments.repair_id = repairs.id and repair_payments.deleted_at is null) > 0
            ');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBeholdens::route('/'),
        ];
    }
}
