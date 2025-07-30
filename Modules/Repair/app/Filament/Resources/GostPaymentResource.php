<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Repair\Filament\Resources\GostPaymentResource\Pages\ManageGostPayments;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Repair\Filament\Resources\GostPaymentResource\Pages;
use Modules\Repair\Models\DeviceType;
use Modules\Repair\Models\GostPayment;

class GostPaymentResource extends Resource
{
    protected static ?string $model = GostPayment::class;

    protected static ?string $slug = 'gost-payments';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $label = 'Гост. оплата';
    protected static ?string $pluralLabel = 'Гост. оплаты';

    protected static string | \UnitEnum | null $navigationGroup = 'Данные';

    protected static ?int $navigationSort = 13;
    protected static ?string $navigationLabel = 'Гост. оплаты';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('device_type_id')
                    ->relationship('deviceType', 'name')
                    ->label('Тип устройства')
                    ->required(),

                TextInput::make('amount')
                    ->label('Сумма')
                    ->required()
                    ->integer(),

                Placeholder::make('created_at')
                    ->label('Created Date')
                    ->content(fn(?GostPayment $record): string => $record?->created_at?->diffForHumans() ?? '-'),

                Placeholder::make('updated_at')
                    ->label('Last Modified Date')
                    ->content(fn(?GostPayment $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('deviceType.name')
                    ->label('Тип устройства')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('amount')
                    ->label('Сумма'),
            ])
            ->filters([
                //
            ])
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
            'index' => ManageGostPayments::route('/'),
        ];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['deviceType']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['deviceType.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = [];

        if ($record->deviceType) {
            $details['DeviceType'] = $record->deviceType->name;
        }

        return $details;
    }
}
