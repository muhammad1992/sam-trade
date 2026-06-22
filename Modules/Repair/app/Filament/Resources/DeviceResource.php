<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Repair\Filament\Resources\DeviceResource\Pages\ListDevices;
use Modules\Repair\Models\Device;
use Modules\Repair\Models\DeviceType;
use Modules\Trade\Enums\DeviceStatusEnum;

class DeviceResource extends Resource
{
    protected static ?string $model = Device::class;

    protected static ?string $slug = 'devices';

    protected static ?string $label = 'Счетчик';

    protected static ?string $pluralLabel = 'Счетчики';

    protected static string|\UnitEnum|null $navigationGroup = 'Данные';

    protected static ?int $navigationSort = 9;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('model_id')
                    ->relationship('model', 'name')
                    ->searchable()
                    ->label('Тип счетчика')
                    ->required(),

                TextInput::make('factory_number')
                    ->label('Заводской номер')
                    ->required(),

                //                Placeholder::make('created_at')
                //                    ->label('Дата создания')
                //                    ->hidden(fn($operation) => $operation === 'create')
                //                    ->content(fn(?Device $record): string => $record?->created_at?->diffForHumans() ?? '-'),
                //
                //                Placeholder::make('updated_at')
                //                    ->label('Дата последнего изменения')
                //                    ->hidden(fn($operation) => $operation === 'create')
                //                    ->content(fn(?Device $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('model.type.name')
                    ->label('Тип устройства')
                    ->searchable(),

                TextColumn::make('model.name')
                    ->label('Тип счетчика')
                    ->searchable(),

                TextColumn::make('factory_number')
                    ->label('Заводской номер')
                    ->searchable(),

                SelectColumn::make('status')
                    ->label('Статус')
                    ->options(DeviceStatusEnum::getAllAsOptions())
                    ->selectablePlaceholder(false)
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type_id')
                    ->label('Тип устройства')
                    ->options(fn () => DeviceType::pluck('name', 'id')->toArray())
                    ->query(function ($query, $data) {
                        if ($data['value']) {
                            $query->whereHas('model', function ($query) use ($data) {
                                $query->where('type_id', $data['value']);
                            });
                        }
                    })
                    ->default(null),

            ], FiltersLayout::AboveContent)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDevices::route('/'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return [];
    }
}
