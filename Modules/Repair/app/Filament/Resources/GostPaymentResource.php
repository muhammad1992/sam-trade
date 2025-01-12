<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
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

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $label = 'Гост. оплата';
    protected static ?string $pluralLabel = 'Гост. оплаты';

    protected static ?string $navigationGroup = 'Данные';

    protected static ?int $navigationSort = 13;
    protected static ?string $navigationLabel = 'Гост. оплаты';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageGostPayments::route('/'),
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
