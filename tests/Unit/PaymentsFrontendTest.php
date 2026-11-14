<?php

use Symfony\Component\Process\Process;

it('filters, totals and prints the payments list', function () {
    $script = <<<'JS'
import assert from 'node:assert/strict'
import {createServer} from 'vite'
import vue from '@vitejs/plugin-vue'
import {createSSRApp} from 'vue'
import {renderToString} from 'vue/server-renderer'
import PrimeVue from 'primevue/config'
import ToastService from 'primevue/toastservice'
import Tooltip from 'primevue/tooltip'
import {amountsByCurrency, averageBaseAmount, filterPayments, orderOptions, paymentTabCounts} from './Modules/Trade/resources/js/PaymentsApp/payments.js'
import {printableTableHtml} from './Modules/Trade/resources/js/shared/printTable.js'

const row = (id, kind, extra = {}) => ({
    key: String(id), id, date: '2026-11-10', customer_id: 1, customer_name: 'Jalil', order_id: kind === 'order' ? 100 + id : null,
    kind, amount: 1000, amount_uzs: 1000, currency_id: 1, currency: 'сум', cashbox_id: 5, cashbox_name: 'Офис',
    cashbox_category_id: 3, note: null, view_url: '#', edit_url: '#', can_delete: true, ...extra,
})
const rows = [
    row(1, 'order'),
    row(2, 'order', {customer_id: 2, cashbox_id: 6}),
    row(3, 'prepayment', {currency_id: 2, currency: '$', amount: 10, amount_uzs: 125000}),
    row(4, 'debt', {amount_uzs: null, amount: 3000}),
    row(5, 'debt', {currency_id: 2, amount: 5, amount_uzs: null}),
]
const none = {customer_id: null, order_id: null, cashbox_id: null, currency_id: null}

assert.deepEqual(paymentTabCounts(rows, none), {all: 5, order: 2, prepayment: 1, debt: 2})
assert.deepEqual(paymentTabCounts(rows, {...none, customer_id: 1}), {all: 4, order: 1, prepayment: 1, debt: 2})
assert.deepEqual(filterPayments(rows, {...none, cashbox_id: 6}).map(item => item.id), [2])
assert.deepEqual(filterPayments(rows, {...none, order_id: 101}).map(item => item.id), [1])
assert.deepEqual(filterPayments(rows, {...none, currency_id: 2}, 'debt').map(item => item.id), [5])
assert.deepEqual(amountsByCurrency(rows), {1: 5000, 2: 15})
assert.equal(averageBaseAmount(rows, 1), (1000 + 1000 + 125000 + 3000) / 4)
assert.equal(averageBaseAmount([], 1), 0)
assert.deepEqual(orderOptions(rows), [{id: 102, name: 'Заказ #102'}, {id: 101, name: 'Заказ #101'}])

const html = printableTableHtml({title: 'Платежи', subtitle: 'Период', headings: ['№', 'Описание'], rows: [[1, '<b>x</b>'], [2, null]], numericColumns: [0]})
assert.ok(html.includes('<td class="num">1</td><td>&lt;b&gt;x&lt;/b&gt;</td>'))
assert.ok(html.includes('<td class="num">2</td><td>—</td>'))

const server = await createServer({configFile: false, plugins: [vue()], server: {middlewareMode: true}, appType: 'custom'})
try {
    const {default: Component} = await server.ssrLoadModule('/Modules/Trade/resources/js/PaymentsApp/PaymentsApp.vue')
    const calls = []
    const wire = {
        loadRows: async (...args) => { calls.push(['load', ...args]); return {rows, previous_count: 4} },
        exportPayments: async ids => { calls.push(['export', ids]) },
    }
    let state
    const setup = Component.setup
    Component.setup = (props, context) => (state = setup(props, context))
    const app = createSSRApp(Component, {wire, mingleData: {
        customers: [{id: 1, name: 'Jalil'}, {id: 2, name: 'Ozod'}], cashboxes: [], cashbox_categories: [],
        currencies: [{id: 1, name: 'сум'}, {id: 2, name: '$'}], base_currency_id: 1, today: '2026-11-14', urls: {create: '/create'}, can: {},
    }})
    app.use(PrimeVue).use(ToastService).directive('tooltip', Tooltip)
    const page = await renderToString(app)
    await state.loadRows()

    assert.ok(page.includes('Платежи') && page.includes('Создать платеж'))
    assert.deepEqual(calls[0], ['load', '2026-11-01', '2026-11-30'])
    assert.deepEqual(state.cards.value.map(card => [card.label, card.value, card.trend ?? null]), [
        ['Всего платежей', '5', 25],
        ['Сумма платежей (сум)', '5 000', null],
        ['Сумма платежей ($)', '15', null],
        ['Средний платеж', '32 500', null],
    ])
    assert.deepEqual(state.tabs.value.map(item => item.count), [5, 2, 1, 2])

    state.tab.value = 'debt'
    assert.deepEqual(state.filteredRows.value.map(item => item.id), [4, 5])
    assert.equal(state.cards.value[0].trend, null)
    assert.equal(state.canReset.value, true)
    state.resetFilters()
    assert.equal(state.tab.value, 'all')
    state.filters.customer_id = 2
    assert.deepEqual(state.filteredRows.value.map(item => item.id), [2])
    assert.equal(state.pageTotal.value, '1 000 сум')
    state.resetFilters()

    await state.exportRows([3, 1])
    assert.deepEqual(calls.at(-1), ['export', [3, 1]])
} finally {
    await server.close()
}
JS;

    $process = new Process(['node', '--input-type=module', '-e', $script], dirname(__DIR__, 2));
    $process->setTimeout(60);
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});
