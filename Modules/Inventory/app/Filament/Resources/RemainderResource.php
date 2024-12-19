<?php

namespace Modules\Inventory\Filament\Resources;

use Illuminate\Support\Facades\DB;
use Modules\Inventory\Filament\Resources\RemainderResource\Pages;
use Modules\Inventory\Filament\Resources\RemainderResource\RelationManagers;
use Modules\Inventory\Models\DevicePart;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class RemainderResource extends Resource
{
    protected static ?string $model = DevicePart::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = "Ostatok yangi";
    protected static ?string $title = 'Ostatok yangi';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
//            ->query(function (Builder $query) {
//
//            })
            ->columns([
                Tables\Columns\TextColumn::make('item_name')
                    ->label('Item Nomi'),
                Tables\Columns\TextColumn::make('prixod')
                    ->label('prixod'),
                Tables\Columns\TextColumn::make('sotilgan')
                    ->label('sotilgan'),
                Tables\Columns\TextColumn::make('filialga_yuborilgan')
                    ->label('filialga_yuborilgan'),
                Tables\Columns\TextColumn::make('sklad_qolgani')
                    ->label('Sklad Qolgani'),
                Tables\Columns\TextColumn::make('remont')
                    ->label('remont'),
                Tables\Columns\TextColumn::make('ofis_qolgani')
                    ->label('Ofis Qolgani'),
                Tables\Columns\TextColumn::make('jami_qolgani')
                    ->label('Jami Qolgani'),
            ])
            ->defaultSort('item_name')
            ->filters([
                //
            ])
            ->actions([
                //
            ])
            ->bulkActions([
                //
            ]);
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
            'index' => Pages\ListRemainders::route('/'),
//            'create' => Pages\CreateRemainder::route('/create'),
//            'edit' => Pages\EditRemainder::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {

        $ostatkaQuery = DB::table('device_parts')
            ->select([
               'device_parts.id as id',
               'device_parts.name as item_name',
                DB::raw('(SELECT COALESCE(SUM(receipts.amount), 0)
                          FROM receipts
                          WHERE receipts.item_id = device_parts.id)
                          as prixod'),
                DB::raw('(SELECT COALESCE(SUM(outflow.amount), 0)
                          FROM outflow
                          WHERE outflow.item_id = device_parts.id)
                          as sotilgan'),
                DB::raw('(SELECT COALESCE(SUM(warehouse_transfers.amount), 0)
                          FROM warehouse_transfers
                          WHERE warehouse_transfers.item_id = device_parts.id)
                          as filialga_yuborilgan'),
                DB::raw('(SELECT COALESCE(SUM(receipts.amount), 0)
                          FROM receipts
                          WHERE receipts.item_id = device_parts.id)
                          -
                          (SELECT COALESCE(SUM(warehouse_transfers.amount), 0)
                          FROM warehouse_transfers
                          WHERE warehouse_transfers.item_id = device_parts.id)
                          -
                          (SELECT COALESCE(SUM(outflow.amount), 0)
                          FROM outflow
                          WHERE outflow.item_id = device_parts.id)
                          as sklad_qolgani'),
                DB::raw('(SELECT COALESCE(SUM(warehouse_transfers.amount), 0)
                          FROM warehouse_transfers
                          WHERE warehouse_transfers.item_id = device_parts.id)
                          as remont'),
                DB::raw('(SELECT COALESCE(SUM(warehouse_transfers.amount), 0)
                          FROM warehouse_transfers
                          WHERE warehouse_transfers.item_id = device_parts.id)
                          -
                          (SELECT COALESCE(SUM(outflow.amount), 0)
                          FROM outflow
                          WHERE outflow.item_id = device_parts.id)
                          -
                          (SELECT COALESCE(SUM(repair_used_parts.amount), 0)
                          FROM repair_used_parts
                          JOIN repairs ON repair_used_parts.repair_id = repairs.id
                          WHERE repair_used_parts.part_id = device_parts.id and repairs.verification_date is not null)
                          as ofis_qolgani'),
            ]);
//        $ostatkaQuery = DB::table('device_parts')
//            ->select([
//                'device_parts.id as item_id',
//                'device_parts.name as item_name',
//                DB::raw('(SELECT COALESCE(SUM(receipts.amount), 0)
//                          FROM receipts
//                          WHERE receipts.item_id = device_parts.id)
//                          -
//                          (SELECT COALESCE(SUM(warehouse_transfers.amount), 0)
//                          FROM warehouse_transfers
//                          WHERE warehouse_transfers.item_id = device_parts.id)
//                          -
//                          (SELECT COALESCE(SUM(outflow.amount), 0)
//                          FROM outflow
//                          WHERE outflow.item_id = device_parts.id)
//                          as sklad_qolgani'),
//                DB::raw('(SELECT COALESCE(SUM(warehouse_transfers.amount), 0)
//                          FROM warehouse_transfers
//                          WHERE warehouse_transfers.item_id = device_parts.id)
//                          -
//                          (SELECT COALESCE(SUM(outflow.amount), 0)
//                          FROM outflow
//                          WHERE outflow.item_id = device_parts.id)
//                          -
//                          (SELECT COALESCE(SUM(repair_used_parts.amount), 0)
//                          FROM repair_used_parts
//                          JOIN repairs ON repair_used_parts.repair_id = repairs.id
//                          WHERE repair_used_parts.part_id = device_parts.id and repairs.verification_date is not null)
//                          as ofis_qolgani'),
//                DB::raw('((SELECT COALESCE(SUM(receipts.amount), 0)
//                          FROM receipts
//                          WHERE receipts.item_id = device_parts.id)
//                          -
//                          (SELECT COALESCE(SUM(warehouse_transfers.amount), 0)
//                          FROM warehouse_transfers
//                          WHERE warehouse_transfers.item_id = device_parts.id)
//                          -
//                          (SELECT COALESCE(SUM(outflow.amount), 0)
//                          FROM outflow
//                          WHERE outflow.item_id = device_parts.id))
//                          +
//                          ((SELECT COALESCE(SUM(warehouse_transfers.amount), 0)
//                          FROM warehouse_transfers
//                          WHERE warehouse_transfers.item_id = device_parts.id)
//                          -
//                          (SELECT COALESCE(SUM(outflow.amount), 0)
//                          FROM outflow
//                          WHERE outflow.item_id = device_parts.id)
//                          -
//                          (SELECT COALESCE(SUM(repair_used_parts.amount), 0)
//                          FROM repair_used_parts
//                          JOIN repairs ON repair_used_parts.repair_id = repairs.id
//                          WHERE repair_used_parts.part_id = device_parts.id and repairs.verification_date is not null))
//                          as jami_qolgani')
//            ])
//            ->groupBy('device_parts.id', 'device_parts.name');
        return DevicePart::query()->fromSub($ostatkaQuery, 'ostatka');
    }
}
