<?php

namespace Modules\Trade\Filament\Resources\StockConfirmationResource\Schemas;

use App\Models\User;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Models\StockConfirmationDevice;

class StockConfirmationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Инвентаризация')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('id')->label('№'),
                TextEntry::make('confirmed_at')->label('Дата')->dateTime('d.m.Y H:i'),
                TextEntry::make('creator.name')->label('Сотрудник'),
                TextEntry::make('package.barcode')->label('Коробка')->placeholder('Без коробки'),
                TextEntry::make('status')->label('Статус')->badge()
                    ->state(fn (StockConfirmation $record): string => $record->cancelled_at === null ? 'Подтверждена' : 'Отменена')
                    ->color(fn (StockConfirmation $record): string => $record->cancelled_at === null ? 'success' : 'danger'),
                TextEntry::make('note')->label('Заметка')->placeholder('—')->columnSpanFull(),
            ]),
            Section::make('Отмена')->columns(3)->columnSpanFull()
                ->visible(fn (StockConfirmation $record): bool => $record->cancelled_at !== null)
                ->schema([
                    TextEntry::make('cancelled_at')->label('Дата отмены')->dateTime('d.m.Y H:i'),
                    TextEntry::make('cancelled_by_name')->label('Отменил')
                        ->state(fn (StockConfirmation $record): ?string => User::query()->find($record->cancelled_by)?->name)
                        ->placeholder('—'),
                    TextEntry::make('cancellation_reason')->label('Причина')->placeholder('—'),
                ]),
            Section::make('Счётчики на момент инвентаризации')->columnSpanFull()->schema([
                RepeatableEntry::make('device_snapshots')->label('')->columns(5)
                    ->state(fn (StockConfirmation $record): array => self::deviceSnapshots($record))
                    ->placeholder('Нет принятых счётчиков')
                    ->schema([
                        TextEntry::make('barcode')->label('Штрих-код')->copyable(),
                        TextEntry::make('factory_number')->label('Заводской номер'),
                        TextEntry::make('model')->label('Модель'),
                        TextEntry::make('package')->label('Коробка'),
                        TextEntry::make('status')->label('Статус')->badge(),
                    ]),
            ]),
            Section::make('Не приняты')->columnSpanFull()
                ->visible(fn (StockConfirmation $record): bool => ! empty($record->result['errors']))
                ->schema([
                    RepeatableEntry::make('result.errors')->label('')->columns(2)->schema([
                        TextEntry::make('barcode')->label('Штрих-код')->copyable(),
                        TextEntry::make('reason')->label('Причина')->formatStateUsing(fn (string $state): string => match ($state) {
                            'unknown_model' => 'Неизвестная модель',
                            'identity_conflict' => 'Заводской номер не совпадает со штрих-кодом',
                            'package_model_mismatch' => 'Модель не соответствует коробке',
                            'already_packaged' => 'Счётчик уже в другой коробке',
                            default => $state,
                        }),
                    ]),
                ]),
        ]);
    }

    /** @return list<array{barcode: string, factory_number: string, model: string, package: string, status: string}> */
    private static function deviceSnapshots(StockConfirmation $record): array
    {
        $record->loadMissing('devices');
        $models = Good::query()->whereIn('id', $record->devices->pluck('snapshot.model_id')->filter())->pluck('name', 'id');
        $packages = DevicePackage::query()->whereIn('id', $record->devices->pluck('snapshot.device_package_id')->filter())->pluck('barcode', 'id');

        return $record->devices->map(function (StockConfirmationDevice $row) use ($models, $packages): array {
            $snapshot = $row->snapshot ?? [];

            return [
                'barcode' => $snapshot['barcode'] ?? '—',
                'factory_number' => $snapshot['factory_number'] ?? '—',
                'model' => $models->get($snapshot['model_id'] ?? null) ?? (string) ($snapshot['model_id'] ?? '—'),
                'package' => $packages->get($snapshot['device_package_id'] ?? null) ?? (isset($snapshot['device_package_id']) ? (string) $snapshot['device_package_id'] : 'Без коробки'),
                'status' => isset($snapshot['status']) ? (DeviceStatusEnum::tryFrom((int) $snapshot['status'])?->label() ?? '—') : '—',
            ];
        })->values()->all();
    }
}
