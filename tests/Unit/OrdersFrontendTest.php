<?php

use Symfony\Component\Process\Process;

it('filters sales by status, category, product, payment and cashbox and totals them', function () {
    $script = <<<'JS'
import assert from 'node:assert/strict'
import {resolve} from 'node:path'
import {createServer} from 'vite'
import vue from '@vitejs/plugin-vue'
import {createSSRApp} from 'vue'
import {renderToString} from 'vue/server-renderer'
import PrimeVue from 'primevue/config'
import ToastService from 'primevue/toastservice'
import Tooltip from 'primevue/tooltip'
import {matchesOrderFilters, productsSummary, productTotals, statusCounts, totalsByCurrency} from './Modules/Trade/resources/js/OrdersApp/orders.js'

const row = (id, extra = {}) => ({
    key: String(id), id, number: `Заказ #${id}`, date: '2026-11-10', time: '10:00', customer_id: 1, customer_name: 'Jalil',
    total: 1000, paid: 1000, debt: 0, currency_id: 1, currency: 'сум', payment_status: 'paid', positions: 1, quantity: 2,
    products: [{id: 10, name: 'MA110P', amount: 2}], item_ids: [10], category_ids: [7], warehouses: ['Офис'], cashbox_ids: [3],
    status: 1, status_label: 'Новый', ...extra,
})
const rows = [
    row(1),
    row(2, {status: 2, payment_status: 'partial', paid: 400, debt: 600, item_ids: [11], category_ids: [8], cashbox_ids: [4]}),
    row(3, {status: 3, customer_id: 2, currency_id: 2, currency: '$', total: 50, quantity: 5}),
    row(4, {status: 3, payment_status: 'unpaid', paid: 0, debt: 1000, item_ids: [10, 11], category_ids: [7, 8], cashbox_ids: [], products: [{id: 10, name: 'MA110P', amount: 1}, {id: 11, name: 'Пломба', amount: 6}]}),
]
const none = {customer_id: null, category_id: null, item_id: null, payment_status: null, cashbox_id: null}

assert.deepEqual(rows.filter(item => matchesOrderFilters(item, {...none, category_id: 8})).map(item => item.id), [2, 4])
assert.deepEqual(rows.filter(item => matchesOrderFilters(item, {...none, item_id: 10})).map(item => item.id), [1, 3, 4])
assert.deepEqual(rows.filter(item => matchesOrderFilters(item, {...none, payment_status: 'unpaid'})).map(item => item.id), [4])
assert.deepEqual(rows.filter(item => matchesOrderFilters(item, {...none, cashbox_id: 4})).map(item => item.id), [2])
assert.deepEqual(rows.filter(item => matchesOrderFilters(item, {...none, customer_id: 2})).map(item => item.id), [3])
assert.deepEqual(statusCounts(rows), {1: 1, 2: 1, 3: 2})
assert.deepEqual(totalsByCurrency(rows), {1: 3000, 2: 50})
assert.deepEqual(totalsByCurrency(rows, 'debt'), {1: 1600, 2: 0})
assert.deepEqual(productTotals(rows), {items: [{id: 10, name: 'MA110P', amount: 7, orders: 4, share: 53.8}, {id: 11, name: 'Пломба', amount: 6, orders: 1, share: 46.2}], total: 13})
assert.deepEqual(productTotals([]), {items: [], total: 0})
assert.equal(productsSummary(row(5, {products: [{name: 'A', amount: 1}, {name: 'B', amount: 3}]})), 'A — 1 шт\nB — 3 шт')

const server = await createServer({configFile: false, plugins: [vue()], resolve: {alias: {'@': resolve('resources')}}, server: {middlewareMode: true}, appType: 'custom'})
try {
    const {default: Component} = await server.ssrLoadModule('/Modules/Trade/resources/js/OrdersApp/OrdersApp.vue')
    const calls = []
    const wire = {
        loadRows: async (...args) => { calls.push(['load', ...args]); return {rows, previous_count: 2} },
        exportOrders: async ids => { calls.push(['export', ids]) },
    }
    let state
    const setup = Component.setup
    Component.setup = (props, context) => (state = setup(props, context))
    const app = createSSRApp(Component, {wire, mingleData: {
        customers: [{id: 1, name: 'Jalil'}, {id: 2, name: 'Ozod'}],
        categories: [{id: 7, name: 'KAIFA'}, {id: 8, name: 'Пломбы'}],
        goods: [{id: 10, name: 'MA110P', category_id: 7}, {id: 11, name: 'Пломба', category_id: 8}],
        warehouses: [], cashboxes: [],
        statuses: [{value: 1, label: 'Новый'}, {value: 2, label: 'В обработке'}, {value: 3, label: 'Завершен'}],
        currencies: [{id: 1, name: 'сум'}, {id: 2, name: '$'}], base_currency_id: 1, today: '2026-11-14',
        initial_status: 3, urls: {create: '/create'}, can: {},
    }})
    app.use(PrimeVue).use(ToastService).directive('tooltip', Tooltip)
    const page = await renderToString(app)
    await state.loadRows()

    assert.ok(page.includes('Продажи') && page.includes('Создать продажу'))
    assert.deepEqual(calls[0], ['load', '2026-11-01', '2026-11-30'])
    assert.equal(state.status.value, 3)
    assert.deepEqual(state.filteredRows.value.map(item => item.id), [3, 4])
    assert.deepEqual(state.soldProducts.value, {items: [{id: 11, name: 'Пломба', amount: 6, orders: 1, share: 66.7}, {id: 10, name: 'MA110P', amount: 3, orders: 2, share: 33.3}], total: 9})
    assert.deepEqual(state.statusCards.value.map(card => [card.label, card.count]), [['Новые', 1], ['В обработке', 1], ['Завершённые', 2]])
    assert.deepEqual(state.cards.value.map(card => [card.label, card.value, card.trend ?? null]), [
        ['Всего продаж', '4', 100],
        ['Сумма продаж (сум)', '3 000', null],
        ['Сумма продаж ($)', '50', null],
        ['Товаров продано', '11', null],
    ])

    state.toggleStatus(3)
    assert.equal(state.status.value, null)
    assert.equal(state.filteredRows.value.length, 4)
    state.toggleStatus(2)
    assert.deepEqual(state.filteredRows.value.map(item => item.id), [2])

    state.toggleStatus(2)
    state.productFilters.category_id = 7
    assert.deepEqual(state.itemOptions.value.map(item => item.id), [10])
    assert.deepEqual(state.filteredRows.value.map(item => item.id), [1, 3, 4])
    assert.equal(state.cards.value[0].trend, null)
    state.filters.payment_status = 'unpaid'
    assert.deepEqual(state.filteredRows.value.map(item => item.id), [4])
    assert.equal(state.pageTotal.value, '1 000 сум')

    state.resetFilters()
    assert.equal(state.status.value, 1)
    assert.equal(state.productFilters.category_id, null)
    assert.equal(state.filters.payment_status, null)

    await state.exportRows([4, 1])
    assert.deepEqual(calls.at(-1), ['export', [4, 1]])
} finally {
    await server.close()
}
JS;

    $process = new Process(['node', '--input-type=module', '-e', $script], dirname(__DIR__, 2));
    $process->setTimeout(60);
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});
