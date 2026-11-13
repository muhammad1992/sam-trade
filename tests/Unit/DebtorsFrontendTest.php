<?php

use Symfony\Component\Process\Process;

it('renders the PrimeVue table and filters real component state', function () {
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
    const {default: Component} = await server.ssrLoadModule('/Modules/Trade/resources/js/DebtorsApp/DebtorsApp.vue')
    let state
    const setup = Component.setup
    Component.setup = (props, context) => (state = setup(props, context))
    const rows = [
        {id: 1, customer_id: 1, name: 'Alpha', uzs_balance: 120, usd_balance: 0, debt_date: '2026-10-01', last_payment_date: null, url: '/customers/1', payment_url: '/customers/1?action=add_payment'},
        {id: 2, customer_id: 2, name: 'Beta', uzs_balance: 40, usd_balance: 20, debt_date: '2026-11-02', last_payment_date: '2026-11-10'},
        {id: -3, customer_id: null, name: 'Walk-in order', uzs_balance: 0, usd_balance: 30, debt_date: '2026-11-05'},
    ]
    let exportedIds
    const app = createSSRApp(Component, {mingleData: {rows, summary: {customers: 2, orders: 1, uzs: 160, usd: 50}}, wire: {exportDebtors: async ids => { exportedIds = ids }}})
    app.use(PrimeVue)
    app.use(ToastService)
    const html = await renderToString(app)
    assert.equal((html.match(/<article\b/g) || []).length, 4)
    for (const label of ['Общая задолженность', 'Количество должников', 'Заказы без клиента', 'Получено за месяц']) {
        assert.ok(html.includes(label))
    }
    assert.ok(html.includes('Alpha') && html.includes('Долг (UZS)') && html.includes('Итого:'))
    assert.ok(html.includes('Дата долга') && html.includes('Период долга'))
    assert.ok(!html.includes('Первый долг') && !html.includes('первого долга'))
    assert.ok(!html.includes('Статус') && !html.includes('Акт сверки') && !html.includes('Добавить долг'))
    assert.ok(!html.includes('p-button-outlined'))
    assert.deepEqual(state.filteredRows.value.map(row => row.id), [1, 2, -3])
    assert.deepEqual(state.totals.value, {uzs: 160, usd: 50})
    state.search.value = ' ALPHA '
    assert.deepEqual(state.filteredRows.value.map(row => row.id), [1])
    state.resetFilters()
    state.currency.value = 'usd_balance'
    assert.deepEqual(state.filteredRows.value.map(row => row.id), [2, -3])
    assert.deepEqual(state.totals.value, {uzs: 40, usd: 50})
    await state.exportDebtors()
    assert.deepEqual(exportedIds, [2, -3])
    assert.equal(state.exporting.value, false)
    state.group.value = 'orders'
    assert.deepEqual(state.filteredRows.value.map(row => row.id), [-3])
    state.resetFilters()
    state.period.value = [new Date(2026, 10, 2), new Date(2026, 10, 2)]
    assert.deepEqual(state.filteredRows.value.map(row => row.id), [2])
    state.resetFilters()
    state.sort.value = 'usd_balance'
    assert.deepEqual(state.filteredRows.value.map(row => row.id), [-3, 2, 1])
    state.search.value = 'missing'
    assert.equal(state.filteredRows.value.length, 0)
    assert.deepEqual(state.totals.value, {uzs: 0, usd: 0})
    console.log('PrimeVue rendering, search, currency, groups, period, sorting, totals and export passed')
} finally {
    await server.close()
}
JS;

    $process = new Process(['node', '--input-type=module', '-e', $script], dirname(__DIR__, 2));
    $process->setTimeout(60);
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});

it('uses the Filament palette for PrimeVue button states in both modes', function () {
    $script = <<<'JS'
import assert from 'node:assert/strict'
import {usePreset, $dt} from '@primeuix/themes'
import preset from './Modules/Trade/resources/js/DebtorsApp/theme.js'

usePreset(preset)
assert.equal($dt('button.secondary.background').value.light.value, '#ffffff')
assert.notEqual($dt('button.secondary.background').value.dark.value, '#ffffff')
for (const mode of ['light', 'dark']) {
    assert.equal($dt('button.primary.background').value[mode].value, 'var(--primary-600)')
    assert.equal($dt('button.primary.border.color').value[mode].value, 'var(--primary-600)')
    assert.equal($dt('button.primary.hover.background').value[mode].value, 'var(--primary-500)')
    assert.equal($dt('button.primary.active.background').value[mode].value, 'var(--primary-700)')
    assert.equal($dt('button.primary.color').value[mode].value, '#ffffff')
}
for (const [mode, background, hoverBackground, color, hoverColor] of [
    ['light', 400, 300, 900, 800],
    ['dark', 600, 500, 950, 950],
]) {
    assert.equal($dt('button.success.background').value[mode].value, `var(--success-${background})`)
    assert.equal($dt('button.success.border.color').value[mode].value, `var(--success-${background})`)
    assert.equal($dt('button.success.hover.background').value[mode].value, `var(--success-${hoverBackground})`)
    assert.equal($dt('button.success.color').value[mode].value, `var(--success-${color})`)
    assert.equal($dt('button.success.hover.color').value[mode].value, `var(--success-${hoverColor})`)
}
JS;

    $process = new Process(['node', '--input-type=module', '-e', $script], dirname(__DIR__, 2));
    $process->setTimeout(30);
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});
