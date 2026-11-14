<?php

use Symfony\Component\Process\Process;

function runCashboxTransfersScript(string $script): Process
{
    $process = new Process(['node', '--input-type=module', '-e', $script], dirname(__DIR__, 2));
    $process->setTimeout(60);
    $process->run();

    return $process;
}

it('filters, groups, totals and paginates cashbox transfers', function () {
    $process = runCashboxTransfersScript(<<<'JS'
import assert from 'node:assert/strict'
import {
    filterTransfers, formatTotals, groupByDate, monthPeriod, pageNumbers, pluralize, printableHtml, sortTransfers,
    tabCounts, toDateKey, transferStats,
} from './Modules/Cash/resources/js/CashboxTransfersApp/transfers.js'

const today = '2026-11-14'
const row = (id, date, from, to, amount, currency_id = 1, extra = {}) => ({
    id, number: `ПК-${id}`, date, time: '10:00', from_cashbox_id: from, to_cashbox_id: to, from_cashbox: `К${from}`,
    to_cashbox: `К${to}`, amount, currency_id, currency: currency_id === 1 ? 'сум' : '$', note: null, deleted: false, ...extra,
})
const rows = [
    row(1, '2026-11-14', 1, 2, 100),
    row(2, '2026-11-09', 2, 1, 40),
    row(3, '2026-11-08', 1, 3, 5, 2),
    row(4, '2026-11-02', 3, 1, 70),
    row(5, '2026-11-14', 1, 2, 999, 1, {deleted: true}),
]
const currencies = [{id: 1, name: 'сум'}, {id: 2, name: '$'}]
const noFilters = {fromCashboxId: null, toCashboxId: null, currencyId: null, tab: 'all'}

assert.deepEqual(monthPeriod(today).map(toDateKey), ['2026-11-01', '2026-11-30'])
assert.deepEqual(filterTransfers(rows, noFilters, today).map(item => item.id), [1, 2, 3, 4])
assert.deepEqual(tabCounts(rows, noFilters, today), {all: 4, today: 1, week: 3, month: 4, deleted: 1})
assert.deepEqual(tabCounts(rows, {...noFilters, fromCashboxId: 1}, today), {all: 2, today: 1, week: 2, month: 2, deleted: 1})
assert.equal(tabCounts([row(8, '2026-11-07', 1, 2, 1)], noFilters, today).week, 0)
assert.deepEqual(filterTransfers(rows, {...noFilters, tab: 'deleted'}, today).map(item => item.id), [5])
assert.deepEqual(filterTransfers(rows, {...noFilters, currencyId: 2}, today).map(item => item.id), [3])

const totals = transferStats(rows, noFilters, today)
assert.equal(totals.count, 4)
assert.equal(totals.cashboxId, null)
assert.deepEqual(totals.income, {1: 210, 2: 5})
assert.deepEqual(totals.expense, {1: 210, 2: 5})
assert.deepEqual(totals.net, {1: 0, 2: 0})

const cashbox = transferStats(rows, {...noFilters, fromCashboxId: 1}, today)
assert.equal(cashbox.count, 2)
assert.equal(cashbox.cashboxId, 1)
assert.deepEqual(cashbox.income, {1: 110})
assert.deepEqual(cashbox.expense, {1: 100, 2: 5})
assert.deepEqual(cashbox.net, {1: 10, 2: -5})
assert.equal(transferStats(rows, {...noFilters, fromCashboxId: 1, toCashboxId: 2}, today).cashboxId, null)

assert.deepEqual(sortTransfers(rows.slice(0, 4), 'asc').map(item => item.id), [4, 3, 2, 1])
const sorted = sortTransfers(filterTransfers(rows, noFilters, today))
assert.deepEqual(sorted.map(item => item.id), [1, 2, 3, 4])
const groups = groupByDate(sorted.slice(1, 3), [...sorted, row(6, '2026-11-09', 1, 2, 60)])
assert.deepEqual(groups.map(group => [group.date, group.count, group.totals, group.rows.map(item => item.id)]), [
    ['2026-11-09', 2, {1: 100}, [2]],
    ['2026-11-08', 1, {2: 5}, [3]],
])

assert.deepEqual(formatTotals({1: 7245300000, 2: 0}, currencies), ['7 245 300 000 сум'])
assert.deepEqual(formatTotals({1: 10, 2: -5}, currencies), ['10 сум', '-5 $'])
assert.deepEqual(formatTotals({}, currencies, 2), ['0 $'])
assert.deepEqual(pageNumbers(1, 18), [1, 2, 3, 4, 5, '…', 18])
assert.deepEqual(pageNumbers(9, 18), [1, '…', 8, 9, 10, '…', 18])
assert.deepEqual(pageNumbers(18, 18), [1, '…', 14, 15, 16, 17, 18])
assert.deepEqual(pageNumbers(3, 5), [1, 2, 3, 4, 5])
assert.deepEqual([1, 2, 5, 11, 21, 22].map(count => pluralize(count, ['перевод', 'перевода', 'переводов'])),
    ['перевод', 'перевода', 'переводов', 'переводов', 'перевод', 'перевода'])

const html = printableHtml({rows: [row(7, '2026-11-14', 1, 2, 5, 1, {note: '<script>alert(1)</script>'})], period: ['2026-11-01', '2026-11-30'], currencies})
assert.ok(html.includes('Период: 01.11.2026 – 30.11.2026 · 1 перевод'))
assert.ok(html.includes('&lt;script&gt;alert(1)&lt;/script&gt;'))
assert.ok(!html.includes('<script>alert'))
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});

it('drives the transfers page: loading, filters, selection, deletion and the form dialog', function () {
    $process = runCashboxTransfersScript(<<<'JS'
import assert from 'node:assert/strict'
import {createServer} from 'vite'
import vue from '@vitejs/plugin-vue'
import {createSSRApp} from 'vue'
import {renderToString} from 'vue/server-renderer'
import PrimeVue from 'primevue/config'
import ToastService from 'primevue/toastservice'
import ConfirmationService from 'primevue/confirmationservice'

const server = await createServer({configFile: false, plugins: [vue()], server: {middlewareMode: true}, appType: 'custom'})
try {
    const {default: Component} = await server.ssrLoadModule('/Modules/Cash/resources/js/CashboxTransfersApp/CashboxTransfersApp.vue')
    const {default: FormDialog} = await server.ssrLoadModule('/Modules/Cash/resources/js/CashboxTransfersApp/TransferFormDialog.vue')
    const rows = Array.from({length: 12}, (_, index) => ({
        id: 100 - index, number: `ПК-${100 - index}`, date: `2026-11-${String(14 - Math.floor(index / 4)).padStart(2, '0')}`, time: '10:00',
        from_cashbox_id: index % 2 ? 2 : 1, from_cashbox: 'A', to_cashbox_id: 3, to_cashbox: 'C', amount: 10, currency_id: 1,
        currency: 'сум', note: null, deleted: false, can_update: true, can_delete: index !== 0, can_restore: false,
    }))
    const calls = []
    const wire = {
        loadTransfers: async (...args) => { calls.push(['load', ...args]); return rows },
        deleteTransfers: async ids => { calls.push(['delete', ids]); return {success: true, message: 'Удалено переводов: ' + ids.length} },
        restoreTransfer: async id => { calls.push(['restore', id]); return {success: true, message: 'ok'} },
        exportTransfers: async ids => { calls.push(['export', ids]) },
        cashboxBalance: async (id, date) => `Баланс ${id} ${date}`,
        saveTransfer: async data => { calls.push(['save', data]); return data.amount > 1000 ? {success: false, message: 'Сумма слишком большая.', errors: {amount: ['Сумма слишком большая.']}} : {success: true, message: 'Перевод ПК-0101 создан'} },
    }
    const capture = component => {
        let state
        const setup = component.setup
        component.setup = (props, context) => (state = setup(props, context))
        return () => state
    }
    const pageState = capture(Component)
    const formState = capture(FormDialog)
    const mingleData = {
        cashboxes: [{id: 1, name: 'A', active: true}, {id: 2, name: 'B', active: true}, {id: 3, name: 'C', active: true}, {id: 4, name: 'Old', active: false}],
        currencies: [{id: 1, name: 'сум'}, {id: 2, name: '$'}],
        today: '2026-11-14',
        canCreate: true,
    }
    const app = createSSRApp(Component, {wire, mingleData})
    app.use(PrimeVue).use(ToastService).use(ConfirmationService)
    const html = await renderToString(app)
    const state = pageState()
    await new Promise(resolve => setTimeout(resolve, 0))

    assert.ok(html.includes('Переводы между кассами'))
    assert.deepEqual(calls[0], ['load', '2026-11-01', '2026-11-30'])
    assert.equal(state.rows.value.length, 12)
    assert.equal(state.pageRows.value.length, 10)
    assert.equal(state.pageCount.value, 2)
    assert.deepEqual(state.groups.value.map(group => [group.date, group.count, group.rows.length]), [['2026-11-14', 4, 4], ['2026-11-13', 4, 4], ['2026-11-12', 4, 2]])
    assert.equal(state.hasFilters.value, false)

    state.goToPage(2)
    assert.deepEqual(state.pageRows.value.map(row => row.id), [90, 89])
    state.fromCashboxId.value = 2
    assert.equal(state.filteredRows.value.length, 6)
    assert.equal(state.stats.value.cashboxId, 2)
    assert.equal(state.hasFilters.value, true)
    state.resetFilters()
    assert.equal(state.fromCashboxId.value, null)
    assert.equal(state.hasFilters.value, false)
    // SSR does not run plain watchers, so the page reset that follows a filter change is applied by hand.
    state.goToPage(1)

    state.togglePage()
    assert.equal(state.selectedIds.value.size, 9)
    assert.equal(state.allPageSelected.value, true)
    state.togglePage()
    assert.equal(state.selectedIds.value.size, 0)
    state.toggleRow(99)
    state.toggleRow(98)
    await state.deleteRows([...state.selectedIds.value])
    assert.deepEqual(calls.find(call => call[0] === 'delete'), ['delete', [99, 98]])
    assert.equal(state.selectedIds.value.size, 0)
    assert.equal(calls.filter(call => call[0] === 'load').length, 2)

    state.toggleSort()
    assert.equal(state.pageRows.value[0].id, 89)
    state.toggleGroup('2026-11-12')
    assert.ok(state.collapsedDates.value.has('2026-11-12'))

    await state.exportExcel()
    assert.equal(calls.find(call => call[0] === 'export')[1].length, 12)

    state.openEdit(rows[3])
    assert.equal(state.formVisible.value, true)
    assert.equal(state.editingTransfer.value.id, 97)

    const formApp = createSSRApp(FormDialog, {visible: false, transfer: null, cashboxes: mingleData.cashboxes, currencies: mingleData.currencies, today: '2026-11-14', wire})
    formApp.use(PrimeVue).use(ToastService)
    await renderToString(formApp)
    const form = formState()
    assert.deepEqual(form.fromOptions.value.map(option => option.value), [1, 2, 3])
    assert.equal(form.form.value.currency_id, 1)

    await form.save()
    assert.ok(form.errors.value.from_cashbox_id && form.errors.value.to_cashbox_id && form.errors.value.amount)
    form.form.value.from_cashbox_id = 1
    form.form.value.to_cashbox_id = 1
    assert.equal(form.validate(), false)
    assert.equal(form.errors.value.to_cashbox_id, 'Касса отправителя и касса получателя должны отличаться.')
    form.form.value.to_cashbox_id = 3
    assert.equal(form.toOptions.value.find(option => option.value === 1).disabled, true)
    form.swapCashboxes()
    assert.deepEqual([form.form.value.from_cashbox_id, form.form.value.to_cashbox_id], [3, 1])

    form.form.value.amount = 5000
    form.form.value.note = '  Инкассация  '
    await form.save()
    assert.equal(form.errors.value.amount, 'Сумма слишком большая.')
    form.form.value.amount = 250.5
    await form.save()
    assert.deepEqual(calls.filter(call => call[0] === 'save').at(-1)[1], {
        id: null, date: '2026-11-14', from_cashbox_id: 3, to_cashbox_id: 1, amount: 250.5, currency_id: 1, note: 'Инкассация',
    })
} finally {
    await server.close()
}
JS);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});
