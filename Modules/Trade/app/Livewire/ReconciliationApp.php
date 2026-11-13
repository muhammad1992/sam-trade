<?php

namespace Modules\Trade\Livewire;

use App\Helpers\Mpdf;
use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Currency;
use Modules\Trade\Export\ReconciliationExport;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Services\ReconciliationService;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReconciliationApp extends Component implements HasMingles
{
    use InteractsWithMingles;

    public function component(): string
    {
        return 'Modules/Trade/resources/js/ReconciliationApp/index.js';
    }

    public function mingleData(): array
    {
        Gate::authorize('viewAny', DebtLedger::class);

        return [
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name']),
            'currencies' => Currency::query()->orderBy('id')->get(['id', 'name', 'code']),
            'defaultCurrencyId' => Currency::UZS_ID,
            'start' => today()->startOfMonth()->toDateString(),
            'end' => today()->toDateString(),
        ];
    }

    public function generate(array $filters): array
    {
        Gate::authorize('viewAny', DebtLedger::class);
        $data = Validator::make($filters, [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'start' => ['required', 'date_format:Y-m-d'],
            'end' => ['required', 'date_format:Y-m-d', 'after_or_equal:start'],
        ], [
            'customer_id.required' => 'Выберите клиента.',
            'customer_id.exists' => 'Клиент не найден.',
            'currency_id.required' => 'Выберите валюту.',
            'currency_id.exists' => 'Валюта не найдена.',
            'start.required' => 'Укажите начало периода.',
            'start.date_format' => 'Укажите корректную дату начала периода.',
            'end.required' => 'Укажите конец периода.',
            'end.date_format' => 'Укажите корректную дату конца периода.',
            'end.after_or_equal' => 'Конец периода не может быть раньше начала.',
        ])->validate();

        return app(ReconciliationService::class)->generate(
            Customer::query()->findOrFail($data['customer_id']),
            Currency::query()->findOrFail($data['currency_id']),
            $data['start'],
            $data['end'],
        );
    }

    public function exportExcel(array $filters): BinaryFileResponse
    {
        $report = $this->generate($filters);

        return Excel::download(new ReconciliationExport($report), 'reconciliation-'.$report['end'].'.xlsx');
    }

    public function exportPdf(array $filters): StreamedResponse
    {
        $report = $this->generate($filters);
        $pdf = new Mpdf(['format' => 'A4-L', 'default_font' => 'dejavusans']);
        $pdf->WriteHTML(view('trade::filament.pages.reconciliation-print', ['report' => $report])->render());
        $content = $pdf->Output('', Destination::STRING_RETURN);

        return response()->streamDownload(function () use ($content): void {
            echo $content;
        }, 'reconciliation-'.$report['end'].'.pdf', ['Content-Type' => 'application/pdf']);
    }

    public function printReport(array $filters): string
    {
        return view('trade::filament.pages.reconciliation-print', ['report' => $this->generate($filters)])->render();
    }
}
