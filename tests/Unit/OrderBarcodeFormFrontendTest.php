<?php

use Symfony\Component\Process\Process;

it('builds the sale form summary and keeps the saved payload shape', function () {
    $script = <<<'JS'
import assert from 'node:assert/strict'
import path from 'node:path'
import {createServer} from 'vite'
import vue from '@vitejs/plugin-vue'
import {createSSRApp} from 'vue'
import {renderToString} from 'vue/server-renderer'
import PrimeVue from 'primevue/config'
import ToastService from 'primevue/toastservice'
import Tooltip from 'primevue/tooltip'

const server = await createServer({
    configFile: false,
    plugins: [vue()],
    resolve: {alias: {'@': path.resolve('resources')}},
    server: {middlewareMode: true},
    appType: 'custom',
})
try {
    const {default: Component} = await server.ssrLoadModule('/Modules/Trade/resources/js/OrderBarcodeApp/OrderBarcodeApp.vue')
    const saved = []
    const wire = {
        convertPrice: async price => price,
        scanBarcode: async () => ({found: false}),
        usdRate: async () => 12800,
        save: async data => { saved.push(data); return {success: true, redirect: true} },
    }
    const states = []
    const setup = Component.setup
    Component.setup = (props, context) => {
        const state = setup(props, context)
        state.addItem()
        Object.assign(state.items.value[0], {item_id: 1, category_id: 7, amount: 1000, barcodes: '4601234567890'})
        if (props.mingleData.copiedFromOrderId) {
            state.addPayment()
            state.addChange()
            state.payments.value[0].amount = 100000000.25
            state.changes.value[0].amount = 100000000.25
            state.changes.value[0].currency_id = 2
        }
        states.push(state)
        return state
    }
    const mingleData = extra => ({
        canCreateGood: true,
        categories: [{id: 7, name: 'KAIFA'}, {id: 8, name: 'EX'}],
        goods: [
            {id: 1, name: 'MA110U', category_id: 7, category_name: 'KAIFA', price: 1110000, currency_id: 1},
            {id: 2, name: 'MA310U', category_id: 7, category_name: 'KAIFA', price: 2900000, currency_id: 1},
            {id: 3, name: 'Пломба', category_id: null, price: 5000, currency_id: 1},
        ],
        warehouses: [{id: 1, name: 'Склад Офис Паст'}],
        currencies: [{id: 1, name: 'сум'}, {id: 2, name: '$'}],
        customers: [{id: 5, name: 'Jalil'}],
        cashboxes: [{id: 1, name: 'Накт Жаха', category_id: 3}],
        cashboxCategories: [{id: 3, name: 'Наличными'}],
        statuses: {1: 'Новый', 2: 'В обработке', 3: 'Завершен'},
        defaultWarehouseId: 1, defaultCurrencyId: 1, defaultCashboxId: 1, defaultDate: '2026-11-14',
        orderId: null, copiedFromOrderId: null, orderData: null, urls: {index: '/orders', receipt: null},
        ...extra,
    })
    const render = async data => {
        const app = createSSRApp(Component, {wire, mingleData: data})
        app.use(PrimeVue, {pt: {select: {label: ({props}) => ({'data-searchable': String(props.filter)})}}})
        app.use(ToastService).directive('tooltip', Tooltip)
        const html = await renderToString(app)
        return {html, state: states.at(-1)}
    }

    const {html, state} = await render(mingleData())
    assert.match(html, /aria-label="Категория для новых строк"[^>]*data-searchable="false"[^]*Сканировать/)
    const goodsTable = html.match(/<table\b[^>]*class="ob-table[^"]*"[^>]*>[\s\S]*?<\/table>/)[0]
    const cells = [...goodsTable.matchAll(/<td\b[^>]*>([\s\S]*?)<\/td>/g)].map(match => match[1])
    assert.match(goodsTable, /<tr\b[^>]*class="align-top"[^>]*>\s*<td\b/)
    assert.equal(cells.length, 8)
    assert.match(goodsTable, /<th\b[^>]*>Категория<\/th>\s*<th\b[^>]*>Товар<\/th>/)
    assert.doesNotMatch(cells[2], /\bpi-box\b/)
    assert.match(cells[1], /class="[^"]*\bob-text-select\b[^"]*"[^>]*>\s*<span\b[^>]*aria-label="Категория, строка 1"[^>]*data-searchable="false"/)
    assert.match(cells[2], /class="[^"]*\bob-text-select\b[^"]*"[^>]*>\s*<span\b[^>]*aria-label="Товар, строка 1"[^>]*data-searchable="true"/)
    assert.match(cells[1], />KAIFA</)
    assert.match(cells[2], />MA110U</)
    assert.match(cells[3], /4601234567890[^]*role="combobox"[^]*Склад Офис Паст/)
    assert.match(html, /--p-inputnumber-button-width:\s*1\.75rem[^>]*>\s*<input\b[^>]*aria-label="Количество, строка 1"/)
    assert.match(cells[4], /<input\b(?=[^>]*\bmin-w-20\b)(?=[^>]*value="1\s000")/)
    assert.ok(html.includes('Создать продажу') && html.includes('Итоги заказа') && html.includes('Сохранить продажу'))
    assert.equal(state.pageTitle, 'Создать продажу')
    assert.deepEqual(state.goodOptions(state.items.value[0]).map(option => option.value), [1, 2])
    assert.deepEqual([1, 2, 5, 11, 22].map(state.positionsLabel), ['1 позиция', '2 позиции', '5 позиций', '11 позиций', '22 позиции'])

    await state.onItemChange(state.items.value[0], {value: 2})
    state.items.value[0].amount = 3
    state.addItem()
    assert.deepEqual(state.goodOptions(state.items.value[1]).map(option => option.value), [1, 2, 3])
    await state.onItemChange(state.items.value[1], {value: 3})
    assert.deepEqual(state.items.value.map(item => [item.item_id, item.category_id, item.price, item.warehouse_id]), [[2, 7, 2900000, 1], [3, null, 5000, 1]])
    assert.equal(state.totalQuantity.value, 4)
    assert.equal(state.totalAmount.value, 8705000)
    state.items.value[0].barcodes = '111, 222 ,333'
    assert.deepEqual(state.barcodeList(state.items.value[0]), ['111', '222', '333'])

    state.addPayment()
    await new Promise(resolve => setTimeout(resolve, 0))
    assert.equal(state.payments.value[0].exchange_rate, 12800)
    state.payments.value[0].amount = 8000000
    state.form.value.customer_id = 5
    state.form.value.discount = 5000
    state.form.value.status = 3
    await state.save()
    assert.deepEqual(saved[0], {
        order_id: null, date: '2026-11-14', customer_id: 5, warehouse_id: 1, currency_id: 1, status: 3, discount: 5000, note: '',
        delivery_information: null,
        items: [
            {item_id: 2, amount: 3, price: 2900000, warehouse_id: 1, barcodes: '111, 222 ,333'},
            {item_id: 3, amount: 1, price: 5000, warehouse_id: 1, barcodes: ''},
        ],
        payments: [{date: '2026-11-14', amount: 8000000, currency_id: 1, cashbox_id: 1, exchange_rate: 12800}],
        changes: [],
    })

    state.toggleDelivery()
    assert.equal(state.hasDelivery.value, true)
    assert.ok(state.form.value.delivery_information.startsWith('Имя:'))

    const edit = await render(mingleData({orderId: 41, urls: {index: '/orders', receipt: '/orders/41/receipt'}}))
    assert.equal(edit.state.pageTitle, 'Продажа №41')
    assert.ok(edit.html.includes('Сохранить изменения') && edit.html.includes('/orders/41/receipt'))

    const copy = await render(mingleData({copiedFromOrderId: 40}))
    assert.equal(copy.state.pageTitle, 'Копия продажи №40')
    const moneyTables = [...copy.html.matchAll(/<table\b[^>]*class="ob-table[^"]*"[^>]*>([\s\S]*?)<\/table>/g)].slice(1)
    assert.equal(moneyTables.length, 2)
    for (const [index, [, table]] of moneyTables.entries()) {
        const title = ['Платежи', 'Сдача'][index]
        const cells = [...table.matchAll(/<td\b[^>]*>([\s\S]*?)<\/td>/g)].map(match => match[1])
        assert.match(cells[1], new RegExp(`ob-text-select[^]*${title}: касса, строка 1[^]*ob-cell-input[^]*${title}: дата, строка 1`))
        assert.match(cells[2], /<input\b(?=[^>]*role="spinbutton")(?=[^>]*\bmin-w-36\b)(?=[^>]*value="100\s000\s000,25")/)
        assert.doesNotMatch(cells[2], /ob-cell-input/)
        assert.match(cells[3], /ob-text-select/)
        if (index === 0) {
            assert.doesNotMatch(table, /Курс/)
        } else {
            assert.match(cells[3], /Сдача: валюта, строка 1[^]*Курс[^]*ob-cell-input[^]*role="spinbutton"/)
        }
        assert.match(cells[4], /ob-text-select/)
    }

    const order = copy.state
    order.defaultItemCategoryId.value = 8
    order.addItem()
    await order.processScan('new-barcode')
    order.defaultItemCategoryId.value = null
    order.addItem()
    assert.deepEqual(order.items.value.map(row => row.category_id), [7, 8, 8, null])
    assert.equal(order.items.value[2].barcodes, 'new-barcode')
} finally {
    await server.close()
}
JS;

    $process = new Process(['node', '--input-type=module', '-e', $script], dirname(__DIR__, 2));
    $process->setTimeout(60);
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});
