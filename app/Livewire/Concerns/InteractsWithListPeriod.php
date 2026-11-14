<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

/**
 * Period and document number helpers of the Mingle list pages (`resources/js/shared/listPage`).
 */
trait InteractsWithListPeriod
{
    /**
     * @return array{0: string, 1: string}
     */
    private function validatedPeriod(string $dateFrom, string $dateTo): array
    {
        $period = Validator::make(['date_from' => $dateFrom, 'date_to' => $dateTo], [
            'date_from' => ['required', 'date_format:Y-m-d'],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ])->validate();

        return [$period['date_from'], $period['date_to']];
    }

    /**
     * The period of the same length that ends the day before `$dateFrom`.
     *
     * @return array{0: string, 1: string}
     */
    private static function previousPeriod(string $dateFrom, string $dateTo): array
    {
        $days = (int) Carbon::parse($dateFrom)->diffInDays(Carbon::parse($dateTo)) + 1;
        $previousTo = Carbon::parse($dateFrom)->subDay();

        return [$previousTo->copy()->subDays($days - 1)->toDateString(), $previousTo->toDateString()];
    }

    private static function documentNumber(string $prefix, int $id): string
    {
        return $prefix.'-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }
}
