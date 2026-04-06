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
use Modules\Inventory\Enums\DeviceStatusEnum;

class DevicesRelationManager extends RelationManager
{
    protected static string $relationship = 'devices';

    protected static ?string $recordTitleAttribute = 'barcode';

    protected static ?string $title = 'Устройства';

    protected static bool $shouldSkipAuthorization = true;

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
                    ->maxLength(255)
                    ->reactive()
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('factory_number', $state))
                    ->extraInputAttributes(['x-on:keydown.enter.prevent' => '']),

                Forms\Components\Select::make('status')
                    ->label('Статус')
                    ->options(DeviceStatusEnum::getAllAsOptions())
                    ->default(DeviceStatusEnum::InStock->value)
                    ->required(),

                Forms\Components\TextInput::make('factory_number')
                    ->label('Заводской номер')
                    ->maxLength(255),

                Forms\Components\Select::make('model_id')
                    ->label('Товар')
                    ->relationship('model', 'name')
                    ->default(fn (RelationManager $livewire) => $livewire->getOwnerRecord()->model_id)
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
                    ->mutateFormDataUsing(function (array $data): array {
                        if (empty($data['model_id'])) {
                            $data['model_id'] = $this->getOwnerRecord()->model_id;
                        }

                        return $data;
                    }),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
