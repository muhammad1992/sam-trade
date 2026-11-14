<?php

it('formats, searches and counts customers', function () {
    $process = runListPageFrontendScript(<<<'JS'
const {customerCounts, formatPhone, matchesCustomerFilters, matchesSearch, phoneHref} = await server.ssrLoadModule('/Modules/Trade/resources/js/CustomersApp/customers.js')

assert.equal(formatPhone('+998907123495'), '+998 90 712 34 95')
assert.equal(formatPhone('998 88 800-06-25'), '+998 88 800 06 25')
assert.equal(formatPhone('994451115'), '99 445 11 15')
assert.equal(formatPhone(' 12-34 '), '12-34')
assert.equal(formatPhone(null), null)
assert.equal(phoneHref('994451115'), 'tel:+998994451115')
assert.equal(phoneHref('+998 90 712 34 95'), 'tel:+998907123495')
assert.equal(phoneHref(''), null)

const row = {name: "Akmal G'ulomov", phone: '+998901234567', email: 'akmal@example.com', inn: ['301234567'], address: 'Baxmal, Jizzax', note: 'Опт', status: true, created_at: '2026-11-03', debt_uzs: 0, debt_usd: 0}
for (const query of ['', '  ', 'akmal', "G'ULOM", '90 123', '+998 90 123 45', '3012', 'jizzax', 'опт', 'EXAMPLE']) {
    assert.ok(matchesSearch(row, query), query)
}
for (const query of ['Ozod', 'xyz', '999 99', '45 67 89']) {
    assert.ok(!matchesSearch(row, query), query)
}

const debtor = {...row, status: false, created_at: '2026-10-01', debt_usd: 5}
assert.ok(matchesCustomerFilters(row, {group: 'new', status: 'active'}, '2026-11-01'))
assert.ok(!matchesCustomerFilters(row, {group: 'debtors', status: 'all'}, '2026-11-01'))
assert.ok(matchesCustomerFilters(debtor, {group: 'debtors', status: 'archived'}, '2026-11-01'))
assert.ok(!matchesCustomerFilters(debtor, {group: 'new', status: 'all'}, '2026-11-01'))
assert.ok(!matchesCustomerFilters(debtor, {group: 'all', status: 'active'}, '2026-11-01'))
assert.deepEqual(customerCounts([row, debtor], '2026-11-01'), {total: 2, active: 1, archived: 1, debtors: 1, new: 1})
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});

it('renders the customers page and filters, sorts, toggles and exports it', function () {
    $process = runListPageFrontendScript(<<<'JS'
const row = (id, name, values = {}) => ({
    id, name, phone: null, email: null, inn: [], address: null, note: null, status: true, created_at: '2025-05-01', debt_uzs: 0, debt_usd: 0,
    view_url: `/trade/customers/${id}`, can_pay: true, can_update: true, can_delete: true, ...values,
})
const rows = [
    row(1, 'Abror aka Jizzax', {phone: '994451115', inn: ['301234567', '301234568'], debt_uzs: 1500}),
    row(2, 'Akmal G\'ulomov', {phone: '+998334217070', status: false, created_at: '2026-11-03'}),
    row(3, 'Arbor aka Bekmali', {phone: '+998994451115', address: 'Baxmal, Jizzax', note: 'Опт', created_at: '2026-11-10', debt_usd: 20}),
    row(4, 'Ozod aka', {can_pay: false, can_update: false, can_delete: false, view_url: null}),
]
const calls = []
let failToggle = false
const {html, state} = await mount('/Modules/Trade/resources/js/CustomersApp/CustomersApp.vue', {
    mingleData: {
        rows, customers: [], cashboxes: [], cashbox_categories: [], currencies: [{id: 1, name: 'сум'}, {id: 2, name: '$'}], base_currency_id: 1,
        today: '2026-11-14', month_start: '2026-11-01', can: {create: true, delete_any: true},
    },
    wire: {
        loadRows: async () => { calls.push(['load']); return rows },
        toggleStatus: async (id, status) => { calls.push(['toggle', id, status]); if (failToggle) throw new Error('Test failure'); return status },
        exportCustomers: async ids => { calls.push(['export', ids]) },
    },
})

for (const text of ['Клиенты', 'Управление клиентами, их данными и условиями работы', 'Создать клиента', 'Всего клиентов', 'Активные', 'Архив', 'С долгом',
    'Все клиенты', 'Статус:', 'Поиск по имени, телефону, ИНН...', 'Наименование / Имя', 'Телефон', 'ИНН', 'Адрес', 'Заметка', 'Действия',
    '99 445 11 15', '+998 33 421 70 70', 'tel:+998994451115', '301234567', '+1', 'Baxmal, Jizzax', 'Активный', 'В архиве', 'Оплата', 'Просмотр', 'Изменить', 'Показано']) {
    assert.ok(html.includes(text), text)
}
assert.ok(!html.includes('Email'))
assert.equal((html.match(/<article\b/g) || []).length, 4)
assert.deepEqual(state.cards.value.map(card => [card.label, card.value, card.trend ?? null]), [
    ['Всего клиентов', '4', 2], ['Активные', '3', null], ['Архив', '1', null], ['С долгом', '2', null],
])
assert.deepEqual(state.groupOptions.value.map(option => [option.value, option.count]), [['all', 4], ['debtors', 2], ['new', 2]])

state.filters.group = 'debtors'
assert.deepEqual(state.filteredRows.value.map(item => item.id), [1, 3])
state.filters.group = 'new'
state.filters.status = 'active'
assert.deepEqual(state.filteredRows.value.map(item => item.id), [3])
state.resetFilters()
state.search.value = '445 11'
assert.deepEqual(state.filteredRows.value.map(item => item.id), [1, 3])
state.search.value = '3012345'
assert.deepEqual(state.filteredRows.value.map(item => item.id), [1])
assert.equal(state.canReset.value, true)
state.resetFilters()
assert.equal(state.canReset.value, false)

state.onSort({sortField: 'name', sortOrder: -1})
assert.deepEqual(state.filteredRows.value.map(item => item.id), [4, 3, 2, 1])
state.onSort({sortField: 'status', sortOrder: 1})
assert.deepEqual(state.filteredRows.value.map(item => item.id), [2, 1, 3, 4])
state.resetFilters()
assert.deepEqual(state.filteredRows.value.map(item => item.id), [1, 2, 3, 4])

await state.toggleStatus(state.rows.value[1], true)
assert.deepEqual(calls.at(-1), ['toggle', 2, true])
assert.equal(state.rows.value[1].status, true)
failToggle = true
await state.toggleStatus(state.rows.value[1], false)
assert.equal(state.rows.value[1].status, true)

state.selection.value = [rows[0], rows[3]]
assert.deepEqual(state.deletableIds.value, [1])
await state.exportRows([3, 1])
assert.deepEqual(calls.at(-1), ['export', [3, 1]])

state.openPayment(rows[2])
assert.equal(state.paymentVisible.value, true)
assert.equal(state.paymentCustomerId.value, 3)
assert.deepEqual(state.customerOptions.value.map(customer => customer.id), [1, 2, 3, 4])
state.openEdit(rows[1])
assert.equal(state.formVisible.value, true)
assert.equal(state.editedCustomer.value.id, 2)
state.openCreate()
assert.equal(state.editedCustomer.value, null)

assert.deepEqual(state.visibleColumns.value, ['phone', 'inn', 'address', 'note'])
state.setColumnVisible('email', true)
state.setColumnVisible('inn', false)
assert.deepEqual(state.visibleColumns.value, ['phone', 'email', 'address', 'note'])

await state.onSaved('Клиент «Ozod aka» обновлён')
assert.deepEqual(calls.at(-1), ['load'])
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});

it('validates and saves a customer in the dialog', function () {
    $process = runListPageFrontendScript(<<<'JS'
const calls = []
let result = {success: false, message: 'ИНН повторяется.', errors: {'inn.0': ['ИНН повторяется.']}}
const emitted = []
const wire = {saveCustomer: async data => { calls.push(data); return result }}
const {html, state} = await mount('/Modules/Trade/resources/js/CustomersApp/CustomerFormDialog.vue', {
    visible: false, wire,
    'onUpdate:visible': value => emitted.push(['visible', value]),
    onSaved: message => emitted.push(['saved', message]),
})

assert.equal(state.isEdit.value, false)
assert.deepEqual(state.form.value, {name: '', status: true, phone: '', email: '', inn: [], address: '', note: ''})

state.form.value.email = 'wrong'
await state.save()
assert.equal(calls.length, 0)
assert.deepEqual(state.errors.value, {name: 'Укажите имя клиента.', email: 'Укажите корректный email.'})

state.form.value = {...state.form.value, name: '  Akmal  ', email: ' akmal@example.com ', phone: ' +998 90 123 45 67 ', address: '   ', note: ' Опт '}
state.changeInn([' 301 ', '301', '', '302'])
assert.deepEqual(state.form.value.inn, ['301', '302'])
const input = {value: ' 303 '}
state.addTypedInn({target: input})
state.addTypedInn({target: {value: '301'}})
assert.deepEqual(state.form.value.inn, ['301', '302', '303'])
assert.equal(input.value, '')

await state.save()
assert.deepEqual(calls.at(-1), {id: null, name: 'Akmal', status: true, phone: '+998 90 123 45 67', email: 'akmal@example.com', inn: ['301', '302', '303'], address: null, note: 'Опт'})
assert.deepEqual(state.errors.value, {inn: 'ИНН повторяется.'})
assert.deepEqual(emitted, [])

result = {success: true, message: 'Клиент «Akmal» создан'}
await state.save()
assert.deepEqual(emitted, [['saved', 'Клиент «Akmal» создан'], ['visible', false]])

const edit = await mount('/Modules/Trade/resources/js/CustomersApp/CustomerFormDialog.vue', {
    visible: false, wire, customer: {id: 9, name: 'Ozod aka', status: false, phone: null, email: null, inn: ['777'], address: 'Jizzax', note: null},
})
assert.equal(edit.state.isEdit.value, true)
assert.deepEqual(edit.state.form.value, {name: 'Ozod aka', status: false, phone: '', email: '', inn: ['777'], address: 'Jizzax', note: ''})
edit.state.form.value.inn.push('888')
edit.state.reset()
assert.deepEqual(edit.state.form.value.inn, ['777'])
await edit.state.save()
assert.deepEqual(calls.at(-1), {id: 9, name: 'Ozod aka', status: false, phone: null, email: null, inn: ['777'], address: 'Jizzax', note: null})
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});

it('opens the payment dialog for the clicked customer', function () {
    $process = runListPageFrontendScript(<<<'JS'
const calls = []
const wire = {
    usdRate: async date => { calls.push(['rate', date]); return 12850 },
    customerOrders: async id => { calls.push(['orders', id]); return [{id: 40, label: 'Заказ #40', debt: 1500, currency_id: 1, currency: 'сум'}] },
    savePayment: async data => { calls.push(['save', data]); return {success: true, message: 'Платеж №7 создан'} },
}
const {state} = await mount('/Modules/Trade/resources/js/PaymentsApp/PaymentFormDialog.vue', {
    visible: false, wire, today: '2026-11-14', baseCurrencyId: 1, customerId: 3,
    customers: [{id: 3, name: 'Arbor aka'}], cashboxes: [{id: 7, name: 'Касса', category_id: null}], cashboxCategories: [], currencies: [{id: 1, name: 'сум'}],
})

await state.open()
assert.equal(state.lockedCustomer.value, true)
assert.equal(state.form.value.customer_id, 3)
assert.equal(state.form.value.exchange_rate, 12850)
assert.deepEqual(calls.map(call => call[0]).sort(), ['orders', 'rate'])
assert.deepEqual(state.orders.value.map(order => order.id), [40])

state.form.value.amount = 500
state.form.value.cashbox_id = 7
await state.save()
assert.deepEqual(calls.at(-1), ['save', {id: null, customer_id: 3, order_id: null, date: '2026-11-14', amount: 500, currency_id: 1, cashbox_id: 7, exchange_rate: 12850, note: null}])
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});
