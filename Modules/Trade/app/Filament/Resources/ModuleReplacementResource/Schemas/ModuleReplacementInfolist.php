<?php

namespace Modules\Trade\Filament\Resources\ModuleReplacementResource\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Modules\Trade\Enums\ModuleTypeEnum;
use Modules\Trade\Models\ModuleReplacement;
use Modules\Trade\Models\ModuleReplacementDevice;

class ModuleReplacementInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Замена модуля')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('date')
                            ->label('Дата')
                            ->date('d.m.Y'),

                        TextEntry::make('warehouse.name')
                            ->label('Склад'),

                        TextEntry::make('new_module')
                            ->label('Новый модуль')
                            ->badge()
                            ->formatStateUsing(fn (ModuleTypeEnum $state): string => $state->label()),

                        TextEntry::make('note')
                            ->label('Заметка')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),

                Section::make('Устройства по коробкам')
                    ->schema([
                        RepeatableEntry::make('device_groups')
                            ->label('')
                            ->state(fn (ModuleReplacement $record): array => $record->devices()
                                ->with(['device', 'fromModel', 'toModel', 'package'])
                                ->get()
                                ->sortBy(fn (ModuleReplacementDevice $row): string => $row->package?->barcode ?? '')
                                ->groupBy(fn (ModuleReplacementDevice $row): string => $row->package?->barcode ?? 'Без коробки')
                                ->map(fn (Collection $rows, string $packageBarcode): array => [
                                    'package_barcode' => $packageBarcode,
                                    'devices' => $rows->map(fn (ModuleReplacementDevice $row): array => [
                                        'barcode' => $row->device?->barcode ?? (string) $row->device_id,
                                        'from_model' => $row->fromModel?->name ?? '—',
                                        'to_model' => $row->toModel?->name ?? '—',
                                    ])->values()->all(),
                                ])
                                ->values()
                                ->all())
                            ->schema([
                                TextEntry::make('package_barcode')
                                    ->label('Коробка')
                                    ->badge(),

                                RepeatableEntry::make('devices')
                                    ->label('')
                                    ->columns(3)
                                    ->schema([
                                        TextEntry::make('barcode')
                                            ->label('Штрих-код')
                                            ->copyable(),

                                        TextEntry::make('from_model')
                                            ->label('Было'),

                                        TextEntry::make('to_model')
                                            ->label('Стало'),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
