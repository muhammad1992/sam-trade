<?php

use Symfony\Component\Process\Process;

it('filters payment and change cashboxes by category', function (?int $categoryId, array $expectedIds) {
    $process = new Process(['node', '--input-type=module', '-e', <<<'JS'
        import {cashboxesForCategory} from './resources/js/shared/cashboxCategories.js'
        const cashboxes = [
            {id: 1, name: 'Main', category_id: 10},
            {id: 2, name: 'Branch', category_id: 10},
            {id: 3, name: 'Bank', category_id: 20},
            {id: 4, name: 'Other', category_id: null},
        ]
        console.log(JSON.stringify(cashboxesForCategory(cashboxes, JSON.parse(process.argv[1])).map(option => option.value)))
        JS, json_encode($categoryId)], dirname(__DIR__, 2));
    $process->mustRun();

    expect(json_decode(trim($process->getOutput()), true))->toBe($expectedIds);
})->with([
    'all includes uncategorized' => [null, [1, 2, 3, 4]],
    'category with multiple cashboxes' => [10, [1, 2]],
    'another category' => [20, [3]],
    'empty category' => [30, []],
]);

it('restores category selection from the default or saved cashbox', function () {
    $process = new Process(['node', '--input-type=module', '-e', <<<'JS'
        import {categoryForCashbox} from './resources/js/shared/cashboxCategories.js'
        const cashboxes = [{id: 1, category_id: 10}, {id: 2, category_id: 20}, {id: 3, category_id: null}]
        console.log(JSON.stringify([1, 2, 3, null, 999].map(id => categoryForCashbox(cashboxes, id))))
        JS], dirname(__DIR__, 2));
    $process->mustRun();

    expect(json_decode(trim($process->getOutput()), true))->toBe([10, 20, null, null, null]);
});

it('changes each payment or change category independently without silently moving money', function () {
    $process = new Process(['node', '--input-type=module', '-e', <<<'JS'
        import assert from 'node:assert/strict'
        import {selectCashboxCategory} from './resources/js/shared/cashboxCategories.js'
        const cashboxes = [{id: 1, category_id: 10}, {id: 2, category_id: 20}, {id: 3, category_id: null}]
        const payment = {cashbox_id: 1, cashbox_category_id: 10, amount: 100, currency_id: 1}
        const otherPayment = {cashbox_id: 2, cashbox_category_id: 20, amount: 50, currency_id: 2}
        const change = {cashbox_id: 3, cashbox_category_id: null, amount: 20, currency_id: 1}
        const untouchedPayment = {...otherPayment}
        const untouchedChange = {...change}

        selectCashboxCategory(payment, null, cashboxes)
        assert.equal(payment.cashbox_id, 1)
        selectCashboxCategory(payment, 10, cashboxes)
        assert.equal(payment.cashbox_id, 1)
        selectCashboxCategory(payment, 20, cashboxes)
        assert.deepEqual(payment, {cashbox_id: null, cashbox_category_id: 20, amount: 100, currency_id: 1})
        assert.deepEqual(otherPayment, untouchedPayment)
        assert.deepEqual(change, untouchedChange)

        selectCashboxCategory(change, 10, cashboxes)
        assert.equal(change.cashbox_id, null)
        change.cashbox_id = 1
        selectCashboxCategory(change, 10, cashboxes)
        assert.equal(change.cashbox_id, 1)
        selectCashboxCategory(change, 30, cashboxes)
        assert.equal(change.cashbox_id, null)
        assert.equal(payment.cashbox_category_id, 20)
        assert.deepEqual(otherPayment, untouchedPayment)
        console.log('ok')
        JS], dirname(__DIR__, 2));
    $process->mustRun();

    expect(trim($process->getOutput()))->toBe('ok');
});
