<?php

const INVENTORY_OPTIONS = <<<'JS'
const categories = [{id: 1, name: 'KAIFA'}, {id: 2, name: 'Parts'}]
const warehouses = [{id: 10, name: 'Склад Офис Паст'}, {id: 20, name: 'Склад Офис Боло'}]
const goods = [{id: 100, name: 'MA110P', category_id: 1}, {id: 200, name: 'MA309P', category_id: 1}, {id: 300, name: 'Болт', category_id: 2}]
const currencies = [{id: 1, name: 'сум'}, {id: 2, name: '$'}]
JS;

it('formats totals and keeps product filters inside the chosen category', function () {
    $process = runListPageFrontendScript(INVENTORY_OPTIONS.PHP_EOL.<<<'JS'
const format = await server.ssrLoadModule('/resources/js/shared/listPage/format.js')
assert.equal(format.plural(1, 'коробка', 'коробки', 'коробок'), 'коробка')
assert.equal(format.plural(3, 'коробка', 'коробки', 'коробок'), 'коробки')
assert.equal(format.plural(12, 'коробка', 'коробки', 'коробок'), 'коробок')
assert.equal(format.formatMoneyTotals({2: 12.5, 1: 1248750000}, currencies, 1), '1 248 750 000 сум · 12,5 $')
assert.equal(format.formatMoneyTotals({}, currencies, 1), '0 сум')
assert.equal(format.percentChange(92, 100), -8)
assert.equal(format.percentChange(5, 0), null)
assert.equal(format.addDays('2026-03-01', -1), '2026-02-28')
assert.deepEqual(format.monthRange('2026-11-14').map(format.toDateKey), ['2026-11-01', '2026-11-30'])

const {useProductFilters} = await server.ssrLoadModule('/Modules/Inventory/resources/js/shared/useProductFilters.js')
const scope = effectScope()
const filters = scope.run(() => useProductFilters(goods, {item_id: 200, warehouse_id: 10}))
assert.equal(filters.filters.category_id, 1)
assert.deepEqual(filters.itemOptions.value.map(good => good.id), [100, 200])
assert.ok(filters.matches({category_id: 1, item_id: 200, warehouse_id: 10}))
assert.ok(!filters.matches({category_id: 1, item_id: 200, warehouse_id: 20}))
filters.filters.category_id = 2
await nextTick()
assert.equal(filters.filters.item_id, null)
assert.deepEqual(filters.itemOptions.value.map(good => good.id), [300])
filters.reset()
assert.equal(filters.hasFilters.value, false)
assert.equal(filters.itemOptions.value.length, 3)
scope.stop()
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});

it('renders the stock page and filters it by availability, product and sorting', function () {
    $process = runListPageFrontendScript(INVENTORY_OPTIONS.PHP_EOL.<<<'JS'
const row = (key, values) => ({key, warehouse_id: 10, warehouse_name: 'Склад Офис Паст', category_id: 1, category_name: 'KAIFA', units_per_package: 10, min_stock: 5, package_breakdown: null, ...values})
const rows = [
    row('10-100', {item_id: 100, item_name: 'MA110P', amount: 127, status: 'in_stock', package_breakdown: '12 коробок + 7 шт'}),
    row('10-200', {item_id: 200, item_name: 'MA309P', amount: 3, status: 'low'}),
    row('20-200', {item_id: 200, item_name: 'MA309P', amount: 0, status: 'out', warehouse_id: 20, warehouse_name: 'Склад Офис Боло'}),
    row('10-300', {item_id: 300, item_name: 'Болт', amount: 40, status: 'in_stock', category_id: 2, category_name: 'Parts', min_stock: null}),
]
let exported
const {html, state} = await mount('/Modules/Inventory/resources/js/WarehouseBalancesApp/WarehouseBalancesApp.vue', {
    mingleData: {rows, categories, warehouses, goods, urls: {receipts: '/trade/receipts', outflows: '/trade/out-flows'}},
    wire: {exportBalances: async keys => { exported = keys }},
})
assert.equal((html.match(/<article\b/g) || []).length, 4)
for (const text of ['Остаток на складах', 'Всего позиций', 'Общее количество', 'Нехватка (мин. остаток)', 'Пересчитать остатки', 'Экспорт в Excel', 'В наличии', 'Заканчивается', 'Нет в наличии', '12 коробок + 7 шт', 'Наличие']) {
    assert.ok(html.includes(text), text)
}
assert.ok(!html.includes('Печать'))
assert.deepEqual(state.tabs.value.map(tab => tab.count), [4, 2, 1, 1])
assert.deepEqual(state.totals.value, {positions: 4, amount: 170, warehouses: 2, shortage: 2})
state.availability.value = 'low'
assert.deepEqual(state.filteredRows.value.map(row => row.key), ['10-200'])
state.availability.value = 'all'
state.filters.item_id = 200
assert.deepEqual(state.filteredRows.value.map(row => row.key), ['10-200', '20-200'])
assert.deepEqual(state.totals.value, {positions: 2, amount: 3, warehouses: 2, shortage: 2})
assert.equal(state.canReset.value, true)
state.resetFilters()
state.onSort({sortField: 'amount', sortOrder: -1})
assert.deepEqual(state.filteredRows.value.map(row => row.key), ['10-100', '10-300', '10-200', '20-200'])
state.onSort({sortField: 'status', sortOrder: 1})
assert.deepEqual(state.filteredRows.value.map(row => row.status), ['in_stock', 'in_stock', 'low', 'out'])
assert.equal(state.movementUrl('/trade/receipts', rows[0]), '/trade/receipts?item=100&warehouse=10')
assert.equal(state.movementUrl(null, rows[0]), null)
await state.exportRows(state.filteredRows.value.map(row => row.key))
assert.deepEqual(exported, ['10-100', '10-300', '10-200', '20-200'])
assert.equal(state.exporting.value, false)
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});

it('loads receipts for the period and splits them into quick tabs with box and money totals', function () {
    $process = runListPageFrontendScript(INVENTORY_OPTIONS.PHP_EOL.<<<'JS'
const row = (id, values) => ({key: String(id), id, number: `ПР-${String(id).padStart(5, '0')}`, warehouse_id: 10, warehouse_name: 'Склад Офис Паст', category_id: 1, category_name: 'KAIFA', item_id: 100, item_name: 'MA110P', currency_id: 1, currency: 'сум', note: null, edit_url: null, can_delete: true, ...values})
const rows = [
    row(3, {date: '2026-11-14', amount: 312, boxes: 31, price: 2350000, total: 733200000}),
    row(2, {date: '2026-11-10', amount: 25, boxes: 2, price: 1260000, total: 31500000, warehouse_id: 20}),
    row(1, {date: '2026-11-01', amount: 4, boxes: 0, price: 25, total: 100, currency_id: 2, currency: '$', item_id: 300, category_id: 2}),
]
const calls = []
const {html, state} = await mount('/Modules/Inventory/resources/js/ReceiptsApp/ReceiptsApp.vue', {
    mingleData: {categories, warehouses, goods, currencies, base_currency_id: 1, today: '2026-11-14', initial_filters: {}, urls: {batch: '/trade/receipts/batch'}, can: {create: true, merge: true, delete_any: true}},
    wire: {
        loadRows: async (from, to) => { calls.push([from, to]); return rows },
        exportReceipts: async ids => { calls.push(['export', ids]) },
        $parent: {mountAction: (name, args) => calls.push(['action', name, args])},
    },
})
for (const text of ['Приход', 'Поступление товаров на склады', 'Всего приходов', 'В коробках', 'На сумму', 'Создать приход', 'Партийный приход', 'Все приходы', 'Сегодня', 'За неделю', 'Период', 'Сбросить']) {
    assert.ok(html.includes(text), text)
}
assert.ok(!html.includes('Печать'))
await state.loadRows()
assert.deepEqual(calls.shift(), ['2026-11-01', '2026-11-30'])
assert.deepEqual(state.tabs.value.map(tab => tab.count), [3, 1, 2, 3])
assert.deepEqual({count: state.totals.value.count, amount: state.totals.value.amount, boxes: state.totals.value.boxes}, {count: 3, amount: 341, boxes: 33})
assert.equal(state.totals.value.money, '764 700 000 сум · 100 $')
state.tab.value = 'week'
assert.deepEqual(state.filteredRows.value.map(row => row.id), [3, 2])
state.tab.value = 'all'
state.dateOrder.value = 1
assert.deepEqual(state.filteredRows.value.map(row => row.id), [1, 2, 3])
state.filters.warehouse_id = 20
assert.deepEqual(state.filteredRows.value.map(row => row.id), [2])
assert.equal(state.canReset.value, true)
state.resetFilters()
assert.equal(state.canReset.value, false)
await state.exportRows([3, 1])
assert.deepEqual(calls.shift(), ['export', [3, 1]])
state.selection.value = [rows[0], rows[1]]
assert.deepEqual(state.selectedIds.value, [3, 2])
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});

it('splits outflows into sales and write-offs with trends against the previous period', function () {
    $process = runListPageFrontendScript(INVENTORY_OPTIONS.PHP_EOL.<<<'JS'
const row = (type, id, values) => ({key: `${type}-${id}`, type, id, number: `${type === 'sale' ? 'ЗК' : 'РС'}-${id}`, warehouse_id: 10, warehouse_name: 'Склад Офис Паст', category_id: 1, category_name: 'KAIFA', item_id: 100, item_name: 'MA110P', currency_id: 1, currency: 'сум', note: null, view_url: null, can_update: type === 'writeoff', can_delete: type === 'writeoff', ...values})
const rows = [
    row('sale', 7, {date: '2026-11-14', amount: 10, price: 2850000, total: 28500000, view_url: '/trade/orders/5'}),
    row('writeoff', 3, {date: '2026-11-12', amount: 12, price: 462500, total: 5550000}),
    row('sale', 6, {date: '2026-11-12', amount: 4, price: 3250000, total: 13000000, warehouse_id: 20}),
]
const previous = [
    {type: 'sale', warehouse_id: 10, item_id: 100, category_id: 1, amount: 20},
    {type: 'sale', warehouse_id: 10, item_id: 100, category_id: 1, amount: 7},
    {type: 'writeoff', warehouse_id: 10, item_id: 100, category_id: 1, amount: 1},
    {type: 'writeoff', warehouse_id: 10, item_id: 300, category_id: 2, amount: 1},
]
const {html, state} = await mount('/Modules/Inventory/resources/js/OutflowsApp/OutflowsApp.vue', {
    mingleData: {categories, warehouses, goods, currencies, base_currency_id: 1, today: '2026-11-14', initial_filters: {item_id: 100}, can: {create: true, delete_any: true}},
    wire: {loadRows: async () => ({rows, previous})},
})
for (const text of ['Расход', 'Выдача товаров со склада', 'Всего расходов', 'Средняя позиция', 'Создать расход', 'Все расходы', 'Продажи', 'Списания']) {
    assert.ok(html.includes(text), text)
}
assert.ok(!html.includes('Прочие') && !html.includes('Печать'))
assert.equal(state.filters.item_id, 100)
assert.equal(state.filters.category_id, 1)
await state.loadRows()
assert.deepEqual(state.tabs.value.map(tab => tab.count), [3, 2, 1])
assert.deepEqual(state.cards.value.map(card => card.value), ['3', '26', '47 050 000 сум', '9'])
assert.deepEqual(state.cards.value.map(card => card.trend ?? null), [0, -7, null, null])
state.tab.value = 'writeoff'
assert.deepEqual(state.filteredRows.value.map(row => row.key), ['writeoff-3'])
assert.deepEqual(state.cards.value.map(card => card.trend ?? null), [0, 1100, null, null])
state.tab.value = 'all'
state.selection.value = [rows[0], rows[1]]
assert.deepEqual(state.selectedWriteoffIds.value, [3])
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});

it('groups movement rows by date with totals for the whole day', function () {
    $process = runListPageFrontendScript(INVENTORY_OPTIONS.PHP_EOL.<<<'JS'
const row = (id, date, values) => ({key: String(id), id, number: `ПР-0000${id}`, date, warehouse_name: 'Склад Офис Паст', category_name: 'KAIFA', item_name: 'MA110P', amount: 10, boxes: 1, package_breakdown: '1 коробка', price: 100, total: 1000, currency_id: 1, currency: 'сум', note: 'Партия № KA-202', ...values})
const rows = [row(1, '2026-11-12'), row(2, '2026-11-12', {amount: 5, boxes: 0, total: 50, currency_id: 2, currency: '$', price: 10}), row(3, '2026-11-06')]
const {html} = await mount('/Modules/Inventory/resources/js/shared/MovementTable.vue', {rows: rows.slice(0, 1), groupSource: rows, currencies, baseCurrencyId: 1, showBoxes: true})
assert.ok(html.includes('12.11.2026'))
assert.ok(html.includes('(2 позиции)'))
assert.ok(html.includes('Итого: 15 шт'))
assert.ok(html.includes('| 1 коробка'))
assert.ok(html.includes('1 000 сум · 50 $'))
assert.ok(html.includes('ПР-00001'))
assert.ok(html.includes('title="Партия № KA-202"'))
assert.ok(!html.includes('ПР-00003'))
assert.ok(!html.includes('Тип'))
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});

it('collects scanned devices and confirms goods without a factory number before saving', function () {
    $process = runListPageFrontendScript(INVENTORY_OPTIONS.PHP_EOL.<<<'JS'
const device = (id, item_id, values = {}) => ({id, barcode: `02${id}`, item_id, defective: false, affects_stock: true, ...values})
const scans = {
    A: {devices: [device(1, 100)], rejected: []},
    B: {devices: [device(2, 200), device(3, 100, {defective: true, affects_stock: false})], rejected: [{barcode: '029', reason: 'статус «Продано»'}]},
}
const saved = []
const wire = {
    scanWriteoff: async code => scans[code],
    saveWriteoff: async data => { saved.push(data); return {success: true, message: 'ok'} },
    writeoffDevices: async () => [device(1, 100), device(4, 100)],
}
const path = '/Modules/Inventory/resources/js/OutflowsApp/WriteoffDialog.vue'
const options = {wire, categories, goods, warehouses, today: '2026-11-14', visible: true}
const {state} = await mount(path, options)

state.code.value = 'A'
const first = state.scan()
state.code.value = 'B'
await Promise.all([first, state.scan()])
assert.deepEqual(state.groups.value.map(group => [group.name, group.category, group.devices.length, group.statusOnly]), [['MA110P', 'KAIFA', 2, 1], ['MA309P', 'KAIFA', 1, 0]])
assert.equal(state.stockTotal.value, 2)
assert.deepEqual(state.rejected.value, [{barcode: '029', reason: 'статус «Продано»'}])
state.code.value = 'A'
await state.scan()
assert.deepEqual(state.rejected.value, [{barcode: '021', reason: 'уже в списке'}])
assert.equal(state.devices.value.length, 3)

state.submit()
assert.equal(state.errors.value.warehouse, 'Выберите склад.')
state.warehouseId.value = 10
await state.submit(true)
assert.deepEqual(saved.pop(), {id: null, date: '2026-11-14', warehouse_id: 10, note: null, device_ids: [1, 2, 3], items: [], confirmed_without_serial: false})
assert.equal(state.devices.value.length, 0)
assert.equal(state.warehouseId.value, 10)

state.manualRows.value.push(state.newRow({item_id: 300, amount: 4}))
state.submit(true)
assert.equal(state.confirming.value, true)
assert.equal(saved.length, 0)
await state.save()
assert.deepEqual(saved.pop().items, [{item_id: 300, amount: 4}])
assert.equal(state.confirming.value, false)

const row = {id: 7, number: 'РС-00007', date: '2026-11-12', warehouse_id: 20, item_id: 100, category_id: 1, amount: 2, note: 'x', devices_count: 2}
const {state: edit} = await mount(path, {...options, row})
await edit.loadDevices()
edit.removeDevice(4)
edit.code.value = '024'
await edit.scan()
assert.deepEqual(edit.devices.value.map(item => item.id), [1, 4])
edit.code.value = 'B'
await edit.scan()
assert.deepEqual(edit.rejected.value.map(item => item.barcode), ['029', '022'])

const {state: quantity} = await mount(path, {...options, row: {...row, devices_count: 0}})
assert.equal(quantity.canScan.value, false)
assert.deepEqual([quantity.manualRows.value[0].item_id, quantity.manualRows.value[0].amount], [100, 2])
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});
