<?php

namespace Modules\Trade\Filament\Resources\OrderResource;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\OrderResource\Pages\BarcodeOrderPage;
use Modules\Trade\Filament\Resources\OrderResource\Pages\CreateOrder;
use Modules\Trade\Filament\Resources\OrderResource\Pages\EditOrder;
use Modules\Trade\Filament\Resources\OrderResource\Pages\ListOrders;
use Modules\Trade\Filament\Resources\OrderResource\Pages\ViewOrder;
use Modules\Trade\Filament\Resources\OrderResource\Schemas\OrderForm;
use Modules\Trade\Filament\Resources\OrderResource\Schemas\OrderInfolist;
use Modules\Trade\Filament\Resources\OrderResource\Tables\OrderTable;
use Modules\Trade\Models\Order;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationLabel = 'Продажи';

    protected static ?string $modelLabel = 'Продажа';

    protected static ?string $label = 'Продажа';

    protected static ?string $pluralLabel = 'Продажи';

    protected static ?string $breadcrumb = 'Продажи';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';

    protected static string|\UnitEnum|null $navigationGroup = 'Торговля';

    protected static ?string $slug = 'orders';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        return (string) Order::where('status', OrderStatusesEnum::COMPLETED)->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'primary';
    }

    public static function form(Schema $schema): Schema
    {
        return OrderForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrderTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ItemsRelationManager::class,
            RelationManagers\PaymentsRelationManager::class,
        ];
    }

    public static function infolist(Schema $schema): Schema
    {
        return OrderInfolist::configure($schema);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'barcode-create' => BarcodeOrderPage::route('/barcode-create'),
            'create' => CreateOrder::route('/create'),
            'barcode-edit' => BarcodeOrderPage::route('/{record}/barcodes'),
            'edit' => EditOrder::route('/{record}/edit'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
