<?php

use Symfony\Component\Process\Process;

it('builds, validates and saves a warehouse transfer document in the dialog', function () {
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
    const {default: Component} = await server.ssrLoadModule('/Modules/Inventory/resources/js/WarehouseTransferApp/WarehouseTransferApp.vue')
    const saves = []
    const uploads = []
    let saveResult = {success: true, message: 'Перемещение создано: 2 поз.'}
    let refreshes = 0
    const wire = {
        $parent: {$refresh: () => { refreshes++ }},
        save: async (...args) => { saves.push(args); return saveResult },
        scanBarcode: async barcode => barcode === 'C-BOX' ? {found: true, item_id: 2, amount: 3} : {found: false},
        upload: (name, file, resolve) => { uploads.push([name, file.name]); resolve() },
        importItems: async () => ({rows: [{item_id: 1, amount: 4}], skipped: ['Строка 3: товар «X» не найден']}),
    }
    let state
    const setup = Component.setup
    Component.setup = (props, context) => (state = setup(props, context))
    const app = createSSRApp(Component, {wire, mingleData: {
        defaultDate: '2026-11-14',
        warehouses: [{id: 1, name: 'Склад Офис Паст'}, {id: 2, name: 'Склад Офис Боло'}],
        categories: [{id: 7, name: 'KAIFA'}, {id: 8, name: 'Пломбы'}],
        goods: [
            {id: 1, name: '1-Фазный MA110P', category_id: 7},
            {id: 2, name: '80A 3-Фазный MA309P', category_id: 7},
            {id: 3, name: 'Пломба', category_id: 8},
        ],
    }})
    app.use(PrimeVue)
    app.use(ToastService)
    await renderToString(app)
    const rowState = () => state.rows.value.map(row => [row.item_id, row.amount, row.category_id])

    state.open()
    assert.equal(state.visible.value, true)
    assert.deepEqual(rowState(), [[null, 1, null]])

    await state.save()
    assert.equal(saves.length, 0)
    assert.ok(state.errors.value.from && state.errors.value.to && state.errors.value.rows)
    assert.ok(state.invalidRowKeys.value.has(state.rows.value[0].key))

    state.addGood(1)
    state.addGood(1, 2)
    assert.deepEqual(rowState(), [[1, 3, 7]])

    state.barcodeInput.value = 'C-BOX'
    await state.scanBarcode()
    state.barcodeInput.value = 'C-BOX'
    await state.scanBarcode()
    state.barcodeInput.value = 'UNKNOWN'
    await state.scanBarcode()
    assert.deepEqual(rowState(), [[1, 3, 7], [2, 3, 7]])
    assert.equal(state.barcodeInput.value, '')

    const fileInput = {files: [{name: 'transfer.xlsx'}], value: 'transfer.xlsx'}
    await state.importFile({target: fileInput})
    assert.deepEqual(uploads, [['importFile', 'transfer.xlsx']])
    assert.equal(fileInput.value, '')
    assert.deepEqual(rowState(), [[1, 7, 7], [2, 3, 7]])
    assert.equal(state.importing.value, false)

    state.duplicateRow(1)
    assert.deepEqual(rowState(), [[1, 7, 7], [2, 3, 7], [2, 3, 7]])
    assert.notEqual(state.rows.value[1].key, state.rows.value[2].key)
    state.removeRow(2)

    state.addRow()
    const extraRow = state.rows.value[2]
    extraRow.item_id = 3
    state.changeRowGood(extraRow)
    assert.equal(extraRow.category_id, 8)
    assert.deepEqual(state.goodOptions(extraRow).map(option => option.value), [3])
    state.changeRowCategory(extraRow, 7)
    assert.equal(extraRow.item_id, null)
    assert.deepEqual(state.goodOptions(extraRow).map(option => option.value), [1, 2])
    assert.equal(state.rows.value[0].item_id, 1)
    state.removeRow(2)

    assert.equal(state.filledRows.value.length, 2)
    assert.equal(state.totalAmount.value, 10)

    state.fromWarehouseId.value = 1
    state.toWarehouseId.value = 1
    assert.equal(state.toOptions.value.find(option => option.value === 1).disabled, true)
    await state.save()
    assert.equal(saves.length, 0)
    assert.equal(state.errors.value.to, 'Склад отправителя и склад получателя должны отличаться.')

    state.toWarehouseId.value = 2
    state.note.value = '  Для офиса  '
    state.createAnother.value = true
    await state.save()
    assert.deepEqual(saves[0], ['2026-11-14', 1, 2, 'Для офиса', [{item_id: 1, amount: 7}, {item_id: 2, amount: 3}]])
    assert.equal(refreshes, 1)
    assert.equal(state.visible.value, true)
    assert.deepEqual(rowState(), [[null, 1, null]])
    assert.equal(state.fromWarehouseId.value, 1)
    assert.equal(state.toWarehouseId.value, 2)
    assert.equal(state.note.value, '')

    state.barcodeInput.value = 'C-BOX'
    await state.scanBarcode()
    assert.deepEqual(rowState(), [[2, 3, 7]])

    saveResult = {success: false, message: 'Выбранный товар не найден.', errors: {'rows.0.item_id': ['Выбранный товар не найден.']}}
    await state.save()
    assert.equal(state.errors.value.rows, 'Выбранный товар не найден.')
    assert.ok(state.invalidRowKeys.value.has(state.rows.value[0].key))
    assert.equal(state.visible.value, true)
    assert.equal(refreshes, 1)

    saveResult = {success: true, message: 'Перемещение создано: 1 поз.'}
    state.createAnother.value = false
    await state.save()
    assert.equal(state.visible.value, false)
    assert.equal(state.saving.value, false)
    assert.equal(refreshes, 2)

    state.open()
    assert.equal(state.fromWarehouseId.value, null)
    assert.deepEqual(rowState(), [[null, 1, null]])
} finally {
    await server.close()
}
JS;

    $process = new Process(['node', '--input-type=module', '-e', $script], dirname(__DIR__, 2));
    $process->setTimeout(60);
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});
