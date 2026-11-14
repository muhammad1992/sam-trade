<?php

it('builds the order history and payment amounts', function () {
    $process = runListPageFrontendScript(<<<'JS'
const {formatDateTime, historyEvents, signedAmount} = await server.ssrLoadModule('/Modules/Trade/resources/js/OrderViewApp/orderView.js')

assert.equal(formatDateTime('2026-11-13 14:25'), '13.11.2026 14:25')
assert.equal(formatDateTime('2026-11-13'), '13.11.2026')
assert.equal(formatDateTime(null), '—')
assert.equal(signedAmount({kind: 'change', amount: 50}), -50)
assert.equal(signedAmount({kind: 'order', amount: 50}), 50)

const order = {number: 'Заказ #7', created_at: '2026-11-13 14:25', updated_at: '2026-11-13 15:10'}
const payments = [
    {key: 'change-1', kind: 'change', date: '2026-11-13', payment_id: null, cashbox: 'Касса', amount: 50, currency: 'сум'},
    {key: 'payment-3', kind: 'order', date: '2026-11-13', payment_id: 3, cashbox: 'Касса', amount: 1000, currency: 'сум'},
    {key: 'allocation-9', kind: 'account', date: '2026-11-10', payment_id: 9, cashbox: null, amount: 200, currency: 'сум'},
]
assert.deepEqual(historyEvents(order, payments).map(event => [event.key, event.title, event.detail ?? null]), [
    ['created', 'Заказ создан', 'Заказ #7'],
    ['allocation-9', 'Оплата: с баланса клиента', 'Платёж №9'],
    ['payment-3', 'Оплата: по заказу', 'Платёж №3 · Касса'],
    ['change-1', 'Выдана сдача', 'Касса'],
    ['updated', 'Заказ изменён', 'Последнее изменение'],
])
assert.deepEqual(historyEvents({...order, updated_at: order.created_at}, []).map(event => event.key), ['created'])
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});

it('renders the order view and its tabs', function () {
    $process = runListPageFrontendScript(<<<'JS'
const calls = []
const data = {
    order: {id: 1257, number: 'Заказ #1257', date: '2026-11-13', created_at: '2026-11-13 14:25', updated_at: '2026-11-13 15:10', status: 3, status_label: 'Завершен',
        note: 'Доставка до обеда', delivery_information: null, currency: 'сум', warehouses: ['Склад Офис Паст'], total_amount: 15000000, discount: 500000, total: 14500000,
        paid: 4000000, paid_from_account: 1000000, debt: 10500000},
    customer: {name: 'Maqsud aka', phone: '+998907123495', inn: ['301234567'], address: null, note: null, url: '/trade/customers/5'},
    items: [{id: 1, category: 'KAIFA', good: 'AJ-102 Концентратор', amount: 3, package_breakdown: '1 коробка + 1 шт', price: 5000000, sum: 15000000}],
    payments: [{key: 'payment-3', kind: 'order', date: '2026-11-13', payment_id: 3, payment_url: '/trade/payments/3', cashbox: 'Накт', amount: 4000000, currency: 'сум', note: null}],
    devices: Array.from({length: 12}, (_, index) => ({id: index + 1, barcode: String(47803100 + index), good: index % 2 ? 'MA110P' : 'AJ-102', status: 'Продано'})),
    urls: {index: '/trade/orders', edit: '/trade/orders/1257/barcodes', receipt: '/orders/1257/receipt'},
    can: {delete: true},
}
const plain = text => text.replace(/<!--[\s\S]*?-->/g, '').replace(/[\u00a0\u202f]/g, ' ')
const {html: rendered, state} = await mount('/Modules/Trade/resources/js/OrderViewApp/OrderViewApp.vue', {
    mingleData: data,
    wire: {exportOrder: async () => { calls.push('export') }},
})
const html = plain(rendered)

for (const text of ['Просмотр продажи', 'Детальная информация о заказе', 'Печать', 'Экспорт', 'Редактировать', 'Удалить', 'Заказ №', '1257', 'Завершен',
    'Создан:', '13.11.2026 14:25', 'Обновлён:', 'Информация о заказе', 'Maqsud aka', '/trade/customers/5', '+998 90 712 34 95', '301234567', 'Склад Офис Паст',
    'Финансовая информация', '15 000 000 сум', '4 000 000 сум', 'из них с баланса клиента', '1 000 000 сум', 'Уступка (скидка)', '500 000 сум', 'Долг', '10 500 000 сум',
    'Товары (1)', 'Платежи (1)', 'Устройства (12)', 'История', 'KAIFA', 'AJ-102 Концентратор', '1 коробка + 1 шт', 'Примечание к заказу', 'Доставка до обеда',
    'Итого к оплате:', '14 500 000 сум', '/trade/orders/1257/barcodes']) {
    assert.ok(html.includes(text), text)
}
assert.deepEqual(state.itemsTotal.value, {amount: 3, sum: 15000000})
assert.equal(plain(state.money(1500)), '1 500 сум')

state.deviceSearch.value = '4780310 '
assert.equal(state.filteredDevices.value.length, 10)
state.deviceSearch.value = 'ma110p'
assert.deepEqual(state.filteredDevices.value.map(device => device.id), [2, 4, 6, 8, 10, 12])
assert.deepEqual(state.history.value.map(event => event.key), ['created', 'payment-3', 'updated'])

await state.exportOrder()
assert.deepEqual(calls, ['export'])

const paid = await mount('/Modules/Trade/resources/js/OrderViewApp/OrderViewApp.vue', {
    mingleData: {...data, order: {...data.order, debt: 0, paid_from_account: 0}, customer: null, urls: {...data.urls, edit: null}, can: {delete: false}},
    wire: {},
})
const paidHtml = plain(paid.html)
assert.ok(paidHtml.includes('Оплачен полностью') && paidHtml.includes('Без клиента'))
assert.ok(!paidHtml.includes('Редактировать') && !paidHtml.includes('Удалить') && !paidHtml.includes('из них с баланса клиента'))
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});
