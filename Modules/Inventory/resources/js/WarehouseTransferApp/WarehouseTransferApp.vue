<script setup>
import {categoryOptions, changeItemCategory, goodsForCategory} from '../../../../../resources/js/shared/goodCategories.js'
import {computed, nextTick, onMounted, onUnmounted, ref} from 'vue'
import {useToast} from 'primevue/usetoast'
import Toast from 'primevue/toast'
import Dialog from 'primevue/dialog'
import Select from 'primevue/select'
import DatePicker from 'primevue/datepicker'
import Textarea from 'primevue/textarea'
import InputNumber from 'primevue/inputnumber'
import InputText from 'primevue/inputtext'
import Button from 'primevue/button'
import Checkbox from 'primevue/checkbox'

const OPEN_EVENT = 'open-warehouse-transfer-dialog'

const props = defineProps({
    wire: Object,
    wireId: String,
    mingleData: {type: Object, default: () => ({})},
})

const toast = useToast()

const goods = props.mingleData.goods || []
const goodsById = new Map(goods.map(good => [good.id, good]))
const categories = categoryOptions(props.mingleData.categories || [])
const allGoodOptions = goodsForCategory(goods, null)
const warehouseOptions = (props.mingleData.warehouses || []).map(warehouse => ({label: warehouse.name, value: warehouse.id}))

function parseDate(value) {
    const [year, month, day] = String(value || '').split('-').map(Number)

    return year ? new Date(year, month - 1, day) : new Date()
}

function formatDate(value) {
    if (!value) {
        return null
    }

    const month = String(value.getMonth() + 1).padStart(2, '0')
    const day = String(value.getDate()).padStart(2, '0')

    return `${value.getFullYear()}-${month}-${day}`
}

let nextRowKey = 1

function newRow(attributes = {}) {
    return {key: nextRowKey++, category_id: null, item_id: null, amount: 1, ...attributes}
}

const visible = ref(false)
const fromWarehouseId = ref(null)
const toWarehouseId = ref(null)
const date = ref(parseDate(props.mingleData.defaultDate))
const note = ref('')
const rows = ref([newRow()])
const createAnother = ref(false)
const saving = ref(false)
const importing = ref(false)
const errors = ref({})
const invalidRowKeys = ref(new Set())
const quickAddGoodId = ref(null)
const showBarcodeInput = ref(false)
const barcodeInput = ref('')
const barcodeField = ref(null)
const importInput = ref(null)
const scannedBarcodes = new Set()

const fromOptions = computed(() => warehouseOptions.map(option => ({...option, disabled: option.value === toWarehouseId.value})))
const toOptions = computed(() => warehouseOptions.map(option => ({...option, disabled: option.value === fromWarehouseId.value})))
const filledRows = computed(() => rows.value.filter(row => row.item_id))
const totalAmount = computed(() => filledRows.value.reduce((sum, row) => sum + (Number(row.amount) || 0), 0))
const formatNumber = value => new Intl.NumberFormat('ru-RU').format(value)

function goodOptions(row) {
    return goodsForCategory(goods, row.category_id, row.item_id)
}

function resetDocument(keepWarehouses = false) {
    if (!keepWarehouses) {
        fromWarehouseId.value = null
        toWarehouseId.value = null
        date.value = parseDate(props.mingleData.defaultDate)
    }

    note.value = ''
    rows.value = [newRow()]
    errors.value = {}
    invalidRowKeys.value = new Set()
    quickAddGoodId.value = null
    showBarcodeInput.value = false
    barcodeInput.value = ''
    scannedBarcodes.clear()
}

function open() {
    resetDocument()
    visible.value = true
}

function close() {
    visible.value = false
}

onMounted(() => window.addEventListener(OPEN_EVENT, open))
onUnmounted(() => window.removeEventListener(OPEN_EVENT, open))

function addGood(goodId, amount = 1) {
    const good = goodsById.get(goodId)

    if (!good) {
        return false
    }

    const existingRow = rows.value.find(row => row.item_id === good.id)
    if (existingRow) {
        existingRow.amount = (Number(existingRow.amount) || 0) + amount

        return true
    }

    const emptyRow = rows.value.find(row => !row.item_id)
    if (emptyRow) {
        Object.assign(emptyRow, {category_id: good.category_id, item_id: good.id, amount})

        return true
    }

    rows.value.push(newRow({category_id: good.category_id, item_id: good.id, amount}))

    return true
}

function addRow() {
    rows.value.push(newRow())
}

function duplicateRow(index) {
    const {category_id, item_id, amount} = rows.value[index]

    rows.value.splice(index + 1, 0, newRow({category_id, item_id, amount}))
}

function removeRow(index) {
    rows.value.splice(index, 1)
}

function changeRowCategory(row, categoryId) {
    changeItemCategory(row, categoryId, goods)
}

function changeRowGood(row) {
    const good = goodsById.get(row.item_id)

    if (good) {
        row.category_id = good.category_id
    }
}

async function quickAddGood(goodId) {
    addGood(goodId)
    await nextTick()
    quickAddGoodId.value = null
}

async function toggleBarcodeInput() {
    showBarcodeInput.value = !showBarcodeInput.value

    if (showBarcodeInput.value) {
        await nextTick()
        barcodeField.value?.$el?.focus()
    }
}

async function scanBarcode() {
    const barcode = barcodeInput.value.trim()
    barcodeInput.value = ''

    if (!barcode) {
        return
    }

    if (scannedBarcodes.has(barcode)) {
        toast.add({severity: 'warn', summary: 'Этот штрих-код уже добавлен', detail: barcode, life: 3000})

        return
    }

    try {
        const result = await props.wire.scanBarcode(barcode)

        if (!result.found || !addGood(result.item_id, result.amount)) {
            toast.add({severity: 'warn', summary: 'Товар не найден', detail: barcode, life: 4000})

            return
        }

        scannedBarcodes.add(barcode)
        toast.add({severity: 'success', summary: goodsById.get(result.item_id).name, detail: `+${result.amount} шт`, life: 2000})
    } catch (error) {
        toast.add({severity: 'error', summary: 'Ошибка сканирования', detail: error.message, life: 4000})
    }
}

function uploadImportFile(file) {
    return new Promise((resolve, reject) => {
        props.wire.upload('importFile', file, resolve, () => reject(new Error('Не удалось загрузить файл')))
    })
}

async function importFile(event) {
    const file = event.target.files?.[0]
    event.target.value = ''

    if (!file) {
        return
    }

    importing.value = true

    try {
        await uploadImportFile(file)
        const result = await props.wire.importItems()

        if (result.errors) {
            toast.add({severity: 'error', summary: 'Ошибка импорта', detail: Object.values(result.errors)[0]?.[0], life: 5000})

            return
        }

        result.rows.forEach(row => addGood(row.item_id, row.amount))
        toast.add({severity: result.rows.length ? 'success' : 'warn', summary: `Импортировано строк: ${result.rows.length}`, life: 3000})

        if (result.skipped.length) {
            const hidden = result.skipped.length - 5
            const detail = result.skipped.slice(0, 5).join('; ') + (hidden > 0 ? `; …и ещё ${hidden}` : '')
            toast.add({severity: 'warn', summary: `Пропущено строк: ${result.skipped.length}`, detail, life: 8000})
        }
    } catch (error) {
        toast.add({severity: 'error', summary: 'Ошибка импорта', detail: error.message, life: 5000})
    } finally {
        importing.value = false
    }
}

function validate() {
    const found = {}
    const invalidKeys = new Set()

    if (!fromWarehouseId.value) {
        found.from = 'Выберите склад, откуда перемещаются товары.'
    }
    if (!toWarehouseId.value) {
        found.to = 'Выберите склад, куда перемещаются товары.'
    } else if (toWarehouseId.value === fromWarehouseId.value) {
        found.to = 'Склад отправителя и склад получателя должны отличаться.'
    }
    if (!date.value) {
        found.date = 'Укажите дату перемещения.'
    }

    for (const row of rows.value) {
        const amount = Number(row.amount)
        if (!row.item_id || !Number.isInteger(amount) || amount < 1) {
            invalidKeys.add(row.key)
        }
    }

    if (rows.value.length === 0) {
        found.rows = 'Добавьте хотя бы один товар.'
    } else if (invalidKeys.size > 0) {
        found.rows = 'Выберите товар и укажите количество во всех строках или удалите пустые строки.'
    }

    errors.value = found
    invalidRowKeys.value = invalidKeys

    return Object.keys(found).length === 0
}

function applyServerErrors(serverErrors = {}) {
    const rowError = Object.entries(serverErrors).find(([field]) => field.startsWith('rows'))
    const invalidKeys = new Set()

    for (const field of Object.keys(serverErrors)) {
        const index = field.match(/^rows\.(\d+)\./)?.[1]
        if (index !== undefined && rows.value[index]) {
            invalidKeys.add(rows.value[index].key)
        }
    }

    errors.value = {
        from: serverErrors.fromWarehouseId?.[0],
        to: serverErrors.toWarehouseId?.[0],
        date: serverErrors.date?.[0],
        note: serverErrors.note?.[0],
        rows: rowError?.[1]?.[0],
    }
    invalidRowKeys.value = invalidKeys
}

async function save() {
    if (!validate()) {
        toast.add({severity: 'warn', summary: 'Проверьте документ', detail: Object.values(errors.value)[0], life: 4000})

        return
    }

    saving.value = true

    try {
        const payload = rows.value.map(row => ({item_id: row.item_id, amount: Number(row.amount)}))
        const result = await props.wire.save(formatDate(date.value), fromWarehouseId.value, toWarehouseId.value, note.value.trim() || null, payload)

        if (!result.success) {
            applyServerErrors(result.errors)
            toast.add({severity: 'error', summary: result.message, life: 5000})

            return
        }

        toast.add({severity: 'success', summary: result.message, life: 3000})
        props.wire.$parent?.$refresh()

        if (createAnother.value) {
            resetDocument(true)
        } else {
            close()
        }
    } catch (error) {
        toast.add({severity: 'error', summary: 'Ошибка сохранения', detail: error.message, life: 5000})
    } finally {
        saving.value = false
    }
}
</script>

<template>
    <div class="warehouse-transfer-app">
        <Dialog v-model:visible="visible" modal :draggable="false" class="wt-dialog w-[96vw] max-w-[80rem]"
                :pt="{footer: {class: 'wt-dialog-footer'}}">
            <template #header>
                <div class="flex items-center gap-4">
                    <span class="wt-tile wt-tone-blue size-12 text-xl"><i class="pi pi-arrow-right" aria-hidden="true"/></span>
                    <div>
                        <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">Перемещение между складами</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Создайте документ на перемещение товаров между складами</p>
                    </div>
                </div>
            </template>

            <div class="flex flex-col gap-4">
                <div class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)_minmax(0,0.8fr)]">
                    <section class="wt-card">
                        <span class="wt-tile wt-tone-blue size-10"><i class="pi pi-warehouse" aria-hidden="true"/></span>
                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <label for="wt-from-warehouse" class="wt-label">Из склада (откуда)<span class="text-red-500">*</span></label>
                            <Select v-model="fromWarehouseId" :options="fromOptions" optionLabel="label" optionValue="value"
                                    optionDisabled="disabled" inputId="wt-from-warehouse" placeholder="Выберите склад"
                                    :invalid="!!errors.from" filter fluid/>
                            <small v-if="errors.from" class="wt-error">{{ errors.from }}</small>
                        </div>
                    </section>

                    <div class="hidden items-center lg:flex" aria-hidden="true">
                        <span class="wt-tile wt-tone-blue size-10"><i class="pi pi-arrow-right"/></span>
                    </div>

                    <section class="wt-card">
                        <span class="wt-tile wt-tone-green size-10"><i class="pi pi-warehouse" aria-hidden="true"/></span>
                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <label for="wt-to-warehouse" class="wt-label">На склад (куда)<span class="text-red-500">*</span></label>
                            <Select v-model="toWarehouseId" :options="toOptions" optionLabel="label" optionValue="value"
                                    optionDisabled="disabled" inputId="wt-to-warehouse" placeholder="Выберите склад"
                                    :invalid="!!errors.to" filter fluid/>
                            <small v-if="errors.to" class="wt-error">{{ errors.to }}</small>
                        </div>
                    </section>

                    <section class="wt-card">
                        <span class="wt-tile wt-tone-blue size-10"><i class="pi pi-calendar" aria-hidden="true"/></span>
                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <label for="wt-date" class="wt-label">Дата перемещения<span class="text-red-500">*</span></label>
                            <DatePicker v-model="date" inputId="wt-date" dateFormat="dd.mm.yy" showIcon iconDisplay="input"
                                        :invalid="!!errors.date" fluid/>
                            <small v-if="errors.date" class="wt-error">{{ errors.date }}</small>
                        </div>
                    </section>
                </div>

                <section class="wt-card">
                    <span class="wt-tile wt-tone-blue size-10"><i class="pi pi-file" aria-hidden="true"/></span>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="wt-note" class="wt-label">Примечание</label>
                        <Textarea v-model="note" id="wt-note" rows="2" autoResize placeholder="Введите примечание (необязательно)"
                                  :invalid="!!errors.note" fluid/>
                        <small v-if="errors.note" class="wt-error">{{ errors.note }}</small>
                    </div>
                </section>

                <section class="wt-panel">
                    <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <h3 class="flex items-center gap-3 text-lg font-bold text-slate-900 dark:text-white">
                            <i class="pi pi-box text-2xl text-blue-600 dark:text-blue-400" aria-hidden="true"/>
                            Товары для перемещения
                        </h3>
                        <div class="flex flex-wrap items-center gap-2">
                            <Button label="Добавить по штрих-коду" icon="pi pi-barcode" severity="secondary" outlined
                                    :aria-pressed="showBarcodeInput" @click="toggleBarcodeInput"/>
                            <Select v-model="quickAddGoodId" :options="allGoodOptions" optionLabel="label" optionValue="value"
                                    placeholder="Добавить товар" aria-label="Добавить товар" filter class="w-56"
                                    @update:modelValue="value => value && quickAddGood(value)"/>
                        </div>
                    </div>

                    <div v-if="showBarcodeInput" class="flex flex-wrap items-center gap-2 px-4 pb-4">
                        <i class="pi pi-barcode text-slate-500" aria-hidden="true"/>
                        <InputText ref="barcodeField" v-model="barcodeInput" aria-label="Штрих-код"
                                   placeholder="Отсканируйте или введите штрих-код и нажмите Enter" class="min-w-0 flex-1"
                                   @keydown.enter.prevent="scanBarcode"/>
                        <Button icon="pi pi-times" severity="secondary" text rounded aria-label="Скрыть поле штрих-кода"
                                @click="toggleBarcodeInput"/>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="wt-table w-full min-w-[820px] text-sm">
                            <thead>
                                <tr>
                                    <th scope="col" class="w-12">№</th>
                                    <th scope="col" class="w-[24%]">Категория</th>
                                    <th scope="col">Товар</th>
                                    <th scope="col" class="w-48 text-center">Количество</th>
                                    <th scope="col" class="w-24">Ед. изм.</th>
                                    <th scope="col" class="w-28 text-center">Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(row, index) in rows" :key="row.key">
                                    <td class="text-slate-600 dark:text-slate-300">{{ index + 1 }}</td>
                                    <td>
                                        <Select :modelValue="row.category_id" :options="categories" optionLabel="label" optionValue="value"
                                                placeholder="Все категории" :aria-label="`Категория, строка ${index + 1}`"
                                                filter showClear fluid @update:modelValue="value => changeRowCategory(row, value)"/>
                                    </td>
                                    <td>
                                        <Select v-model="row.item_id" :options="goodOptions(row)" optionLabel="label" optionValue="value"
                                                placeholder="Выберите товар" :aria-label="`Товар, строка ${index + 1}`"
                                                :invalid="invalidRowKeys.has(row.key) && !row.item_id" filter fluid
                                                @change="changeRowGood(row)"/>
                                    </td>
                                    <td>
                                        <InputNumber v-model="row.amount" :inputId="`wt-amount-${row.key}`" :min="1" :step="1"
                                                     :useGrouping="false" showButtons buttonLayout="horizontal"
                                                     incrementIcon="pi pi-plus" decrementIcon="pi pi-minus" inputClass="text-center"
                                                     :aria-label="`Количество, строка ${index + 1}`"
                                                     :invalid="invalidRowKeys.has(row.key) && !(row.amount >= 1)" fluid/>
                                    </td>
                                    <td class="text-slate-600 dark:text-slate-300">шт</td>
                                    <td>
                                        <div class="flex items-center justify-center gap-1">
                                            <Button icon="pi pi-clone" text rounded :aria-label="`Дублировать строку ${index + 1}`"
                                                    title="Дублировать строку" @click="duplicateRow(index)"/>
                                            <Button icon="pi pi-trash" severity="danger" text rounded :aria-label="`Удалить строку ${index + 1}`"
                                                    title="Удалить строку" @click="removeRow(index)"/>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="!rows.length">
                                    <td colspan="6" class="py-8 text-center text-slate-500 dark:text-slate-400">
                                        Добавьте товары вручную, по штрих-коду или из Excel
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <small v-if="errors.rows" class="wt-error block px-4 pt-3">{{ errors.rows }}</small>

                    <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <Button label="Добавить строку" icon="pi pi-plus" outlined @click="addRow"/>
                            <Button label="Импорт из Excel" icon="pi pi-file-excel" severity="secondary" outlined :loading="importing"
                                    title="Колонки: Товар (название или ID), Количество" @click="importInput?.click()"/>
                            <input ref="importInput" type="file" accept=".xlsx,.xls,.csv" class="hidden" @change="importFile">
                        </div>
                        <div class="wt-summary flex flex-wrap items-center gap-3 rounded-lg px-4 py-2.5 text-sm">
                            <span class="flex items-center gap-2">
                                <i class="pi pi-box text-blue-600 dark:text-blue-400" aria-hidden="true"/>
                                Всего позиций: <strong class="text-base text-blue-700 dark:text-blue-300">{{ filledRows.length }}</strong>
                            </span>
                            <span class="h-5 w-px bg-slate-300 dark:bg-slate-600" aria-hidden="true"/>
                            <span class="flex items-center gap-2">
                                <i class="pi pi-objects-column text-blue-600 dark:text-blue-400" aria-hidden="true"/>
                                Общее количество: <strong class="text-lg text-blue-700 dark:text-blue-300">{{ formatNumber(totalAmount) }} шт</strong>
                            </span>
                        </div>
                    </div>
                </section>
            </div>

            <template #footer>
                <div class="flex w-full flex-wrap items-center justify-between gap-3">
                    <label for="wt-create-another" class="flex cursor-pointer items-center gap-3 text-sm text-slate-700 dark:text-slate-200">
                        <Checkbox v-model="createAnother" inputId="wt-create-another" binary/>
                        Создать и еще один документ
                    </label>
                    <div class="flex flex-wrap items-center gap-2">
                        <Button label="Отмена" severity="secondary" outlined :disabled="saving" @click="close"/>
                        <Button label="Создать перемещение" icon="pi pi-check" :loading="saving" @click="save"/>
                    </div>
                </div>
            </template>
        </Dialog>

        <Toast/>
    </div>
</template>

<style scoped>
.wt-card {
    display: flex;
    gap: 0.875rem;
    min-width: 0;
    padding: 1rem;
    border: 1px solid #e5ecf6;
    border-radius: 0.75rem;
    background: #fff;
}

.wt-panel {
    border: 1px solid #e5ecf6;
    border-radius: 0.75rem;
    background: #fff;
    overflow: hidden;
}

.wt-tile {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    border-radius: 0.75rem;
    color: var(--wt-accent);
    background: var(--wt-tint);
}

.wt-tone-blue { --wt-accent: #2563eb; --wt-tint: #eaf2ff; }
.wt-tone-green { --wt-accent: #16a34a; --wt-tint: #e8f8ee; }

.wt-label {
    font-size: 0.875rem;
    font-weight: 600;
    color: #0f172a;
}

.wt-error {
    font-size: 0.75rem;
    color: #dc2626;
}

.wt-table th {
    padding: 0.75rem;
    background: #f3f6fc;
    color: #0f172a;
    font-weight: 600;
    text-align: left;
    white-space: nowrap;
}

.wt-table td {
    padding: 0.5rem 0.75rem;
    border-top: 1px solid #e5ecf6;
    vertical-align: middle;
}

.wt-table th.text-center { text-align: center; }

.wt-summary {
    border: 1px solid #dceaff;
    background: #f1f6ff;
    color: #334155;
}

:global(.wt-dialog-footer) {
    border-top: 1px solid #e5ecf6;
    padding-top: 1rem !important;
}

/* `.dark` sits on <html>, so a plain ancestor selector keeps the scoped attribute on the element itself. */
.dark .wt-card,
.dark .wt-panel {
    border-color: #334155;
    background: #182235;
}

.dark .wt-tone-blue { --wt-accent: #70aaff; --wt-tint: #1e3a5f; }
.dark .wt-tone-green { --wt-accent: #65df93; --wt-tint: #173c2a; }
.dark .wt-label { color: #f1f5f9; }
.dark .wt-error { color: #f87171; }
.dark .wt-table th { background: #202d42; color: #e2e8f0; }
.dark .wt-table td { border-color: #334155; }
.dark .wt-summary { border-color: #1e3a5f; background: #172a45; color: #cbd5e1; }
:global(.dark .wt-dialog-footer) { border-color: #334155; }
</style>
