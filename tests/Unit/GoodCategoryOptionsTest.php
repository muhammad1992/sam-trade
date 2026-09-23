<?php

use Symfony\Component\Process\Process;

it('filters barcode form product options without losing existing selections', function (?int $categoryId, ?int $selectedId, array $expectedIds) {
    $process = new Process(['node', '--input-type=module', '-e', <<<'JS'
        import {goodsForCategory} from './resources/js/shared/goodCategories.js'
        const [categoryId, selectedId] = JSON.parse(process.argv[1])
        const goods = [
            {id: 1, name: 'Meter', category_id: 20},
            {id: 2, name: 'Part', category_id: 30},
            {id: 3, name: 'Other', category_id: null},
        ]
        console.log(JSON.stringify(goodsForCategory(goods, categoryId, selectedId).map(option => option.value)))
        JS, json_encode([$categoryId, $selectedId])], dirname(__DIR__, 2));
    $process->mustRun();

    expect(json_decode(trim($process->getOutput()), true))->toBe($expectedIds);
})->with([
    'all categories includes uncategorized' => [null, null, [1, 2, 3]],
    'selected category' => [20, null, [1]],
    'existing row in another category' => [20, 2, [1, 2]],
    'existing uncategorized row' => [20, 3, [1, 3]],
    'empty category' => [40, null, []],
]);

it('preserves configured category order in barcode form options', function () {
    $process = new Process(['node', '--input-type=module', '-e', <<<'JS'
        import {categoryOptions} from './resources/js/shared/goodCategories.js'
        console.log(JSON.stringify(categoryOptions([{id: 30, name: 'First'}, {id: 2, name: 'Second'}])))
        JS], dirname(__DIR__, 2));
    $process->mustRun();

    expect(json_decode(trim($process->getOutput()), true))->toBe([
        ['value' => 30, 'label' => 'First'], ['value' => 2, 'label' => 'Second'],
    ]);
});
