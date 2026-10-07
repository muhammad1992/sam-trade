<?php

namespace Modules\Cash\Filament\Resources\ExpenseResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;
use Modules\Cash\Filament\Resources\ExpenseResource;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxBalance;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ListExpenses extends ListRecords
{
    protected static string $resource = ExpenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()->exports([
                ExcelExport::make('table')->fromTable(),
            ])->color('success'),
            $this->getDifferenceExpenseAction(),
            CreateAction::make(),
        ];
    }

    protected function getDifferenceExpenseAction(): Action
    {
        return Action::make('addDifferenceExpense')
            ->label('Расход по разнице')
            ->icon('heroicon-o-scale')
            ->color('warning')
            ->modalHeading('Расход по разнице кассы')
            ->modalDescription('Зафиксируйте разницу между остатком в системе и фактической наличностью.')
            ->modalWidth('xl')
            ->modalSubmitActionLabel('Создать расход на разницу')
            ->schema([
                Section::make('Касса и валюта')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('cashbox_id')
                                ->label('Касса')
                                ->options(fn (): array => Cashbox::query()->active()->orderBy('id')->pluck('name', 'id')->all())
                                ->default(fn (): ?int => Cashbox::query()->active()->min('id'))
                                ->required()
                                ->live(),

                            Select::make('currency_id')
                                ->label('Валюта')
                                ->options(fn () => Currency::query()->orderBy('id')->pluck('name', 'id')->all())
                                ->default(Currency::UZS_ID)
                                ->required()
                                ->live(),
                        ]),

                        TextEntry::make('balance_display')
                            ->label('Текущий остаток в системе')
                            ->state(function (Get $get): HtmlString {
                                $cashboxId = $get('cashbox_id');
                                $currencyId = $get('currency_id');

                                if (! $cashboxId || ! $currencyId) {
                                    return new HtmlString('<span class="text-gray-400">—</span>');
                                }

                                $balance = self::getCurrentBalance((int) $cashboxId, (int) $currencyId);

                                return new HtmlString(sprintf(
                                    '<span class="text-2xl font-bold text-gray-900 dark:text-white">%s</span>&nbsp;<span class="text-base text-gray-500">%s</span>',
                                    e(self::formatAmount($balance, (int) $currencyId)),
                                    e(self::getCurrencyName((int) $currencyId)),
                                ));
                            }),
                    ]),

                Section::make('Разница')
                    ->schema([
                        TextInput::make('fact_amount')
                            ->label('Фактически в кассе')
                            ->numeric()
                            ->required()
                            ->live(debounce: 500)
                            ->hint(function ($state) {
                                if ($state) {
                                    return number_format($state, 0, '.', ' ');
                                }

                                return '';
                            })
                            ->suffix(fn (Get $get) => self::getCurrencyName((int) $get('currency_id'))),

                        TextEntry::make('difference_display')
                            ->label('Разница (сумма расхода)')
                            ->state(function (Get $get): HtmlString {
                                $cashboxId = $get('cashbox_id');
                                $currencyId = $get('currency_id');
                                $fact = $get('fact_amount');

                                if (! $cashboxId || ! $currencyId || $fact === null || $fact === '') {
                                    return new HtmlString('<span class="text-gray-400">Введите фактическое количество</span>');
                                }

                                $balance = self::getCurrentBalance((int) $cashboxId, (int) $currencyId);
                                $diff = $balance - (float) $fact;

                                if ($diff > 0) {
                                    $colorClass = 'text-warning-600 dark:text-warning-400';
                                    $hint = '<div class="text-sm text-gray-500 mt-1">Будет создан расход на эту сумму.</div>';
                                } elseif ($diff < 0) {
                                    $colorClass = 'text-danger-600 dark:text-danger-400';
                                    $hint = '<div class="text-sm text-danger-600 dark:text-danger-400 mt-1">Излишек — расход не создаётся.</div>';
                                } else {
                                    $colorClass = 'text-gray-500';
                                    $hint = '<div class="text-sm text-gray-500 mt-1">Разницы нет.</div>';
                                }

                                return new HtmlString(sprintf(
                                    '<span class="text-2xl font-bold %s">%s</span>&nbsp;<span class="text-base text-gray-500">%s</span>%s',
                                    $colorClass,
                                    e(self::formatAmount($diff, (int) $currencyId)),
                                    e(self::getCurrencyName((int) $currencyId)),
                                    $hint,
                                ));
                            }),
                    ]),

                Section::make('Детали расхода')
                    ->schema([
                        Grid::make(2)->schema([
                            DatePicker::make('date')
                                ->label('Дата')
                                ->default(date('Y-m-d'))
                                ->required(),

                            Select::make('category_id')
                                ->label('Категория')
                                ->options(fn () => ExpenseCategory::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()
                                ->required(),
                        ]),

                        Textarea::make('note')
                            ->label('Примечание')
                            ->default('Разница кассы')
                            ->rows(2),
                    ]),
            ])
            ->action(function (array $data): void {
                $balance = self::getCurrentBalance((int) $data['cashbox_id'], (int) $data['currency_id']);
                $diff = $balance - (float) $data['fact_amount'];

                if ($diff <= 0) {
                    Notification::make()
                        ->title('Расход не создан')
                        ->body('Разница должна быть положительной (фактически меньше остатка).')
                        ->danger()
                        ->send();

                    return;
                }

                Expense::create([
                    'amount' => $diff,
                    'currency_id' => $data['currency_id'],
                    'cashbox_id' => $data['cashbox_id'],
                    'category_id' => $data['category_id'],
                    'date' => $data['date'],
                    'note' => $data['note'] ?? 'Разница кассы',
                ]);

                Notification::make()
                    ->title('Расход на разницу создан')
                    ->success()
                    ->send();
            });
    }

    private static function getCurrentBalance(int $cashboxId, int $currencyId): float
    {
        $row = CashboxBalance::query()
            ->where('cashbox_id', $cashboxId)
            ->where('currency_id', $currencyId)
            ->orderByDesc('date')
            ->first();

        return $row ? (float) $row->amount : 0.0;
    }

    private static function getCurrencyName(?int $currencyId): string
    {
        if (! $currencyId) {
            return '';
        }

        return (string) Currency::query()->whereKey($currencyId)->value('name');
    }

    private static function formatAmount(float $amount, int $currencyId): string
    {
        $decimals = $currencyId === Currency::USD_ID ? 2 : 0;

        return number_format($amount, $decimals, '.', ' ');
    }
}
