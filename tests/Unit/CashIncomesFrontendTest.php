<?php

it('renders the cash incomes page with source tabs, trend and average income', function () {
    $process = runListPageFrontendScript(<<<'JS'
const currencies = [{id: 1, name: 'сум'}, {id: 2, name: '$'}]
const cashboxes = [{id: 1, name: 'Офис Накт', category_id: 10}, {id: 2, name: 'Aziz (Humo)', category_id: 20}]
const cashboxCategories = [{id: 10, name: 'Офисы'}, {id: 20, name: 'Карты'}]
const income = (key, type, values = {}) => ({key, source: key.split('-')[0], id: Number(key.split('-')[1]), number: key, type, date: '2026-11-13', time: '15:42', created_at: '2026-11-13T15:42:00+05:00', cashbox_id: 1, cashbox_name: 'Офис Накт', currency_id: 1, currency: 'сум', amount: 100000, note: null, url: null, trashed: false, can_update: false, can_delete: false, can_restore: false, can_force_delete: false, ...values})
const rows = [
    income('order_payments-1', 'sale', {amount: 600000, url: '/trade/orders/7'}),
    income('order_payments-2', 'sale', {amount: 400000}),
    income('order_payments-3', 'client_payment', {amount: 1085000, cashbox_id: 2, cashbox_name: 'Aziz (Humo)', date: '2026-11-12'}),
    income('incomes-4', 'other', {amount: 50, currency_id: 2, currency: '$', can_update: true, can_delete: true}),
    income('cashbox_transfers-5', 'transfer', {amount: 760000, date: '2026-10-21'}),
]
const previous = [{type: 'sale', cashbox_id: 1, currency_id: 1, amount: 1}, {type: 'other', cashbox_id: 1, currency_id: 1, amount: 1}, {type: 'other', cashbox_id: 1, currency_id: 1, amount: 1}, {type: 'other', cashbox_id: 1, currency_id: 1, amount: 1}]
const calls = []
const wire = {
    loadRows: async (...args) => { calls.push(['load', ...args]); return args[2] ? {rows: [{...rows[3], trashed: true, can_update: false, can_delete: false, can_restore: true}], previous: []} : {rows, previous} },
    exportIncomes: async (...args) => { calls.push(['export', ...args]) },
}
const {html, state} = await mount('/Modules/Cash/resources/js/IncomesApp/IncomesApp.vue', {
    mingleData: {cashboxes, cashbox_categories: cashboxCategories, currencies, base_currency_id: 1, usd_currency_id: 2, today: '2026-11-14', can: {create: true, delete_any: true}},
    wire,
})
for (const text of ['Приход кассы', 'Поступления денежных средств в кассу', 'Всего приходов', 'Сумма приходов (сум)', 'Сумма приходов ($)', 'Средний приход', 'Создать приход', 'Период', 'Категория кассы', 'Касса', 'Валюта', 'Корзина']) {
    assert.ok(html.includes(text), text)
}
assert.ok(!html.includes('Печать'))
assert.ok(!html.includes('lp-filter-type'), 'the source select is gone, the tabs filter by source')
assert.ok(html.indexOf('Категория кассы') < html.indexOf('lp-filter-cashbox"'), 'the cashbox category comes before the cashbox')

await state.loadRows()
assert.deepEqual(calls[0], ['load', '2026-11-01', '2026-11-30', false])
assert.deepEqual(state.tabs.value.map(tab => [tab.label, tab.count]), [
    ['Все приходы', 5], ['Продажи', 2], ['Оплата от клиентов', 1], ['Переводы между кассами', 1], ['Прочие', 1],
])
assert.deepEqual(state.totals.value, {count: 5, base: 2845000, usd: 50, average: 711250, money: '2 845 000 сум · 50 $'})
assert.equal(state.cards.value[0].trend, 25)

state.tab.value = 'sale'
assert.deepEqual(state.filteredRows.value.map(row => row.key), ['order_payments-1', 'order_payments-2'])
assert.equal(state.cards.value[0].trend, 100)
state.tab.value = 'all'
state.filters.cashbox_id = 2
assert.deepEqual(state.filteredRows.value.map(row => row.type), ['client_payment'])
assert.deepEqual(state.tabs.value.map(tab => tab.label), ['Все приходы', 'Оплата от клиентов'])
state.filters.cashbox_id = null
state.selectCashboxCategory(state.filters, 10, cashboxes)
assert.deepEqual(state.cashboxOptions.value, [{label: 'Офис Накт', value: 1}])
assert.deepEqual(state.filteredRows.value.map(row => row.cashbox_id), [1, 1, 1, 1])
state.filters.cashbox_id = 1
state.selectCashboxCategory(state.filters, 20, cashboxes)
assert.equal(state.filters.cashbox_id, null, 'a cashbox from another category is cleared')
assert.deepEqual(state.filteredRows.value.map(row => row.key), ['order_payments-3'])
state.selectCashboxCategory(state.filters, null, cashboxes)
assert.equal(state.cashboxOptions.value.length, 2)
state.filters.currency_id = 2
assert.deepEqual(state.filteredRows.value.map(row => row.key), ['incomes-4'])
assert.equal(state.totals.value.average, 0)
assert.equal(state.canReset.value, true)
state.resetFilters()
assert.equal(state.canReset.value, false)

state.dateOrder.value = 1
assert.equal(state.filteredRows.value[0].key, 'cashbox_transfers-5')
state.dateOrder.value = -1

state.selection.value = [rows[0], rows[3]]
assert.deepEqual(state.deletableIds.value, [4])
await state.exportRows(state.selection.value.map(row => row.key))
assert.deepEqual(calls.at(-1), ['export', ['order_payments-1', 'incomes-4'], false])

state.tab.value = 'other'
state.toggleTrash()
assert.equal(state.tab.value, 'all')
await state.loadRows()
assert.deepEqual(calls.at(-1), ['load', '2026-11-01', '2026-11-30', true])
assert.equal(state.cards.value[0].label, 'Удалено приходов')
assert.equal(state.cards.value[0].trend, null)
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});
