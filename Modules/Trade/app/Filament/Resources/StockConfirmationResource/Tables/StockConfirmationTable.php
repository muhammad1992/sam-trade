<?php

namespace Modules\Trade\Filament\Resources\StockConfirmationResource\Tables;

use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Trade\Models\StockConfirmation;

class StockConfirmationTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('№')->sortable(),
                TextColumn::make('confirmed_at')->label('Дата')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('creator.name')->label('Сотрудник'),
                TextColumn::make('package.barcode')->label('Коробка')->placeholder('Без коробки')->copyable(),
                TextColumn::make('devices_count')->label('Счётчиков')->counts('devices')->badge(),
                TextColumn::make('status')
                    ->label('Статус')
                    ->state(fn (StockConfirmation $record): string => $record->cancelled_at === null ? 'Подтверждена' : 'Отменена')
                    ->badge()
                    ->color(fn (StockConfirmation $record): string => $record->cancelled_at === null ? 'success' : 'danger'),
            ])
            ->searchable()
            ->searchPlaceholder('Штрих-код счётчика или коробки')
            ->searchUsing(function (Builder $query, string $search): Builder {
                $pattern = '%'.addcslashes(trim($search), '\\%_').'%';

                return $query->where(fn (Builder $query): Builder => $query
                    ->whereHas('package', fn (Builder $query): Builder => $query->whereLike('barcode', $pattern))
                    ->orWhereHas('devices', fn (Builder $query): Builder => $query->whereLike('snapshot->barcode', $pattern))
                    ->orWhereJsonContains('result->errors', [['barcode' => trim($search)]]));
            })
            ->filters([
                Filter::make('confirmed_at')
                    ->label('Дата')
                    ->schema([
                        DatePicker::make('from')->label('Дата с'),
                        DatePicker::make('until')->label('Дата по'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('confirmed_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('confirmed_at', '<=', $date))),
                SelectFilter::make('created_by')->label('Сотрудник')->relationship('creator', 'name')->searchable(),
                TernaryFilter::make('cancelled_at')
                    ->label('Статус')
                    ->nullable()
                    ->placeholder('Все')
                    ->trueLabel('Отменена')
                    ->falseLabel('Подтверждена'),
            ])
            ->recordActions([ViewAction::make()])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['creator', 'package']))
            ->defaultSort('confirmed_at', 'desc');
    }
}
