<?php

namespace Modules\Trade\Filament\Resources\CustomerResource;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Modules\Trade\Filament\Resources\CustomerResource\Pages\ListCustomers;
use Modules\Trade\Filament\Resources\CustomerResource\Pages\ViewCustomer;
use Modules\Trade\Filament\Resources\CustomerResource\Schemas\CustomerForm;
use Modules\Trade\Filament\Resources\CustomerResource\Tables\CustomersTable;
use Modules\Trade\Models\Customer;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static ?string $label = 'Клиент';
    protected static ?string $pluralLabel = 'Клиенты';

    protected static ?string $slug = 'customers';

    protected static string | \UnitEnum | null $navigationGroup = 'Торговля';

    protected static ?int $navigationSort = 1;
    protected static ?string $navigationLabel = 'Клиенты';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-users';

    public static function form(Schema $schema): Schema
    {
        return CustomerForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CustomersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'view' => ViewCustomer::route('/{record}'),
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
