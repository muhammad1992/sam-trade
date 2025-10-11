<?php

namespace Modules\Trade\Filament\Resources\CustomerResource\Pages;

use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Modules\Trade\Filament\Resources\CustomerResource;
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
    public function currentBalances(): array
    {
        $debtLedgerService = app(DebtLedgerService::class);

        return [
            'uzs' => $this->uzsId ? $debtLedgerService->getLatestBalanceByCurrency($this->record->id, $this->uzsId) : 0,
            'usd' => $this->usdId ? $debtLedgerService->getLatestBalanceByCurrency($this->record->id, $this->usdId) : 0,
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