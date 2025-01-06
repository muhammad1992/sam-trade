<?php

namespace Modules\Repair\Http\Controllers;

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

        $pdfContent = $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);

        return response($pdfContent, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="contract.pdf"');
    }

    public function receipt($contract)
    {
        $contract = Contract::find($contract);

        if (!$contract) {
            return response()->json('Contract not found', 404);
        }

        $getViewPath = 'repair::contract.receipt_ru';

        $pdf_content = view($getViewPath, [
            'contract' => $contract,
        ])->render();

        $mpdf = new Mpdf([
            'format' => 'A4',
            'mode' => 'utf-8',
            'orientation' => 'P',
        ]);

        $mpdf->writeHTML($pdf_content);

        $pdfContent = $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);

        return response($pdfContent, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="contract.pdf"');
    }
}
