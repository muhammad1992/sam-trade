<?php

namespace Modules\Cash\Filament\Resources\ExpenseResource\Pages;

use App\Filament\Concerns\RendersMingleApp;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Modules\Cash\Filament\Resources\ExpenseResource;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxBalance;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;

class ListExpenses extends Page
{
    use RendersMingleApp;

    protected static string $resource = ExpenseResource::class;

    protected static ?string $title = 'Расход';

    protected ?string $heading = '';

    protected string $view = 'cash::filament.pages.expenses';

    public function mount(): void
    {
        $this->bootMingleApp();
    }

    public function createAction(): CreateAction
    {
        return CreateAction::make()
            ->modal()
            ->label('Создать расход')
            ->schema(fn (Schema $schema): Schema => ExpenseResource::form($schema))
            ->after(fn () => $this->notifyRecordsChanged());
    }

    public function editAction(): EditAction
    {
        return EditAction::make()
            ->modal()
            ->record(fn (array $arguments): ?Expense => Expense::query()->find($arguments['record'] ?? null))
            ->hidden(fn (?Expense $record): bool => $record === null)
            ->schema(fn (Schema $schema): Schema => ExpenseResource::form($schema))
            ->after(fn () => $this->notifyRecordsChanged());
    }

    public function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->record(fn (array $arguments): ?Expense => Expense::query()->find($arguments['record'] ?? null))
            ->hidden(fn (?Expense $record): bool => $record === null)
            ->after(fn () => $this->notifyRecordsChanged());
    }

    public function restoreAction(): RestoreAction
    {
        return RestoreAction::make()
            ->record(fn (array $arguments): ?Expense => Expense::onlyTrashed()->find($arguments['record'] ?? null))
            ->hidden(fn (?Expense $record): bool => $record === null)
            ->after(fn () => $this->notifyRecordsChanged());
    }

    public function forceDeleteAction(): ForceDeleteAction
    {
        return ForceDeleteAction::make()
            ->record(fn (array $arguments): ?Expense => Expense::onlyTrashed()->find($arguments['record'] ?? null))
            ->hidden(fn (?Expense $record): bool => $record === null)
            ->after(fn () => $this->notifyRecordsChanged());
    }

    public function deleteSelectedAction(): Action
    {
        return Action::make('deleteSelected')
            ->label('Удалить выбранные')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->authorize(fn (): bool => auth()->user()->can('Delete:Expense'))
            ->requiresConfirmation()
            ->modalHeading('Удалить выбранные расходы')
            ->modalDescription('Выбранные расходы попадут в корзину, остатки касс будут пересчитаны.')
            ->modalSubmitActionLabel('Удалить')
            ->action(function (array $arguments): void {
                $expenses = Expense::query()->whereKey(static::argumentIds($arguments))->orderBy('id')->get();

                foreach ($expenses as $expense) {
                    Gate::authorize('delete', $expense);
                }

                (new Expense)->getConnection()->transaction(fn () => $expenses->each->delete());

                Notification::make()->success()->title('Удалено расходов: '.$expenses->count())->send();
                $this->notifyRecordsChanged();
            });
    }

    public function addDifferenceExpenseAction(): Action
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

                $this->notifyRecordsChanged();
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
