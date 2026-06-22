<?php

use Modules\Trade\Models\Good;

it('formats amount as boxes and pieces in russian', function (float $amount, ?int $units, string $expected) {
    expect(Good::formatPackageBreakdown($amount, $units))->toBe($expected);
})->with([
    'exact one box' => [6, 6, '1 коробка'],
    'two boxes' => [12, 6, '2 коробки'],
    'five boxes' => [30, 6, '5 коробок'],
    'boxes + pieces' => [20, 6, '3 коробки + 2 шт'],
    'one box + one piece' => [7, 6, '1 коробка + 1 шт'],
    'two boxes + one piece' => [13, 6, '2 коробки + 1 шт'],
    'less than one box' => [5, 6, '5 шт'],
    'zero' => [0, 6, '0 шт'],

    // Rus tili plural chegaralari
    'eleven boxes (коробок)' => [66, 6, '11 коробок'],
    'twenty one boxes (коробка)' => [126, 6, '21 коробка'],
    'twenty two boxes (коробки)' => [132, 6, '22 коробки'],
    'twenty five boxes (коробок)' => [150, 6, '25 коробок'],

    // units_per_package yo'q -> faqat dona
    'null units' => [10, null, '10 шт'],
    'zero units' => [10, 0, '10 шт'],

    // Kasrli miqdor
    'fractional remainder' => [2.5, 6, '2.5 шт'],

    // Yarmini yuqoriga yaxlitlash (PHP round bilan, JS mirror ham mos) — parity
    'half up 2.675' => [2.675, null, '2.68 шт'],
    'half up 1.005' => [1.005, null, '1.01 шт'],
    'half up 10.555' => [10.555, null, '10.56 шт'],

    // "+ 0 шт" artefakti bo'lmasligi (korobka chegarasiga juda yaqin float)
    'no zero pieces artifact' => [6.0000001, 6, '1 коробка'],
    'rounds up to full box' => [11.999, 6, '2 коробки'],
]);
