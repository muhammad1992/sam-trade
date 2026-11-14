<?php

it('renders the goods page and filters it by category tabs, availability, status and search', function () {
    $process = runListPageFrontendScript(<<<'JS'
const categories = [{id: 1, name: 'Счётчик'}, {id: 2, name: 'Концентратор'}, {id: 3, name: 'Пустая'}]
const currencies = [{id: 1, name: 'сум'}, {id: 2, name: '$'}]
const row = (id, values) => ({id, description: null, category_id: 1, category_name: 'Счётчик', currency_id: 1, currency: 'сум', cost: 1000, price: 1200, status: true, units_per_package: 10, min_stock: 5, boxes: null, package_breakdown: null, warehouses: [], can_update: true, can_delete: true, ...values})
const rows = [
    row(1, {name: '1-фазный MA110P', description: 'PLC, P Link', stock: 12, boxes: 1, package_breakdown: '1 коробка + 2 шт', availability: 'in_stock'}),
    row(36, {name: 'MA110U-GPRS', stock: 5, availability: 'low', status: false}),
    row(41, {name: 'AJ-102', category_id: 2, category_name: 'Концентратор', currency_id: 2, currency: '$', price: 40, stock: 0, availability: 'out'}),
    row(50, {name: 'Кабель', category_id: null, category_name: null, stock: 300, min_stock: null, availability: 'in_stock'}),
]
const calls = []
let failToggle = false
const {html, state} = await mount('/Modules/Trade/resources/js/GoodsApp/GoodsApp.vue', {
    mingleData: {rows, categories, currencies, base_currency_id: 1, urls: {receipts: '/trade/receipts', outflows: null}, can: {create: true, delete_any: true}},
    wire: {
        toggleStatus: async (id, status) => { calls.push(['toggle', id, status]); if (failToggle) throw new Error('Test failure'); return status },
        exportGoods: async ids => { calls.push(['export', ids]) },
    },
})
assert.equal((html.match(/<article\b/g) || []).length, 4)
for (const text of ['Товары', 'Справочник товаров, цен и остатков', 'Всего товаров', 'В наличии', 'Заканчиваются', 'Нет в наличии', 'Создать товар', 'Экспорт', 'Сбросить', 'Активность', 'Наличие', '1-фазный MA110P', 'Показано']) {
    assert.ok(html.includes(text), text)
}
assert.ok(!html.includes('Печать'))
assert.deepEqual(state.tabs.value.map(tab => [tab.label, tab.count]), [['Все товары', 4], ['Счётчик', 2], ['Концентратор', 1], ['Без категории', 1]])
assert.deepEqual(state.totals.value, {goods: 4, stock: 317, low: 1, out: 1})

state.filters.category_id = 1
assert.deepEqual(state.filteredRows.value.map(row => row.id), [1, 36])
state.filters.category_id = 0
assert.deepEqual(state.filteredRows.value.map(row => row.id), [50])
state.filters.category_id = null

state.filters.availability = 'low'
assert.deepEqual(state.filteredRows.value.map(row => row.id), [36])
assert.deepEqual(state.tabs.value.map(tab => tab.label), ['Все товары', 'Счётчик'])
state.filters.availability = 'all'
state.filters.status = 'active'
assert.deepEqual(state.filteredRows.value.map(row => row.id), [1, 41, 50])
state.filters.status = 'all'
state.filters.currency_id = 2
assert.deepEqual(state.filteredRows.value.map(row => row.id), [41])
state.filters.currency_id = null

state.search.value = ' p link '
assert.deepEqual(state.filteredRows.value.map(row => row.id), [1])
state.search.value = '41'
assert.deepEqual(state.filteredRows.value.map(row => row.id), [41])
assert.equal(state.canReset.value, true)
state.resetFilters()
assert.equal(state.canReset.value, false)
assert.equal(state.filteredRows.value.length, 4)

state.onSort({sortField: 'stock', sortOrder: -1})
assert.deepEqual(state.filteredRows.value.map(row => row.id), [50, 1, 36, 41])
state.onSort({sortField: 'name', sortOrder: 1})
assert.deepEqual(state.filteredRows.value.map(row => row.name), ['1-фазный MA110P', 'Кабель', 'AJ-102', 'MA110U-GPRS'])

await state.toggleStatus(state.rows.value[1], true)
assert.equal(state.rows.value[1].status, true)
failToggle = true
await state.toggleStatus(state.rows.value[1], false)
assert.equal(state.rows.value[1].status, true)
assert.deepEqual(calls, [['toggle', 36, true], ['toggle', 36, false]])

assert.equal(state.movementUrl('/trade/receipts', rows[0]), '/trade/receipts?item=1')
assert.equal(state.movementUrl(null, rows[0]), null)
await state.exportRows([41, 1])
assert.deepEqual(calls.at(-1), ['export', [41, 1]])
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});
