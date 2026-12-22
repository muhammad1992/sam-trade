<?php

namespace Modules\Trade\Filament\Resources\DeviceResource;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Inventory\Filament\Resources\ReceiptResource;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Filament\Resources\DeviceResource\Pages\ListDevices;
use Modules\Trade\Filament\Resources\DeviceResource\Tables\DeviceTable;
use Modules\Trade\Filament\Resources\ModuleReplacementResource\ModuleReplacementResource;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\ModuleReplacementDevice;

class DeviceResource extends Resource
{
    protected static ?string $model = Device::class;

    protected static ?string $label = 'Устройство';

    protected static ?string $pluralLabel = 'Устройства';

    protected static ?string $slug = 'devices';

    protected static string|\UnitEnum|null $navigationGroup = 'Данные';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Устройства';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cpu-chip';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                TextInput::make('barcode')
                    ->label('Штрих-код')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->disabled(fn (?Device $record): bool => $record !== null)
                    ->maxLength(255),

                Select::make('model_id')
                    ->label('Товар')
                    ->relationship('model', 'name')
                    ->live()
                    ->disabled(fn (?Device $record): bool => $record !== null && $record->status !== DeviceStatusEnum::Pending)
                    ->helperText('Товар меняется документом «Замена модуля»')
                    ->required()
                    ->searchable()
                    ->preload(),

                TextInput::make('factory_number')
                    ->label('Заводской номер')
                    ->disabled()
                    ->maxLength(255),

                Select::make('status')
                    ->label('Статус')
                    ->options(DeviceStatusEnum::getAllAsOptions())
                    ->disableOptionWhen(fn (int|string $value, ?Device $record): bool => match ((int) $value) {
                        DeviceStatusEnum::Reserved->value => $record?->status !== DeviceStatusEnum::Reserved,
                        DeviceStatusEnum::Sold->value => $record?->status !== DeviceStatusEnum::Sold
                            && ($record?->status !== DeviceStatusEnum::InStock || $record->active_order_id !== null),
                        DeviceStatusEnum::WrittenOff->value => $record?->status !== DeviceStatusEnum::WrittenOff,
                        default => false,
                    })
                    ->helperText('Ручная отметка «Продано» сохраняется в истории без создания заказа и изменения расчётов с клиентом.')
                    ->required(),

                Select::make('device_package_id')
                    ->label('Коробка')
                    ->relationship(
                        name: 'package',
                        titleAttribute: 'barcode',
                        modifyQueryUsing: fn (Builder $query, Get $get, ?Device $record): Builder => $query
                            ->where('model_id', $get('model_id') ?? $record?->model_id),
                    )
                    ->saveRelationshipsUsing(null)
                    ->searchable()
                    ->preload()
                    ->placeholder('Без коробки')
                    ->helperText('Выберите коробку того же товара. Перемещение сохраняется в истории устройства.')
                    ->columnSpanFull(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Устройство')
                    ->schema([
                        TextEntry::make('barcode')
                            ->label('Штрих-код')
                            ->copyable(),

                        TextEntry::make('model.name')
                            ->label('Товар'),

                        TextEntry::make('factory_number')
                            ->label('Заводской номер')
                            ->placeholder('—'),

                        TextEntry::make('status')
                            ->label('Статус')
                            ->badge()
                            ->formatStateUsing(fn (DeviceStatusEnum $state) => $state->label())
                            ->color(fn (DeviceStatusEnum $state) => $state->color()),

                        TextEntry::make('package.barcode')
                            ->label('Коробка')
                            ->placeholder('—'),
                    ])
                    ->columns(2),

                Section::make('Приход')
                    ->visible(fn (Device $record): bool => $record->latestReceipt() !== null)
                    ->schema([
                        TextEntry::make('received_at')
                            ->label('Дата прихода')
                            ->state(fn (Device $record): ?string => $record->latestReceipt()?->date?->format('d.m.Y')),

                        TextEntry::make('receipt_open')
                            ->label('Приход')
                            ->state('Открыть приход')
                            ->url(fn (Device $record): ?string => ($receipt = $record->latestReceipt()) !== null
                                ? ReceiptResource::getUrl('batch-edit', ['record' => $receipt])
                                : null)
                            ->openUrlInNewTab()
                            ->color('primary'),
                    ])
                    ->columns(2),

                Section::make('Продажа')
                    ->visible(fn (Device $record): bool => $record->saleOrder() !== null)
                    ->schema([
                        TextEntry::make('sale_customer')
                            ->label('Клиент')
                            ->state(fn (Device $record): string => $record->saleOrder()?->customer?->name ?? 'Без клиента'),

                        TextEntry::make('sale_date')
                            ->label('Дата продажи')
                            ->state(fn (Device $record): ?string => $record->saleOrder()?->date?->format('d.m.Y')),

                        TextEntry::make('sale_order')
                            ->label('Заказ')
                            ->state('Открыть заказ')
                            ->url(fn (Device $record): ?string => ($order = $record->saleOrder()) !== null
                                ? OrderResource::getUrl('view', ['record' => $order])
                                : null)
                            ->openUrlInNewTab()
                            ->color('primary'),
                    ])
                    ->columns(3),

                Section::make('Замена модуля')
                    ->visible(fn (Device $record): bool => $record->moduleReplacements()
                        ->whereHas('replacement')
                        ->exists())
                    ->schema([
                        RepeatableEntry::make('active_module_replacements')
                            ->label('')
                            ->state(fn (Device $record) => $record->moduleReplacements()
                                ->with(['replacement', 'fromModel', 'toModel'])
                                ->whereHas('replacement')
                                ->latest('id')
                                ->get())
                            ->columns(3)
                            ->schema([
                                TextEntry::make('replacement.date')
                                    ->label('Дата')
                                    ->date('d.m.Y'),

                                TextEntry::make('model_change')
                                    ->label('Товар')
                                    ->state(fn (ModuleReplacementDevice $record): string => ($record->fromModel?->name ?? '—')
                                        .' → '.($record->toModel?->name ?? '—')),

                                TextEntry::make('replacement_open')
                                    ->label('Документ')
                                    ->state('Открыть замену')
                                    ->url(fn (ModuleReplacementDevice $record): string => ModuleReplacementResource::getUrl(
                                        'view',
                                        ['record' => $record->replacement],
                                    ))
                                    ->openUrlInNewTab()
                                    ->color('primary'),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return DeviceTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDevices::route('/'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::getModel()::count() > 0 ? 'success' : 'gray';
    }
}
