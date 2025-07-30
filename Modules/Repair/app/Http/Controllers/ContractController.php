<?php

namespace Modules\Repair\Http\Controllers;

use Mpdf\Output\Destination;
use Modules\Repair\Models\Settings;
use App\Helpers\Mpdf;
use App\Http\Controllers\Controller;
use Modules\Repair\Models\Contract;

class ContractController extends Controller
{
    public function print($contract, $lang = 'uz')
    {
        $contract = Contract::find($contract);

        if (!$contract) {
            return response()->json('Contract not found', 404);
        }

        if ($lang == 'ru') {
            $getViewPath = 'repair::contract.contract_ru';
        } else {
            $getViewPath = 'repair::contract.contract_uz';
        }

        $pdf_content = view($getViewPath, [
            'contract' => $contract,
        ])->render();

        $mpdf = new Mpdf([
            'format' => 'A4',
            'mode' => 'utf-8',
            'orientation' => 'P',
        ]);

        $mpdf->writeHTML($pdf_content);

        $pdfContent = $mpdf->Output('', Destination::STRING_RETURN);

        return response($pdfContent, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="contract.pdf"');
    }

    public function receipt($contractId)
    {
        $contract = Contract::with([
            'accountNumber',
            'contragent',
            'repair.device.model',
            'repair.usedParts',
            'repair.usedServices',
            'accountNumber.company'
        ])->find($contractId);

        if (!$contract) {
            return response()->json('Contract not found', 404);
        }

        $gost = Settings::where('key', 'gost_standart')->value('value');
        $gost = (float)trim(preg_replace('/[\s"\'\n\r\t]+/', '', $gost));

        $usedParts = $contract->repair->usedParts;
        $usedServices = $contract->repair->usedServices;

        $totalAmount = $usedParts->sum('amount') + $usedServices->sum('price') + $gost;
        $summa = $usedParts->sum(fn($part) => $part->amount * $part->price) + $usedServices->sum(fn($service) => $service->amount * $service->price);

        $getViewPath = 'repair::contract.receipt_ru';

        $pdfContent = view($getViewPath, [
            'contract' => $contract,
            'gost' => $gost,
            'usedParts' => $usedParts,
            'usedServices' => $usedServices,
            'totalAmount' => $totalAmount,
            'summa' => $summa,
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'format' => 'A4',
            'mode' => 'utf-8',
            'orientation' => 'P',
        ]);

        $mpdf->writeHTML($pdfContent);

        return response($mpdf->Output('', Destination::STRING_RETURN), 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="contract.pdf"');
    }
}
