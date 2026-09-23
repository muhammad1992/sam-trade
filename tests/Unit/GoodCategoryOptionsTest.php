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

it('changes only the category and product selection of the targeted sale card', function () {
    $process = new Process(['node', '--input-type=module', '-e', <<<'JS'
        import {changeItemCategory, goodsForCategory} from './resources/js/shared/goodCategories.js'
        const goods = [
            {id: 1, name: 'Meter', category_id: 20},
            {id: 2, name: 'Part', category_id: 30},
        ]
        const items = [
            {item_id: 1, item_name: 'Meter', category_id: 20, price: 100, amount: 2, barcodes: 'ABC'},
            {item_id: 1, item_name: 'Meter', category_id: 20, price: 100, amount: 1, barcodes: ''},
        ]
        changeItemCategory(items[0], 30, goods)
        console.log(JSON.stringify({
            items,
            options: items.map(item => goodsForCategory(goods, item.category_id, item.item_id).map(option => option.value)),
        }))
        JS], dirname(__DIR__, 2));
    $process->mustRun();
    $result = json_decode(trim($process->getOutput()), true);

    expect($result['items'])->toBe([
        ['item_id' => null, 'item_name' => '', 'category_id' => 30, 'price' => 0, 'amount' => 2, 'barcodes' => 'ABC'],
        ['item_id' => 1, 'item_name' => 'Meter', 'category_id' => 20, 'price' => 100, 'amount' => 1, 'barcodes' => ''],
    ])->and($result['options'])->toBe([[2], [1]]);
});

it('keeps a sale card product when its category matches or the category is cleared', function (?int $categoryId, array $expectedIds) {
    $process = new Process(['node', '--input-type=module', '-e', <<<'JS'
        import {changeItemCategory, goodsForCategory} from './resources/js/shared/goodCategories.js'
        const goods = [
            {id: 1, name: 'Meter', category_id: 20},
            {id: 2, name: 'Part', category_id: 30},
            {id: 3, name: 'Other', category_id: null},
        ]
        const item = {item_id: 1, item_name: 'Meter', category_id: 20, price: 100}
        changeItemCategory(item, JSON.parse(process.argv[1]), goods)
        console.log(JSON.stringify({item, options: goodsForCategory(goods, item.category_id, item.item_id).map(option => option.value)}))
        JS, json_encode($categoryId)], dirname(__DIR__, 2));
    $process->mustRun();
    $result = json_decode(trim($process->getOutput()), true);

    expect($result['item'])->toBe(['item_id' => 1, 'item_name' => 'Meter', 'category_id' => $categoryId, 'price' => 100])
        ->and($result['options'])->toBe($expectedIds);
})->with([
    'same category' => [20, [1]],
    'cleared category' => [null, [1, 2, 3]],
]);
