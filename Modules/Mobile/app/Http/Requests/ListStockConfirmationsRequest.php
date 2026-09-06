<?php

namespace Modules\Mobile\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListStockConfirmationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['page' => ['nullable', 'integer', 'min:1']];
    }

    public function messages(): array
    {
        return ['page.min' => 'Номер страницы должен быть положительным.', 'page.integer' => 'Укажите номер страницы.'];
    }
}
