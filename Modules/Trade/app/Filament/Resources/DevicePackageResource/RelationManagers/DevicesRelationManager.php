<?php

namespace Modules\Trade\Filament\Resources\DevicePackageResource\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Services\DeviceManagementService;

class DevicesRelationManager extends RelationManager
{
    protected static string $relationship = 'devices';

    protected static ?string $recordTitleAttribute = 'barcode';

    protected static ?string $title = 'Устройства';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\TextInput::make('barcode')
                    ->label('Штрих-код устройства')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->disabled(fn (?Device $record): bool => $record !== null)
                    ->maxLength(255)
                    ->reactive()
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('factory_number', $state))
                    ->extraInputAttributes(['x-on:keydown.enter.prevent' => '']),

                Forms\Components\Select::make('status')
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
                    ->default(DeviceStatusEnum::InStock->value)
                    ->required(),

                Forms\Components\TextInput::make('factory_number')
                    ->label('Заводской номер')
                    ->disabled()
                    ->maxLength(255),

                Forms\Components\Select::make('model_id')
                    ->label('Товар')
                    ->relationship('model', 'name')
                    ->default(fn (RelationManager $livewire) => $livewire->getOwnerRecord()->model_id)
                    ->disabled(fn (?Device $record): bool => $record !== null && $record->status !== DeviceStatusEnum::Pending)
                    ->required()
                    ->searchable()
                    ->preload(),

                Forms\Components\Textarea::make('note')
                    ->label('Заметка')
                    ->rows(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('barcode')
                    ->label('Штрих-код')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('factory_number')
                    ->label('Заводской номер')
                    ->searchable(),

                TextColumn::make('status')
                    ->label('Статус')
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->badge()
                    ->color(fn ($state) => $state->color()),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Добавить устройство')
                    ->using(fn (array $data): Device => app(DeviceManagementService::class)->create($data, $this->getOwnerRecord()))
                    ->mutateFormDataUsing(function (array $data): array {
                        if (empty($data['model_id'])) {
                            $data['model_id'] = $this->getOwnerRecord()->model_id;
                        }

                        return $data;
                    }),
            ])
            ->actions([
                EditAction::make()
                    ->using(fn (Device $record, array $data): Device => app(DeviceManagementService::class)->update($record, $data)),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
