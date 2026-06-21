<?php

namespace Modules\Mobile\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'barcode' => ['required', 'string', 'max:255'],
            'mode' => ['nullable', 'string', 'in:prihod,prodaja'],
        ];
    }
}
