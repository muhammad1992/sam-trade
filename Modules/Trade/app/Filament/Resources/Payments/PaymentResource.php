<?php

namespace Modules\Trade\Filament\Resources\Payments;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Trade\Filament\Resources\Payments\Pages\CreatePayment;
use Modules\Trade\Filament\Resources\Payments\Pages\EditPayment;
use Modules\Trade\Filament\Resources\Payments\Pages\ListPayments;
use Modules\Trade\Filament\Resources\Payments\Pages\ViewPayment;
use Modules\Trade\Filament\Resources\Payments\Schemas\PaymentForm;
use Modules\Trade\Filament\Resources\Payments\Tables\PaymentsTable;
use Modules\Trade\Models\OrderPayment;

class PaymentResource extends Resource
{
    protected static ?string $model = OrderPayment::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Платежи';

    protected static ?string $modelLabel = 'Платеж';

    protected static ?string $pluralModelLabel = 'Платежи';

    protected static string|\UnitEnum|null $navigationGroup = 'Торговля';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'payments';

    public static function form(Schema $schema): Schema
    {
        return PaymentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaymentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayments::route('/'),
            'create' => CreatePayment::route('/create'),
            'view' => ViewPayment::route('/{record}'),
            'edit' => EditPayment::route('/{record}/edit'),
        ];
    }
}
