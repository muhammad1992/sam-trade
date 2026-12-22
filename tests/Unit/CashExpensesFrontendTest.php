<?php

it('renders the cash expenses page with category tabs, filters and the recycle bin', function () {
    $process = runListPageFrontendScript(<<<'JS'
const currencies = [{id: 1, name: 'сум'}, {id: 2, name: '$'}]
const cashboxes = [{id: 1, name: 'Офис Накт'}, {id: 2, name: 'Aziz (Humo)'}]
const categories = Array.from({length: 7}, (_, index) => ({id: index + 1, name: `Категория ${index + 1}`}))
let nextId = 1
const expense = (categoryId, values = {}) => {
    const id = nextId++
    return {key: String(id), id, number: `РК-0000${id}`, date: '2026-11-13', category_id: categoryId, category_name: categoryId ? `Категория ${categoryId}` : null, cashbox_id: 1, cashbox_name: 'Офис Накт', currency_id: 1, currency: 'сум', amount: 1000, note: null, attachments_count: 0, trashed: false, can_update: true, can_delete: true, can_restore: false, can_force_delete: false, ...values}
}
const rows = [
    ...[1, 1, 1, 1, 2, 2, 2, 3, 3, 4, 5].map(categoryId => expense(categoryId)),
    expense(6, {date: '2026-11-10', amount: 20831920, attachments_count: 4, note: 'Жахонгир сичкань нарадии'}),
    expense(7, {date: '2026-11-10', currency_id: 2, currency: '$', amount: 15.5, cashbox_id: 2, cashbox_name: 'Aziz (Humo)'}),
    expense(null, {date: '2026-11-12', amount: 5590000}),
]
const calls = []
const wire = {
    loadRows: async (...args) => { calls.push(['load', ...args]); return args[2] ? rows.slice(0, 1).map(row => ({...row, trashed: true, can_update: false, can_delete: false, can_restore: true, can_force_delete: true})) : rows },
    exportExpenses: async (...args) => { calls.push(['export', ...args]) },
    expenseAttachments: async id => [{id: 1, name: 'check.pdf', url: `https://s3.test/${id}`}],
}
const {html, state} = await mount('/Modules/Cash/resources/js/ExpensesApp/ExpensesApp.vue', {
    mingleData: {categories, cashboxes, currencies, base_currency_id: 1, usd_currency_id: 2, today: '2026-11-14', can: {create: true, delete_any: true}},
    wire,
})
for (const text of ['Расход', 'Всего расходов', 'Сумма расходов (сум)', 'Сумма расходов ($)', 'Категорий', 'Расход по разнице', 'Создать расход', 'Период', 'Категория', 'Касса', 'Валюта', 'Сбросить', 'Корзина']) {
    assert.ok(html.includes(text), text)
}
assert.ok(!html.includes('Печать'))

await state.loadRows()
assert.deepEqual(calls[0], ['load', '2026-11-01', '2026-11-30', false])
assert.deepEqual(state.tabs.value.map(tab => [tab.label, tab.count]), [
    ['Все расходы', 14], ['Категория 1', 4], ['Категория 2', 3], ['Категория 3', 2], ['Без категории', 1], ['Категория 4', 1], ['Прочие', 3],
])
state.tab.value = 'other'
assert.deepEqual(state.filteredRows.value.map(row => row.category_id), [5, 6, 7])
assert.deepEqual(state.totals.value, {count: 3, base: 20832920, usd: 15.5, categories: 3, money: '20 832 920 сум · 15,5 $'})
state.tab.value = 0
assert.deepEqual(state.filteredRows.value.map(row => row.amount), [5590000])

state.tab.value = 3
state.filters.category_id = 2
await nextTick()
assert.equal(state.activeTab.value, 'all', 'a tab that disappeared falls back to all expenses')
assert.equal(state.filteredRows.value.length, 3)
state.filters.category_id = null
state.filters.cashbox_id = 2
assert.deepEqual(state.filteredRows.value.map(row => row.currency), ['$'])
assert.equal(state.canReset.value, true)
state.resetFilters()
assert.equal(state.canReset.value, false)

state.dateOrder.value = 1
assert.equal(state.filteredRows.value[0].date, '2026-11-10')
state.dateOrder.value = -1

await state.openFiles(rows[11])
assert.deepEqual(state.files.value.map(file => file.name), ['check.pdf'])

state.trashed.value = true
await state.loadRows()
assert.deepEqual(calls.at(-1), ['load', '2026-11-01', '2026-11-30', true])
assert.equal(state.rows.value[0].can_restore, true)
await state.exportRows([1])
assert.deepEqual(calls.at(-1), ['export', [1], true])
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});

it('shows device return refunds under their own tab and exports them by key', function () {
    $process = runListPageFrontendScript(<<<'JS'
const currencies = [{id: 1, name: 'сум'}]
const base = {date: '2026-12-21', cashbox_id: 1, cashbox_name: 'Офис Накт', currency_id: 1, currency: 'сум', note: null, attachments_count: 0, trashed: false, can_update: false, can_delete: false, can_restore: false, can_force_delete: false, url: null}
const rows = [
    {...base, key: 'device_return_payments-7', source: 'device_return_payments', id: 7, number: 'ВЗ-00003', category_id: null, category_name: 'Возврат покупателю', amount: 950000, note: 'Возврат от Salim', url: '/trade/device-returns/3'},
    {...base, key: '7', source: 'expenses', id: 7, number: 'РК-00007', category_id: 1, category_name: 'Категория 1', amount: 120000, can_update: true, can_delete: true},
    {...base, key: '8', source: 'expenses', id: 8, number: 'РК-00008', category_id: null, category_name: null, amount: 1000, can_delete: true},
]
const calls = []
const wire = {
    loadRows: async () => rows,
    exportExpenses: async (...args) => { calls.push(['export', ...args]) },
    expenseAttachments: async () => [],
}
const {state} = await mount('/Modules/Cash/resources/js/ExpensesApp/ExpensesApp.vue', {
    mingleData: {categories: [{id: 1, name: 'Категория 1'}], cashboxes: [{id: 1, name: 'Офис Накт'}], currencies, base_currency_id: 1, usd_currency_id: 2, today: '2026-12-21', can: {create: true, delete_any: true}},
    wire,
})
await state.loadRows()
assert.deepEqual(state.tabs.value.map(tab => [tab.label, tab.count]), [
    ['Все расходы', 3], ['Без категории', 1], ['Возврат покупателю', 1], ['Категория 1', 1],
])
assert.deepEqual(state.categoryOptions.value.map(option => option.name), ['Категория 1', 'Без категории', 'Возврат покупателю'])
assert.deepEqual(state.categoryBadge(rows[0]), {label: 'Возврат покупателю', icon: 'pi-replay', tone: 'lp-badge-danger'})
state.tab.value = 0
assert.deepEqual(state.filteredRows.value.map(row => row.key), ['8'], 'refunds are not «Без категории»')
state.tab.value = 'all'
state.filters.category_id = 'device_returns'
assert.deepEqual(state.filteredRows.value.map(row => row.cashbox_name), ['Офис Накт'])
assert.equal(state.totals.value.base, 950000)
state.filters.category_id = null
state.selection.value = rows
assert.deepEqual(state.deletableIds.value, [7, 8], 'refunds are never deleted from here')
await state.exportRows(state.filteredRows.value.map(row => row.key))
assert.deepEqual(calls.at(-1), ['export', ['device_return_payments-7', '7', '8'], false])
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});

it('groups cash movements by date with totals in every currency', function () {
    $process = runListPageFrontendScript(<<<'JS'
const currencies = [{id: 1, name: 'сум'}, {id: 2, name: '$'}]
const row = (id, date, amount, currencyId = 1) => ({key: String(id), id, number: `ПК-${id}`, date, time: '15:42', amount, currency_id: currencyId, currency: currencyId === 1 ? 'сум' : '$', cashbox_name: 'Офис Накт', note: null, attachments_count: id === 1 ? 2 : 0})
const rows = [row(1, '2026-11-13', 50000, 2), row(2, '2026-11-13', 1085000), row(3, '2026-10-21', 760000)]
const {html} = await mount('/Modules/Cash/resources/js/shared/CashMovementTable.vue', {
    rows, groupSource: rows, currencies, baseCurrencyId: 1, nouns: ['приход', 'прихода', 'приходов'], showTime: true, cashboxFirst: true, showAttachments: true,
    badge: () => ({label: 'Продажи', icon: 'pi-shopping-cart', tone: 'lp-badge-success'}),
})
for (const text of ['13.11.2026', '(2 прихода)', 'Итого: 1 085 000 сум · 50 000 $', '21.10.2026', '(1 приход)', 'Итого: 760 000 сум', '13.11.2026 15:42', 'Продажи', 'Файлы']) {
    assert.ok(html.includes(text), text)
}
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});
