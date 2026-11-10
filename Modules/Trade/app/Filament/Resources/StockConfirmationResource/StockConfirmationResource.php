<?php

namespace Modules\Trade\Filament\Resources\StockConfirmationResource;

use App\Enums\RolesEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Modules\Trade\Filament\Resources\StockConfirmationResource\Pages\ListStockConfirmations;
use Modules\Trade\Filament\Resources\StockConfirmationResource\Pages\ViewStockConfirmation;
use Modules\Trade\Filament\Resources\StockConfirmationResource\Schemas\StockConfirmationInfolist;
use Modules\Trade\Filament\Resources\StockConfirmationResource\Tables\StockConfirmationTable;
use Modules\Trade\Models\StockConfirmation;

class StockConfirmationResource extends Resource
{
    protected static ?string $model = StockConfirmation::class;

    protected static ?string $label = 'Инвентаризация';

    protected static ?string $pluralLabel = 'Инвентаризации';

    protected static ?string $slug = 'stock-confirmations';

    protected static string|\UnitEnum|null $navigationGroup = 'Торговля';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Инвентаризация';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    public static function getAuthorizationResponse(string $action, ?Model $record = null): Response
    {
        return in_array($action, ['viewAny', 'view'], true)
            && Filament::auth()->user()?->hasRole(RolesEnum::DIRECTOR->value)
                ? Response::allow()
                : Response::deny();
    }

    public static function infolist(Schema $schema): Schema
    {
        return StockConfirmationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StockConfirmationTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockConfirmations::route('/'),
            'view' => ViewStockConfirmation::route('/{record}'),
        ];
    }
}
