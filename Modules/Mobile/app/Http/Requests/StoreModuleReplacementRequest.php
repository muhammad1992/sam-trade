<?php

namespace Modules\Mobile\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Trade\Enums\ModuleTypeEnum;

class StoreModuleReplacementRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date_format:Y-m-d'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'new_module' => [
                'required',
                'string',
                Rule::in(array_map(
                    static fn (ModuleTypeEnum $module): string => $module->label(),
                    ModuleTypeEnum::cases(),
                )),
            ],
            'note' => ['nullable', 'string'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.package_barcode' => ['nullable', 'string', 'max:255'],
            'rows.*.barcodes' => ['required', 'array', 'min:1'],
            'rows.*.barcodes.*' => ['required', 'string', 'max:255', 'distinct'],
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
            'date.date_format' => 'Дата должна быть в формате ГГГГ-ММ-ДД',
            'warehouse_id.integer' => 'Выберите корректный склад',
            'warehouse_id.exists' => 'Выбранный склад не найден',
            'new_module.required' => 'Выберите новый модуль',
            'new_module.string' => 'Новый модуль должен быть строкой',
            'new_module.in' => 'Новый модуль должен быть PLC, RF или GPRS',
            'note.string' => 'Примечание должно быть строкой',
            'rows.required' => 'Добавьте хотя бы одно устройство',
            'rows.array' => 'Список устройств должен быть массивом',
            'rows.min' => 'Добавьте хотя бы одно устройство',
            'rows.*.package_barcode.string' => 'Штрихкод коробки должен быть строкой',
            'rows.*.package_barcode.max' => 'Штрихкод коробки не должен превышать 255 символов',
            'rows.*.barcodes.required' => 'Добавьте штрихкоды устройств',
            'rows.*.barcodes.array' => 'Штрихкоды устройств должны быть массивом',
            'rows.*.barcodes.min' => 'Добавьте хотя бы один штрихкод устройства',
            'rows.*.barcodes.*.required' => 'Штрихкод устройства обязателен',
            'rows.*.barcodes.*.string' => 'Штрихкод устройства должен быть строкой',
            'rows.*.barcodes.*.max' => 'Штрихкод устройства не должен превышать 255 символов',
            'rows.*.barcodes.*.distinct' => 'Штрихкоды устройств не должны повторяться',
        ];
    }
}
