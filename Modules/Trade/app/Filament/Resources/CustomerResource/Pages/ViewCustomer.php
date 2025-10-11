<?php

namespace Modules\Trade\Filament\Resources\CustomerResource\Pages;

use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Services\DebtLedgerService;
use Modules\Cash\Models\Currency;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;

class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;

    protected string $view = 'trade::filament.resources.customer-resource.pages.view-customer';

    public ?array $openingBalances = [];
    public $uzs_amount = 0;
    public $usd_amount = 0;

    protected ?int $uzsId = null;
    protected ?int $usdId = null;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            \Filament\Actions\Action::make('edit_opening_balance')
                ->label('Boshlang\'ich balansni tahrirlash')
                ->icon('heroicon-o-pencil-square')
                ->modalHeading('Boshlang\'ich balansni tahrirlash')
                ->modalDescription('Mijozning oldingi qarzlari (musbat qiymat = qarz, manfiy qiymat = oldindan to\'lov)')
                ->form([
                    \Filament\Forms\Components\Grid::make(2)
                        ->schema([
                            \Filament\Forms\Components\TextInput::make('uzs_amount')
                                ->label('UZS summa')
                                ->numeric()
                                ->default(fn() => $this->uzs_amount)
                                ->suffix('UZS')
                                ->placeholder('0.00'),
                            \Filament\Forms\Components\TextInput::make('usd_amount')
                                ->label('USD summa')
                                ->numeric()
                                ->default(fn() => $this->usd_amount)
                                ->suffix('USD')
                                ->placeholder('0.00'),
                        ])
                ])
                ->action(function (array $data) {
                    $this->uzs_amount = $data['uzs_amount'] ?? 0;
                    $this->usd_amount = $data['usd_amount'] ?? 0;
                    $this->saveOpeningBalances();
                }),
        ];
    }

    public function mount(int | string $record): void
    {
        parent::mount($record);

        // Initialize currency IDs
        $this->uzsId = Currency::where('code', 'UZS')->first()?->id;
        $this->usdId = Currency::where('code', 'USD')->first()?->id;

        $this->loadOpeningBalances();
    }

    public function loadOpeningBalances(): void
    {
        if (!$this->uzsId || !$this->usdId) {
            return;
        }

        // Load existing opening balances for UZS and USD
        $uzsBalance = DebtLedger::where('customer_id', $this->record->id)
            ->where('currency_id', $this->uzsId)
            ->where('is_opening_balance', true)
            ->first();

        $usdBalance = DebtLedger::where('customer_id', $this->record->id)
            ->where('currency_id', $this->usdId)
            ->where('is_opening_balance', true)
            ->first();

        $this->uzs_amount = $uzsBalance?->amount ?? 0;
        $this->usd_amount = $usdBalance?->amount ?? 0;
    }

    public function saveOpeningBalances(): void
    {
        if (!$this->uzsId || !$this->usdId) {
            Notification::make()
                ->danger()
                ->title('Xatolik!')
                ->body('Valyuta ID\'lari topilmadi.')
                ->send();
            return;
        }

        DB::transaction(function () {
            $debtLedgerService = app(DebtLedgerService::class);

            // Delete existing opening balances
            DebtLedger::where('customer_id', $this->record->id)
                ->where('is_opening_balance', true)
                ->delete();

            // Create new opening balance for UZS if not zero
            if (!empty($this->uzs_amount) && $this->uzs_amount != 0) {
                $debtLedgerService->createOpeningBalance(
                    $this->record->id,
                    (float) $this->uzs_amount,
                    $this->uzsId,
                    now()->format('Y-m-d'),
                    'Boshlang\'ich balans'
                );
            }

            // Create new opening balance for USD if not zero
            if (!empty($this->usd_amount) && $this->usd_amount != 0) {
                $debtLedgerService->createOpeningBalance(
                    $this->record->id,
                    (float) $this->usd_amount,
                    $this->usdId,
                    now()->format('Y-m-d'),
                    'Boshlang\'ich balans'
                );
            }

            // Recalculate customer balance
            $debtLedgerService->recalculateCustomerBalance($this->record->id);
        });

        Notification::make()
            ->success()
            ->title('Saqlandi!')
            ->body('Boshlang\'ich balans muvaffaqiyatli saqlandi.')
            ->send();

        $this->loadOpeningBalances();
    }

    #[Computed]
    public function openingBalances(): array
    {
        if (!$this->uzsId || !$this->usdId) {
            return [
                'uzs' => ['debit' => 0, 'credit' => 0],
                'usd' => ['debit' => 0, 'credit' => 0],
            ];
        }

        $uzsBalance = DebtLedger::where('customer_id', $this->record->id)
            ->where('currency_id', $this->uzsId)
            ->where('is_opening_balance', true)
            ->first();

        $usdBalance = DebtLedger::where('customer_id', $this->record->id)
            ->where('currency_id', $this->usdId)
            ->where('is_opening_balance', true)
            ->first();

        return [
            'uzs' => [
                'debit' => $uzsBalance && $uzsBalance->amount > 0 ? $uzsBalance->amount : 0,
                'credit' => $uzsBalance && $uzsBalance->amount < 0 ? abs($uzsBalance->amount) : 0,
            ],
            'usd' => [
                'debit' => $usdBalance && $usdBalance->amount > 0 ? $usdBalance->amount : 0,
                'credit' => $usdBalance && $usdBalance->amount < 0 ? abs($usdBalance->amount) : 0,
            ],
        ];
    }

    #[Computed]
    public function currentBalances(): array
    {
        $debtLedgerService = app(DebtLedgerService::class);

        $uzsBalance = $this->uzsId ? $debtLedgerService->getLatestBalanceByCurrency($this->record->id, $this->uzsId) : 0;
        $usdBalance = $this->usdId ? $debtLedgerService->getLatestBalanceByCurrency($this->record->id, $this->usdId) : 0;

        return [
            'uzs' => [
                'debit' => $uzsBalance > 0 ? $uzsBalance : 0,
                'credit' => $uzsBalance < 0 ? abs($uzsBalance) : 0,
            ],
            'usd' => [
                'debit' => $usdBalance > 0 ? $usdBalance : 0,
                'credit' => $usdBalance < 0 ? abs($usdBalance) : 0,
            ],
        ];
    }

    #[Computed]
    public function statistics(): array
    {
        return [
            'total' => $this->record->orders()->count(),
            'paid' => $this->record->orders()->where('payment_status', 'paid')->count(),
            'unpaid' => $this->record->orders()->whereIn('payment_status', ['unpaid', 'partial'])->count(),
        ];
    }

    #[Computed]
    public function debtLedgers()
    {
        return DebtLedger::where('customer_id', $this->record->id)
            ->with(['currency', 'order', 'payment'])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->limit(50)
            ->get();
    }
}