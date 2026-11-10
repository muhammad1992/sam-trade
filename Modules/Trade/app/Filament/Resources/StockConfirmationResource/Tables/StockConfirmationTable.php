<?php

namespace Modules\Trade\Filament\Resources\StockConfirmationResource\Tables;

use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Trade\Export\StockConfirmationExport;
use Modules\Trade\Filament\Resources\StockConfirmationResource\StockConfirmationResource;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Models\StockConfirmationDevice;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StockConfirmationTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->paginated([5, 10, 25, 50, 100, 200])
            ->columns([
                TextColumn::make('id')->label('№')->sortable(),
                TextColumn::make('confirmed_at')->label('Дата')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('creator.name')->label('Сотрудник'),
                TextColumn::make('package.barcode')->label('Коробка')->placeholder('Без коробки')->copyable(),
                TextColumn::make('models')
                    ->label('Модель')
                    ->state(fn (StockConfirmation $record): array => $record->devices
                        ->map(fn (StockConfirmationDevice $row): string => $row->snapshotModel?->name ?? (string) ($row->snapshot['model_id'] ?? '—'))
                        ->unique()->values()->all())
                    ->listWithLineBreaks()
                    ->wrap()
                    ->placeholder('—'),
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
                    ->columnSpan(2)
                    ->form([
                        DatePicker::make('from')->label('Дата с'),
                        DatePicker::make('until')->label('Дата по'),
                    ])->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('confirmed_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('confirmed_at', '<=', $date))),
                SelectFilter::make('created_by')->label('Сотрудник')->relationship('creator', 'name')->searchable(),
                SelectFilter::make('model_id')
                    ->label('Модель')
                    ->multiple()
                    ->options(fn (): array => Good::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['values'] ?? [], fn (Builder $query, array $modelIds): Builder => $query
                            ->whereHas('devices', fn (Builder $query): Builder => $query->whereIn('snapshot->model_id', $modelIds)))),
                TernaryFilter::make('cancelled_at')
                    ->label('Статус')
                    ->nullable()
                    ->placeholder('Все')
                    ->trueLabel('Отменена')
                    ->falseLabel('Подтверждена'),
            ], FiltersLayout::AboveContent)
            ->recordActions([ViewAction::make()])
            ->toolbarActions([
                BulkAction::make('exportExcel')
                    ->label('Экспорт выбранных в Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->authorize(fn (): bool => StockConfirmationResource::canViewAny())
                    ->action(function (Collection $records): ?BinaryFileResponse {
                        StockConfirmationResource::authorizeViewAny();

                        if ($records->isEmpty()) {
                            return null;
                        }

                        foreach ($records as $record) {
                            StockConfirmationResource::authorizeView($record);
                        }

                        return Excel::download(new StockConfirmationExport($records), 'inventories.xlsx');
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['creator', 'package', 'devices.snapshotModel']))
            ->defaultSort('confirmed_at', 'desc');
    }
}
