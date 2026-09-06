<?php

namespace Modules\Mobile\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Trade\Enums\ModuleTypeEnum;

class ScanModuleReplacementRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'barcode' => ['required', 'string', 'max:255'],
            'new_module' => [
                'required',
                'string',
                Rule::in(array_map(
                    static fn (ModuleTypeEnum $module): string => $module->label(),
                    ModuleTypeEnum::cases(),
                )),
            ],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'barcode.required' => 'Укажите штрихкод',
            'barcode.string' => 'Штрихкод должен быть строкой',
            'barcode.max' => 'Штрихкод не должен превышать 255 символов',
            'new_module.required' => 'Выберите новый модуль',
            'new_module.string' => 'Новый модуль должен быть строкой',
            'new_module.in' => 'Новый модуль должен быть PLC, RF или GPRS',
        ];
    }
}
