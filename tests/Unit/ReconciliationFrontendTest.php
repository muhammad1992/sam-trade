<?php

use Symfony\Component\Process\Process;

it('renders the reconciliation UI and handles filters, generation, exports and errors', function () {
    $script = <<<'JS'
import assert from 'node:assert/strict'
import {createServer} from 'vite'
import vue from '@vitejs/plugin-vue'
import {createSSRApp} from 'vue'
import {renderToString} from 'vue/server-renderer'
import PrimeVue from 'primevue/config'
import ToastService from 'primevue/toastservice'

const server = await createServer({configFile: false, plugins: [vue()], server: {middlewareMode: true}, appType: 'custom'})
try {
    const {default: Component} = await server.ssrLoadModule('/Modules/Trade/resources/js/ReconciliationApp/ReconciliationApp.vue')
    const fixture = {
        customer: {id: 1, name: 'Ozod aka sklad Ikar', address: 'Бухара'},
        start: '2026-09-01', end: '2026-09-30',
        rows: [
            {id: 'opening-1', currency_id: 1, currency_code: 'UZS', kind: 'opening', label: 'Остаток', date: '2026-09-01', amount: null, balance: 100, description: 'Сальдо на начало периода'},
            {id: 'opening-2', currency_id: 2, currency_code: 'USD', kind: 'opening', label: 'Остаток', date: '2026-09-01', amount: null, balance: -50, description: 'Сальдо на начало периода'},
            {id: '1', currency_id: 1, currency_code: 'UZS', kind: 'order', label: 'Продажа', date: '2026-09-02', amount: 40, balance: 140, document: 'Заказ № 1', description: 'MA110P × 24 шт\nMA309P × 12 шт'},
            {id: '2', currency_id: 1, currency_code: 'UZS', kind: 'payment', label: 'Оплата', date: '2026-09-03', amount: -20, balance: 120, document: 'Платёж № 2'},
            {id: '3', currency_id: 1, currency_code: 'UZS', kind: 'adjustment', label: 'Корректировка', date: '2026-09-04', amount: -5, balance: 115},
            {id: '4', currency_id: 2, currency_code: 'USD', kind: 'order', label: 'Продажа', date: '2026-09-05', amount: 10, balance: -40},
            {id: '5', currency_id: 2, currency_code: 'USD', kind: 'payment', label: 'Оплата', date: '2026-09-06', amount: -5, balance: -45},
        ],
        summaries: [
            {currency: {id: 1, code: 'UZS'}, opening: 100, sales: 40, payments: 20, debit: 40, credit: 25, closing: 115, customer_debt: 115, our_debt: 0},
            {currency: {id: 2, code: 'USD'}, opening: -50, sales: 10, payments: 5, debit: 10, credit: 5, closing: -45, customer_debt: 0, our_debt: 45},
        ],
    }
    let state
    let initialReport = null
    const setup = Component.setup
    Component.setup = (props, context) => {
        state = setup(props, context)
        state.report.value = initialReport
        return state
    }
    const calls = []
    let fail = false
    const wire = {
        generate: async filters => { calls.push(['generate', filters]); if (fail) throw new Error('offline'); return fixture },
        exportExcel: async filters => { calls.push(['excel', filters]); if (fail) throw new Error('offline') },
        printReport: async filters => { calls.push(['print', filters]); return '<h1>Акт сверки</h1>' },
    }
    const mount = () => {
        const app = createSSRApp(Component, {wire, mingleData: {customers: [{id: 1, name: 'Ozod aka sklad Ikar'}], start: fixture.start, end: fixture.end}})
        app.use(PrimeVue)
        app.use(ToastService)
        return app
    }
    const empty = await renderToString(mount())
    assert.ok(empty.includes('Выберите клиента') && empty.includes('Сформировать'))
    assert.ok(!empty.includes('reconciliation-currency'))
    assert.equal(state.report.value, null)
    await state.generate()
    assert.equal(calls.length, 0)
    state.customerId.value = 1
    assert.ok(state.canGenerate.value)
    state.period.value = [new Date(2026, 8, 30), null]
    assert.ok(!state.canGenerate.value)
    state.period.value = [new Date(2026, 8, 30), new Date(2026, 8, 1)]
    assert.ok(!state.canGenerate.value)
    state.period.value = [new Date(2026, 8, 1), new Date(2026, 8, 30)]
    await state.generate()
    assert.deepEqual(calls[0], ['generate', {customer_id: 1, start: fixture.start, end: fixture.end}])
    assert.equal(state.report.value.customer.name, fixture.customer.name)
    assert.equal(state.busy.value, null)
    assert.deepEqual(state.totals.value, [
        {currency: {id: 1, code: 'UZS'}, sales: 4000, payments: 2000},
        {currency: {id: 2, code: 'USD'}, sales: 1000, payments: 500},
    ])
    state.activeTab.value = 'payment'
    assert.deepEqual(state.filteredRows.value.map(row => row.id), ['2', '5'])
    assert.equal(state.filteredRows.value[0].balance, 120)
    assert.deepEqual(state.totals.value, [
        {currency: {id: 1, code: 'UZS'}, sales: 0, payments: 2000},
        {currency: {id: 2, code: 'USD'}, sales: 0, payments: 500},
    ])
    assert.equal(state.filteredRows.value[1].balance, -45)
    await state.exportReport('excel')
    assert.deepEqual(calls[1][1], calls[0][1])
    let printed = false
    globalThis.window = {open: () => ({document: {write: html => assert.ok(html.includes('Акт сверки')), close() {}}, focus() {}, print() { printed = true }, close() {}})}
    await state.exportReport('print')
    assert.equal(printed, true)
    assert.equal(calls[2][0], 'print')
    assert.deepEqual(calls[2][1], calls[0][1])
    fail = true
    await state.exportReport('excel')
    assert.equal(state.busy.value, null)
    await state.generate()
    assert.equal(state.report.value, null)
    assert.ok(state.error.value.includes('Не удалось'))
    assert.equal(state.busy.value, null)
    initialReport = fixture
    const html = await renderToString(mount())
    for (const label of ['Акт сверки взаиморасчётов', 'Ozod aka sklad Ikar', 'Продажи (2)', 'Оплаты (2)', 'UZS', '$', 'Сальдо на начало периода', 'Корректировка', 'Наша задолженность перед клиентом:', 'Итого к оплате:', 'Печать', 'Excel']) {
        assert.ok(html.includes(label), label)
    }
    assert.ok(!html.includes('USD'))
    const productCell = [...html.matchAll(/<td\b[^>]*>[\s\S]*?<\/td>/g)].map(match => match[0]).find(cell => cell.includes('MA110P'))
    assert.ok(productCell.includes('whitespace-pre-line'))
    assert.ok(productCell.replace(/<[^>]*>/g, '').includes('MA110P × 24 шт\nMA309P × 12 шт'))
    assert.equal(state.currencyLabel('usd'), '$')
    assert.equal(state.currencyLabel('uzs'), 'UZS')
    assert.ok(!html.includes('ИНН') && !html.includes('ОКЭД'))
    assert.ok(!html.includes('reconciliation-currency'))
    assert.ok(html.includes('Сумма продаж:') && html.includes('Сумма оплат:'))
    const totalsBlock = html.match(/<dl\b[^>]*aria-label="Итоги по операциям"[^>]*>([\s\S]*?)<\/dl>/)?.[1]
    assert.equal(totalsBlock.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim(), 'Сумма продаж: 40 UZS 10 $ Сумма оплат: 20 UZS 5 $')
    assert.ok(!html.includes('Дебет:') && !html.includes('Кредит:'))
    assert.ok(!html.includes('PDF') && !html.includes('pi-file-pdf'))
    assert.ok(html.includes('Адрес: Бухара'))
    assert.equal(state.tabs.value.length, 3)
    assert.ok(state.tabs.value.every(tab => tab.label !== 'Итоги'))
    fixture.customer.inn = ['001234567', '987654321']
    const withDetails = await renderToString(mount())
    assert.ok(withDetails.includes('ИНН: 001234567, 987654321'))
    assert.ok(withDetails.includes('Адрес: Бухара'))
    for (const inn of [null, [], ['  ']]) {
        fixture.customer.inn = inn
        fixture.customer.address = '  '
        const withoutDetails = await renderToString(mount())
        assert.ok(!withoutDetails.includes('ИНН:') && !withoutDetails.includes('Адрес:'))
    }
    fixture.rows = []
    fixture.summaries = []
    const noHistory = await renderToString(mount())
    assert.ok(noHistory.includes('За выбранный период операций нет.'))
    assert.deepEqual(state.totals.value, [])
    console.log('Rendering, filters, balances, generation, all exports and failures passed')
} finally {
    await server.close()
}
JS;

    $process = new Process(['node', '--input-type=module', '-e', $script], dirname(__DIR__, 2));
    $process->setTimeout(60);
    $process->run();
    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});
