<?php

use Symfony\Component\Process\Process;

it('renders the cash dashboard and keeps totals transactions and period refreshes consistent', function () {
    $script = <<<'JS'
import assert from 'node:assert/strict'
import {readFileSync} from 'node:fs'
import * as Vue from 'vue'
import {compile} from '@vue/compiler-dom'
import {parse} from '@vue/compiler-sfc'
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
    const transactions = Array.from({length: 5}, (_, index) => ({id: index + 1, source: 'incomes', cashbox_id: index % 2 ? '2' : 1, date: '2026-11-12', amount: 10, cashbox: {name: index % 2 ? 'Карта' : 'Банк'}, currency: {name: 'sum'}, note: index === 0 ? 'Последняя операция' : null}))
    const expenseTransactions = [
        {id: 1, source: 'expenses', cashbox_id: 1, category_id: 4, currency_id: 1, amount: '20.25'},
        {id: 2, source: 'expenses', cashbox_id: '2', category_id: 4, currency_id: 1, amount: 10},
        {id: 3, source: 'expenses', cashbox_id: 1, category_id: 4, currency_id: 2, amount: 2},
        {id: 4, source: 'expenses', cashbox_id: 1, category_id: null, currency_id: 1, amount: 5},
        ...['cashbox_transfers', 'currency_exchanges', 'order_changes'].map((source, index) => ({id: 5 + index, source, cashbox_id: 1, category_id: null, currency_id: 1, amount: 100})),
    ]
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
        loadExpenses: async () => ({expenses: expenseTransactions}),
    }
    let state
    const setup = Component.setup
    Component.setup = (props, context) => {
        state = setup(props, context)
        state.summaries.value = rows
        state.incomes.value = transactions
        return state
    }
    const app = createSSRApp(Component, {wire, mingleData: {cashbox_id: -1, cashboxes: [{id: 1, name: 'Банк'}, {id: 2, name: 'Карта'}], categories: [{id: 4, name: 'Офис'}], currencies: [], attachment_rules: {max_files: 5, max_size_kb: 10240, mime_types: []}}})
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
    assert.equal(state.recentSections.value[0].rows.length, 5)
    for (const [index, field] of ['incomes', 'expenses'].entries()) {
        const recentRows = Array.from({length: 12}, (_, index) => ({id: index + 1, cashbox_id: 1}))
        state[field].value = recentRows
        assert.deepEqual(state.recentSections.value[index].rows, recentRows.slice(0, 10))
        state.selectCashbox(1)
        assert.deepEqual(state.recentSections.value[index].rows, recentRows.slice(0, 10))
        state.selectCashbox(null)
    }

    state.form.value.date = [new Date(2026, 10, 1), new Date(2026, 10, 30)]
    await state.fetchBalances()
    assert.equal(calls[0][0], 'filters')
    assert.deepEqual(selectedPeriod.slice(2), ['2026-11-01', '2026-11-30'])
    assert.deepEqual(state.expenseGrandTotals.value, {uzs: 35.25, usd: 2})
    assert.equal(state.expenseRows.value.find(row => row.id === '').name, 'Без категории')
    assert.equal(state.loading.value, false)

    const {descriptor} = parse(readFileSync('Modules/Cash/resources/js/CashApp/CashApp.vue', 'utf8'))
    const {code} = compile(descriptor.template.content, {mode: 'function'})
    const render = new Function('Vue', code)({...Vue, resolveComponent: name => name})
    const context = Vue.proxyRefs({...state, wire})
    const nodes = node => [node, ...(Array.isArray(node?.children) ? node.children.flatMap(nodes) : [])]
    const renderNodes = () => nodes(render(context, []))
    const expenseAction = renderNodes().find(node => node.type === 'button' && node.props?.class?.includes('cash-tone-red'))
    expenseAction.props.onClick()
    assert.equal(state.createDialog.value, 'expense')
    assert.equal(state.selectedCashbox.value, null)
    const initialExpenseForm = renderNodes().find(node => node.type === 'ExpenseCreateForm')
    assert.ok(initialExpenseForm, 'The quick expense action shows the full form before choosing a cashbox')
    const {default: ExpenseForm} = await server.ssrLoadModule('/Modules/Cash/resources/js/CashApp/expenses/ExpenseCreateForm.vue')
    let expenseFormState
    const expenseSetup = ExpenseForm.setup
    ExpenseForm.setup = (props, context) => {
        expenseFormState = expenseSetup(props, context)
        return expenseFormState
    }
    const expenseApp = createSSRApp(ExpenseForm, initialExpenseForm.props)
    expenseApp.use(PrimeVue)
    expenseApp.use(ToastService)
    const expenseHtml = await renderToString(expenseApp)
    ExpenseForm.setup = expenseSetup
    assert.ok(expenseHtml.includes('type="file"'))
    assert.ok(expenseHtml.includes('Выбрать файлы'))
    assert.ok(expenseHtml.includes('Файлы'))
    await expenseFormState.submitForm()
    assert.ok(expenseFormState.errors.cashbox_id)
    assert.equal(expenseFormState.submitting.value, false)
    const formProps = Vue.reactive({...initialExpenseForm.props})
    const uploadCalls = []
    formProps.wire = {
        uploadMultiple: (field, files, resolve) => { uploadCalls.push(['upload', field, files]); resolve() },
        addExpense: async payload => { uploadCalls.push(['save', payload]); return 'success' },
    }
    const renderer = Vue.createRenderer({createComment: () => ({}), insert() {}, remove() {}, parentNode: () => ({}), nextSibling: () => null})
    const FormUnderTest = {
        ...ExpenseForm,
        setup(props, context) { expenseFormState = expenseSetup(props, context); return expenseFormState },
        render: () => null,
    }
    const formHarness = renderer.createApp({render: () => Vue.h(FormUnderTest, formProps)})
    formHarness.provide(Vue.ssrContextKey, {})
    formHarness.use(ToastService)
    formHarness.mount({})
    expenseFormState.form.amount = 100
    expenseFormState.form.category_id = 4
    expenseFormState.form.note = 'Receipt'
    const receipt = {name: 'receipt.pdf'}
    expenseFormState.onFilesChanged([receipt])
    formProps.cashbox_id = 2
    await nextTick()
    assert.equal(expenseFormState.form.note, 'Receipt')
    assert.deepEqual(expenseFormState.selectedFiles.value, [receipt])
    await expenseFormState.submitForm()
    assert.equal(uploadCalls[0][0], 'upload')
    assert.equal(uploadCalls[1][0], 'save')
    assert.equal(uploadCalls[1][1].cashbox_id, 2)
    formHarness.unmount()
    state.createDialog.value = null
    const cashRows = () => renderNodes().filter(node => node.type === 'tr' && node.props?.class === 'cash-selectable')
    assert.equal(cashRows().length, 2)
    cashRows()[0].props.onClick()
    assert.equal(state.activeCashbox.value, 1)
    assert.equal(cashRows()[0].props['aria-selected'], true)
    assert.equal(state.activeCashboxName.value, 'Банк')
    assert.equal(state.selectedTotals.value.balance_end[1], 130.25)
    assert.equal(state.filteredIncomes.value.length, 3)
    assert.ok(state.recentSections.value[0].rows.every(row => Number(row.cashbox_id) === 1))
    assert.ok(state.recentSections.value[1].rows.every(row => Number(row.cashbox_id) === 1))
    assert.deepEqual(state.expenseGrandTotals.value, {uzs: 25.25, usd: 2})
    assert.equal(state.summaries.value.length, 2, 'Other cashboxes remain available for selection')

    for (const type of ['income', 'expense']) {
        state.transactionDialog.value = type
        const dialog = renderNodes().find(node => node.type === 'Dialog')
        const table = nodes(dialog).find(node => node.type === (type === 'income' ? 'IncomesTable' : 'ExpensesTable'))
        assert.equal(table.props.cashbox_id, 1)
        assert.ok(table.props[type === 'income' ? 'incomes' : 'expenses'].every(row => Number(row.cashbox_id) === 1))
        state.openCreate(type)
        assert.equal(state.selectedCashbox.value, 1)
        const createDialog = renderNodes().filter(node => node.type === 'Dialog')[1]
        const createForm = nodes(createDialog).find(node => node.type === (type === 'income' ? 'IncomeCreateForm' : 'ExpenseCreateForm'))
        assert.equal(createForm.props.cashbox_id, 1)
    }
    await state.transactionSaved()
    assert.equal(state.activeCashbox.value, 1, 'Saving and refreshing preserve selection')
    assert.equal(state.filteredIncomes.value.length, 3)
    cashRows()[1].props.onClick()
    assert.equal(state.activeCashbox.value, 2)
    assert.equal(state.filteredIncomes.value.length, 2)
    assert.equal(state.filteredExpenses.value.length, 1)
    assert.deepEqual(state.expenseGrandTotals.value, {uzs: 10, usd: 0})
    state.openCreate('expense')
    assert.equal(state.selectedCashbox.value, 2)
    const keyEvent = {key: 'Enter', preventDefault() {}}
    for (const handler of cashRows()[0].props.onKeydown) handler(keyEvent)
    assert.equal(state.activeCashbox.value, 1, 'Keyboard selection works too')
    cashRows()[0].props.onClick()
    assert.equal(state.activeCashbox.value, null, 'Clicking the selected row clears selection')
    assert.ok(cashRows().every(row => row.props['aria-selected'] === false))
    assert.equal(state.filteredIncomes.value.length, 5)
    assert.equal(state.filteredExpenses.value.length, expenseTransactions.length)
    assert.deepEqual(state.selectedTotals.value, state.totals.value)
    assert.deepEqual(state.expenseGrandTotals.value, {uzs: 35.25, usd: 2})
    state.openCreate('income')
    assert.equal(state.selectedCashbox.value, null)
    cashRows()[0].props.onClick()
    const reset = renderNodes().find(node => node.type === 'button' && node.children === 'Все кассы')
    reset.props.onClick()
    assert.equal(state.activeCashbox.value, null)
    assert.equal(state.filteredIncomes.value.length, 5)
    assert.equal(state.filteredExpenses.value.length, expenseTransactions.length)
    assert.deepEqual(state.selectedTotals.value, state.totals.value)
    assert.deepEqual(state.expenseGrandTotals.value, {uzs: 35.25, usd: 2})

    state.openCreate('income')
    assert.equal(state.createDialog.value, 'income')
    assert.equal(state.selectedCashbox.value, null)
    state.selectedCashbox.value = 1
    await state.transactionSaved()
    assert.equal(state.createDialog.value, null)

    state.selectCashbox(2)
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
    assert.equal(state.activeCashbox.value, 2, 'Changing dates and sorting preserves selection')
    assert.equal(state.filteredIncomes.value.length, 2)
    fail = true
    const originalError = console.error
    console.error = () => {}
    await state.fetchBalances()
    console.error = originalError
    assert.ok(state.loadError.value.includes('Не удалось загрузить'))
    assert.equal(state.loading.value, false)
    assert.equal(state.activeCashbox.value, 2, 'Failed refreshes preserve selection')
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
    state.incomes.value = []
    state.expenses.value = []
    assert.equal(state.selectedTotals.value, undefined)
    assert.equal(state.filteredIncomes.value.length, 0)
    assert.equal(state.filteredExpenses.value.length, 0)
    assert.deepEqual(state.expenseGrandTotals.value, {uzs: 0, usd: 0})
    state.openCreate('income')
    assert.equal(state.selectedCashbox.value, 2, 'Empty periods still allow creating a transaction in the selected cashbox')
    assert.doesNotThrow(renderNodes)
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
