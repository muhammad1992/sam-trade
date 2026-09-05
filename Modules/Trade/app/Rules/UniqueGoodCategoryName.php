<?php

namespace Modules\Trade\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Modules\Trade\Models\GoodCategory;

readonly class UniqueGoodCategoryName implements ValidationRule
{
    public function __construct(private ?int $ignoredCategoryId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $categoryExists = GoodCategory::query()
            ->whereRaw('LOWER(name) = LOWER(?)', [trim($value)])
            ->when(
                $this->ignoredCategoryId !== null,
                fn (Builder $query): Builder => $query->where('id', '!=', $this->ignoredCategoryId),
            )
            ->exists();

        if ($categoryExists) {
            $fail('Категория с таким названием уже существует.');
        }
    }
}
