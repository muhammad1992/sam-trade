<?php

use Symfony\Component\Process\Process;

it('filters, totals and prints the payments list', function () {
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
import {amountsByCurrency, averageBaseAmount, filterPayments, orderOptions, paymentTabCounts} from './Modules/Trade/resources/js/PaymentsApp/payments.js'
import {printableTableHtml} from './Modules/Trade/resources/js/shared/printTable.js'

const row = (id, kind, extra = {}) => ({
    key: String(id), id, date: '2026-11-10', customer_id: 1, customer_name: 'Jalil', order_id: kind === 'order' ? 100 + id : null,
    kind, amount: 1000, amount_uzs: 1000, currency_id: 1, currency: 'сум', cashbox_id: 5, cashbox_name: 'Офис',
    cashbox_category_id: 3, note: null, view_url: '#', can_update: true, can_delete: true, ...extra,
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

const server = await createServer({configFile: false, plugins: [vue()], resolve: {alias: {'@': resolve('resources')}}, server: {middlewareMode: true}, appType: 'custom'})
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
        currencies: [{id: 1, name: 'сум'}, {id: 2, name: '$'}], base_currency_id: 1, today: '2026-11-14', can: {create: true},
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

it('validates and creates a payment in the dialog', function () {
    $script = <<<'JS'
import assert from 'node:assert/strict'
import {resolve} from 'node:path'
import {createServer} from 'vite'
import vue from '@vitejs/plugin-vue'
import {createSSRApp} from 'vue'
import {renderToString} from 'vue/server-renderer'
import PrimeVue from 'primevue/config'
import ToastService from 'primevue/toastservice'

const server = await createServer({configFile: false, plugins: [vue()], resolve: {alias: {'@': resolve('resources')}}, server: {middlewareMode: true}, appType: 'custom'})
try {
    const {default: Component} = await server.ssrLoadModule('/Modules/Trade/resources/js/PaymentsApp/PaymentFormDialog.vue')
    const calls = []
    let result = {success: false, message: 'Заказ не найден у выбранного клиента.', errors: {order_id: ['Заказ не найден у выбранного клиента.']}}
    const wire = {
        usdRate: async date => { calls.push(['rate', date]); return date === '2026-11-10' ? 12700 : 12850 },
        customerOrders: async id => { calls.push(['orders', id]); return [{id: 40, label: 'Заказ #40', debt: 1500, currency_id: 2, currency: '$'}] },
        savePayment: async data => { calls.push(['save', data]); return result },
    }
    let state
    const setup = Component.setup
    Component.setup = (props, context) => (state = setup(props, context))
    const emitted = []
    const app = createSSRApp(Component, {
        visible: false, wire, today: '2026-11-14', baseCurrencyId: 1,
        customers: [{id: 5, name: 'Jalil'}],
        cashboxes: [{id: 1, name: 'Накт Жаха', category_id: 3}, {id: 7, name: 'Агро Банк', category_id: 1}, {id: 9, name: 'Старая', category_id: null}],
        cashboxCategories: [{id: 1, name: 'Банк'}, {id: 2, name: 'Карта'}, {id: 3, name: 'Наличными'}],
        currencies: [{id: 1, name: 'сум'}, {id: 2, name: '$'}],
        'onUpdate:visible': value => emitted.push(['visible', value]),
        onSaved: message => emitted.push(['saved', message]),
    })
    app.use(PrimeVue).use(ToastService)
    await renderToString(app)

    await state.open()
    assert.deepEqual(calls.at(-1), ['rate', '2026-11-14'])
    assert.equal(state.form.value.exchange_rate, 12850)
    assert.deepEqual(state.cashboxGroups.value.map(group => [group.label, group.icon, group.items.map(item => item.value)]), [
        ['Банк', 'pi-building-columns', [7]],
        ['Наличными', 'pi-money-bill', [1]],
        ['Без категории', 'pi-wallet', [9]],
    ])

    await state.save()
    assert.equal(calls.filter(call => call[0] === 'save').length, 0)
    assert.deepEqual(Object.keys(state.errors.value).sort(), ['amount', 'cashbox_id', 'customer_id'])

    await state.changeCustomer(5)
    assert.deepEqual(calls.at(-1), ['orders', 5])
    state.changeOrder(40)
    assert.equal(state.selectedOrder.value.debt, 1500)
    assert.equal(state.form.value.currency_id, 2)
    await state.changeDate(new Date(2026, 10, 10))
    assert.equal(state.form.value.exchange_rate, 12700)
    state.form.value.amount = 1500
    state.form.value.cashbox_id = 7
    state.form.value.note = '  Перевод  '

    await state.save()
    assert.deepEqual(calls.at(-1), ['save', {id: null, customer_id: 5, order_id: 40, date: '2026-11-10', amount: 1500, currency_id: 2, cashbox_id: 7, exchange_rate: 12700, note: 'Перевод'}])
    assert.equal(state.errors.value.order_id, 'Заказ не найден у выбранного клиента.')
    assert.deepEqual(emitted, [])

    result = {success: true, message: 'Платеж №7 создан'}
    await state.save()
    assert.deepEqual(emitted, [['saved', 'Платеж №7 создан'], ['visible', false]])

    await state.changeCustomer(null)
    assert.equal(state.form.value.order_id, null)
    assert.deepEqual(state.orders.value, [])

    const editApp = createSSRApp(Component, {
        visible: false, wire, today: '2026-11-14', baseCurrencyId: 1, customers: [{id: 5, name: 'Jalil'}],
        cashboxes: [{id: 7, name: 'Агро Банк', category_id: 1}], cashboxCategories: [{id: 1, name: 'Банк'}], currencies: [{id: 1, name: 'сум'}, {id: 2, name: '$'}],
        payment: {id: 31, customer_id: 5, order_id: 40, date: '2026-11-03', amount: 800, currency_id: 2, cashbox_id: 7, exchange_rate: 12100, note: 'Старый'},
    })
    editApp.use(PrimeVue).use(ToastService)
    const editHtml = await renderToString(editApp)
    const rateCalls = calls.filter(call => call[0] === 'rate').length
    await state.open()
    assert.equal(state.isEdit.value, true)
    assert.equal(calls.filter(call => call[0] === 'rate').length, rateCalls)
    assert.deepEqual(calls.at(-1), ['orders', 5])
    assert.deepEqual({...state.form.value, date: undefined}, {customer_id: 5, order_id: 40, date: undefined, amount: 800, currency_id: 2, cashbox_id: 7, exchange_rate: 12100, note: 'Старый'})
    assert.equal(state.selectedOrder.value.id, 40)
    state.form.value.amount = 900
    await state.save()
    assert.deepEqual(calls.at(-1), ['save', {id: 31, customer_id: 5, order_id: 40, date: '2026-11-03', amount: 900, currency_id: 2, cashbox_id: 7, exchange_rate: 12100, note: 'Старый'}])
} finally {
    await server.close()
}
JS;

    $process = new Process(['node', '--input-type=module', '-e', $script], dirname(__DIR__, 2));
    $process->setTimeout(60);
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});
