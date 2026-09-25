<?php

namespace Modules\Mobile\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'since' => ['nullable', 'date', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/'],
            'after_id' => ['sometimes', 'integer', 'min:0'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:10000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'since.date' => 'Укажите дату и время ISO-8601.',
            'since.regex' => 'Укажите дату и время ISO-8601 с часовым поясом.',
            'after_id.integer' => 'after_id должен быть целым числом.',
            'after_id.min' => 'after_id не может быть отрицательным.',
            'limit.integer' => 'limit должен быть целым числом.',
            'limit.min' => 'limit должен быть от 1 до 10000.',
            'limit.max' => 'limit должен быть от 1 до 10000.',
        ];
    }
}
