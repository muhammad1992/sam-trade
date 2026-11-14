<?php

use Symfony\Component\Process\Process;

it('renders the cash dashboard and keeps totals transactions and period refreshes consistent', function () {
    $script = <<<'JS'
import assert from 'node:assert/strict'
import {createServer} from 'vite'
import vue from '@vitejs/plugin-vue'
import {createSSRApp, nextTick} from 'vue'
import {renderToString} from 'vue/server-renderer'
import PrimeVue from 'primevue/config'
import ToastService from 'primevue/toastservice'

const server = await createServer({configFile: false, plugins: [vue()], server: {middlewareMode: true}, appType: 'custom'})
try {
    const {default: Component} = await server.ssrLoadModule('/Modules/Cash/resources/js/CashApp/CashApp.vue')
    const rows = [
        {cashbox_id: 1, cashbox_name: 'Банк', balance_begin: {1: '100.25', 2: 10}, income: {1: 50, 2: 5}, expense: {1: 20, 2: 1}, balance_end: {1: 130.25, 2: 14}},
        {cashbox_id: 2, cashbox_name: 'Карта', balance_begin: {1: 200}, income: {1: 40}, expense: {1: 10}, balance_end: {1: 230}},
    ]
    const transactions = Array.from({length: 5}, (_, index) => ({id: index + 1, source: 'incomes', date: '2026-11-12', amount: 10, cashbox: {name: 'Банк'}, currency: {name: 'sum'}, note: index === 0 ? 'Последняя операция' : null}))
    const calls = []
    let fail = false
    let selectedPeriod
    const categoryChanges = []
    const wire = {
        $parent: {$set: async (...args) => { if (fail) throw new Error('Test failure'); categoryChanges.push(args) }},
        setFilters: async (...args) => { selectedPeriod = args; calls.push(['filters', ...args]) },
        getSummaries: async sort => { calls.push(['summaries', sort]); if (fail) throw new Error('Test failure'); return rows },
        getTotalExpenses: async () => ({4: {1: '30.25', 2: 2}, '': {1: 5}}),
        loadIncomes: async () => ({incomes: transactions}),
        loadExpenses: async () => ({expenses: []}),
    }
    let state
    const setup = Component.setup
    Component.setup = (props, context) => {
        state = setup(props, context)
        state.summaries.value = rows
        state.incomes.value = transactions
        return state
    }
    const app = createSSRApp(Component, {wire, mingleData: {cashbox_id: -1, cashboxes: [{id: 1, name: 'Банк'}], categories: [{id: 4, name: 'Офис'}], currencies: [], attachment_rules: {max_files: 5, max_size_kb: 10240, mime_types: []}}})
    app.use(PrimeVue)
    app.use(ToastService)
    const html = await renderToString(app)
    assert.equal((html.match(/<article\b/g) || []).length, 4)
    assert.equal((html.match(/<h1\b/g) || []).length, 1)
    assert.match(html, /<label\b[^>]*for="cash-category"[^>]*>Категория:<\/label>/)
    assert.deepEqual(state.cashboxCategoryOptions[0], {id: -1, name: 'Все'})
    assert.ok(!html.includes('Все категории'))
    assert.ok(html.indexOf('id="cash-category"') < html.indexOf('id="cash-year"'))
    await state.changeCashboxCategory(2)
    assert.deepEqual(categoryChanges, [['cashbox_category_id', 2]])
    assert.equal(state.cashboxCategory.value, 2)
    assert.equal(state.changingCategory.value, false)
    fail = true
    const categoryError = console.error
    console.error = () => {}
    await state.changeCashboxCategory(3)
    console.error = categoryError
    assert.equal(state.cashboxCategory.value, 2)
    assert.ok(state.loadError.value.includes('Не удалось изменить категорию'))
    fail = false
    for (const label of ['Приход (поступления)', 'Расход (выдачи)', 'Расходы по категориям', 'Быстрые действия', 'Приход в кассу', 'Расход из кассы', 'Последние поступления (Приход)', 'Последние расходы (Расход)', 'Последняя операция', 'Экспорт в Excel (CSV)', 'Итого']) {
        assert.ok(html.includes(label), label)
    }
    assert.ok(!html.includes('Движение по кассам'))
    assert.ok(!html.includes('>Приходы<') && !html.includes('>Расходы<'))
    assert.deepEqual(state.totals.value, {balance_begin: {1: 300.25, 2: 10}, income: {1: 90, 2: 5}, expense: {1: 30, 2: 1}, balance_end: {1: 360.25, 2: 14}})
    assert.equal(state.recentSections.value[0].rows.length, 3)

    state.form.value.date = [new Date(2026, 10, 1), new Date(2026, 10, 30)]
    await state.fetchBalances()
    assert.equal(calls[0][0], 'filters')
    assert.deepEqual(selectedPeriod.slice(2), ['2026-11-01', '2026-11-30'])
    assert.deepEqual(state.expenseGrandTotals.value, {uzs: 35.25, usd: 2})
    assert.equal(state.expenseRows.value.find(row => row.id === '').name, 'Без категории')
    assert.equal(state.loading.value, false)
    state.openCreate('income')
    assert.equal(state.createDialog.value, 'income')
    assert.equal(state.selectedCashbox.value, null)
    state.selectedCashbox.value = 1
    await state.transactionSaved()
    assert.equal(state.createDialog.value, null)

    const callCount = calls.length
    state.form.value.date = [new Date(2026, 10, 2), null]
    await state.fetchBalances()
    assert.equal(calls.length, callCount, 'Do not fetch an incomplete date range')
    state.form.value.date = [new Date(2026, 9, 1), new Date(2026, 9, 31)]
    const oldRefresh = state.fetchBalances()
    state.form.value.date = [new Date(2026, 10, 1), new Date(2026, 10, 30)]
    const latestRefresh = state.fetchBalances()
    await Promise.all([oldRefresh, latestRefresh])
    assert.deepEqual(selectedPeriod.slice(2), ['2026-11-01', '2026-11-30'])

    state.sortBy.value = 'name'
    await nextTick()
    await state.fetchBalances()
    assert.ok(calls.some(call => call[0] === 'summaries' && call[1] === 'name'))
    fail = true
    const originalError = console.error
    console.error = () => {}
    await state.fetchBalances()
    console.error = originalError
    assert.ok(state.loadError.value.includes('Не удалось загрузить'))
    assert.equal(state.loading.value, false)
    fail = false
    await state.fetchBalances()
    assert.equal(state.loadError.value, '')

    let exportedBlob
    let download
    URL.createObjectURL = blob => { exportedBlob = blob; return 'blob:test' }
    URL.revokeObjectURL = () => {}
    globalThis.document = {createElement: () => ({click() { download = this.download }})}
    state.exportCsv()
    const csv = await exportedBlob.text()
    assert.ok(csv.includes('Банк') && csv.includes('Итого') && csv.includes('360.25'))
    assert.equal(download, 'cash-2026-11-01-2026-11-30.csv')
    state.summaries.value = []
    assert.equal(state.totals.value.balance_end[1], 0)
    assert.equal(state.totals.value.balance_end[2], 0)
} finally {
    await server.close()
}
JS;

    $process = new Process(['node', '--input-type=module', '-e', $script], dirname(__DIR__, 2));
    $process->setTimeout(60);
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});

it('leaves the dashboard responsible for the page heading', function () {
    $script = <<<'PHP'
require 'vendor/autoload.php';
require 'Modules/Cash/app/Filament/Pages/Cash.php';
echo json_encode((new Modules\Cash\Filament\Pages\Cash)->getHeading());
PHP;

    $process = new Process(['php', '-r', $script], dirname(__DIR__, 2));
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput())
        ->and(json_decode($process->getOutput(), true))->toBe('');
});
