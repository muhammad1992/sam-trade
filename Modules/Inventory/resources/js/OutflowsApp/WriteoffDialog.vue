<script setup>
import {computed, nextTick, ref, watch} from 'vue'
import Button from 'primevue/button'
import DatePicker from 'primevue/datepicker'
import Dialog from 'primevue/dialog'
import InputNumber from 'primevue/inputnumber'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Textarea from 'primevue/textarea'
import {useToast} from 'primevue/usetoast'
import {categoryOptions, changeItemCategory, goodsForCategory} from '@/js/shared/goodCategories.js'
import {formatNumber, parseDateKey, toDateKey} from '@/js/shared/listPage/format.js'

/**
 * Create/edit form of a write-off. Scanned devices are grouped by product; products without
 * a factory number are entered by quantity and need an explicit confirmation before saving.
 */
const props = defineProps({
    wire: Object,
    row: {type: Object, default: null},
    categories: {type: Array, default: () => []},
    goods: {type: Array, default: () => []},
    warehouses: {type: Array, default: () => []},
    today: {type: String, required: true},
})
const emit = defineEmits(['saved'])
const visible = defineModel('visible', {type: Boolean, default: false})
const toast = useToast()

const categoryList = categoryOptions(props.categories)
const goodsById = computed(() => new Map(props.goods.map(good => [good.id, good])))
const categoryNames = new Map(props.categories.map(category => [category.id, category.name]))
const warehouseNames = new Map(props.warehouses.map(warehouse => [warehouse.id, warehouse.name]))

const warehouseId = ref(null)
const date = ref(null)
const note = ref('')
const devices = ref([])
const manualRows = ref([])
const originalDevices = ref([])
const code = ref('')
const codeField = ref(null)
const rejected = ref([])
const pendingScans = ref(0)
const loadingDevices = ref(false)
const loadError = ref('')
const saving = ref(false)
const confirming = ref(false)
const errors = ref({})
let createAnother = false
let nextRowKey = 1
let scanQueue = Promise.resolve()
let session = 0

const editing = computed(() => props.row !== null)
const byQuantity = computed(() => editing.value && !props.row.devices_count)
const canScan = computed(() => !byQuantity.value)
const busy = computed(() => saving.value || loadingDevices.value || pendingScans.value > 0 || !!loadError.value)
const groups = computed(() => {
    const byItem = new Map()
    for (const device of devices.value) {
        if (!byItem.has(device.item_id)) {
            byItem.set(device.item_id, [])
        }
        byItem.get(device.item_id).push(device)
    }
    return [...byItem].map(([itemId, list]) => {
        const good = goodsById.value.get(itemId)
        return {
            itemId,
            name: good?.name ?? '—',
            category: categoryNames.get(good?.category_id) ?? '—',
            devices: list,
            statusOnly: list.filter(device => !device.affects_stock).length,
        }
    })
})
const filledRows = computed(() => manualRows.value.filter(row => row.item_id || row.category_id))
const stockTotal = computed(() => devices.value.filter(device => device.affects_stock).length
    + filledRows.value.reduce((sum, row) => sum + (Number(row.amount) || 0), 0))
const statusOnlyTotal = computed(() => devices.value.filter(device => !device.affects_stock).length)
const isEmpty = computed(() => !devices.value.length && !manualRows.value.length)

const newRow = (values = {}) => ({key: nextRowKey++, category_id: null, item_id: null, amount: null, ...values})
const focusCode = () => nextTick(() => codeField.value?.$el?.focus())

function reset() {
    session++
    devices.value = []
    originalDevices.value = []
    manualRows.value = []
    rejected.value = []
    errors.value = {}
    note.value = ''
    code.value = ''
    loadError.value = ''
    loadingDevices.value = false
    confirming.value = false
}

async function loadDevices() {
    const current = session
    loadingDevices.value = true
    loadError.value = ''
    try {
        const list = await props.wire.writeoffDevices(props.row.id)
        if (current === session) {
            devices.value = list
            originalDevices.value = list
        }
    } catch (error) {
        console.error('Unable to load write-off devices:', error)
        if (current === session) {
            loadError.value = 'Не удалось загрузить заводские номера.'
        }
    } finally {
        if (current === session) {
            loadingDevices.value = false
        }
    }
}

function open() {
    reset()
    warehouseId.value = props.row?.warehouse_id ?? null
    date.value = parseDateKey(props.row?.date ?? props.today)
    if (byQuantity.value) {
        manualRows.value = [newRow({category_id: props.row.category_id, item_id: props.row.item_id, amount: props.row.amount})]
    }
    note.value = props.row?.note ?? ''
    if (editing.value && !byQuantity.value) {
        return loadDevices()
    }
}

watch(visible, value => value ? open() : reset(), {immediate: true})

function addDevices(list) {
    const known = new Set(devices.value.map(device => device.id))
    const otherGood = editing.value ? list.filter(device => device.item_id !== props.row.item_id) : []
    const fresh = list.filter(device => !known.has(device.id) && !otherGood.includes(device))
    devices.value = [...devices.value, ...fresh]
    if (fresh.length) {
        errors.value = {...errors.value, items: undefined}
    }

    return [
        ...otherGood.map(device => ({barcode: device.barcode, reason: 'другой товар, создайте отдельное списание'})),
        ...list.filter(device => known.has(device.id)).map(device => ({barcode: device.barcode, reason: 'уже в списке'})),
    ]
}

async function resolveCode(value, current) {
    // A device removed from this very document is still «Списан» on the server until the form is saved.
    const original = originalDevices.value.find(device => device.barcode.toUpperCase() === value.toUpperCase())
    if (original) {
        rejected.value = addDevices([original])
        return
    }
    try {
        const result = await props.wire.scanWriteoff(value)
        if (current === session) {
            rejected.value = [...result.rejected, ...addDevices(result.devices)]
        }
    } catch (error) {
        console.error('Unable to scan a write-off code:', error)
        if (current === session) {
            rejected.value = [{barcode: value, reason: 'ошибка связи, отсканируйте ещё раз'}]
        }
    }
}

/** Scanners type faster than the server answers, so codes are resolved one after another. */
function scan() {
    const value = code.value.trim()
    code.value = ''
    if (!value) {
        return
    }
    const current = session
    pendingScans.value++
    scanQueue = scanQueue.then(() => current === session ? resolveCode(value, current) : undefined).finally(() => {
        pendingScans.value--
    })
    return scanQueue
}

function removeDevice(id) {
    devices.value = devices.value.filter(device => device.id !== id)
}

function removeGroup(itemId) {
    devices.value = devices.value.filter(device => device.item_id !== itemId)
}

function changeGood(row) {
    row.category_id = goodsById.value.get(row.item_id)?.category_id ?? null
}

function validate() {
    const found = {}
    if (!warehouseId.value) {
        found.warehouse = 'Выберите склад.'
    }
    if (!date.value) {
        found.date = 'Укажите дату списания.'
    }
    if (isEmpty.value) {
        found.items = canScan.value ? 'Отсканируйте устройство или добавьте товар.' : 'Добавьте товар.'
    } else if (manualRows.value.some(row => !row.item_id || !(Number.isInteger(row.amount) && row.amount > 0))) {
        found.items = 'Выберите товар и укажите количество во всех строках.'
    }
    errors.value = found

    return Object.keys(found).length === 0
}

function submit(another = false) {
    if (busy.value || !validate()) {
        return
    }
    createAnother = another
    if (manualRows.value.length) {
        confirming.value = true
        return
    }

    return save()
}

async function save() {
    if (saving.value) {
        return
    }
    const confirmed = confirming.value
    saving.value = true
    try {
        const result = await props.wire.saveWriteoff({
            id: props.row?.id ?? null,
            date: toDateKey(date.value),
            warehouse_id: warehouseId.value,
            note: note.value.trim() || null,
            device_ids: devices.value.map(device => device.id),
            items: manualRows.value.map(({item_id, amount}) => ({item_id, amount})),
            confirmed_without_serial: confirmed,
        })
        confirming.value = false
        if (!result.success) {
            errors.value = {
                warehouse: result.errors?.warehouse_id?.[0],
                date: result.errors?.date?.[0],
                note: result.errors?.note?.[0],
            }
            if (!Object.values(errors.value).some(Boolean)) {
                errors.value = {items: result.message}
            }
            return
        }
        toast.add({severity: 'success', summary: result.message, life: 3000})
        emit('saved')
        if (createAnother) {
            const [warehouse, day] = [warehouseId.value, date.value]
            reset()
            warehouseId.value = warehouse
            date.value = day
            focusCode()
        } else {
            visible.value = false
        }
    } catch (error) {
        console.error('Unable to save a write-off:', error)
        confirming.value = false
        errors.value = {items: 'Не удалось сохранить списание. Обновите список и проверьте, не создано ли оно, прежде чем повторить.'}
    } finally {
        saving.value = false
    }
}
</script>

<template>
    <Dialog v-model:visible="visible" modal :draggable="false" :closable="!saving" :close-on-escape="!saving && !confirming"
            :header="editing ? `Изменить списание ${row.number}` : 'Создать списание'" class="w-[96vw] max-w-4xl">
        <div class="flex flex-col gap-5">
            <div v-if="canScan" class="lp-field">
                <label for="writeoff-code">Штрих-код / Заводской номер</label>
                <div class="flex items-center gap-2">
                    <InputText id="writeoff-code" ref="codeField" autofocus v-model="code" class="min-w-0 flex-1" autocomplete="off"
                               placeholder="Отсканируйте устройство или коробку и нажмите Enter" :disabled="saving || loadingDevices"
                               @keydown.enter.prevent="scan" />
                    <Button icon="pi pi-plus" label="Добавить" severity="secondary" :loading="pendingScans > 0" @click="scan" />
                </div>
                <div v-if="rejected.length" role="alert" class="mt-2 max-h-28 overflow-y-auto rounded-lg bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-100">
                    <p class="font-semibold">Не добавлено: {{ rejected.length }}</p>
                    <p v-for="item in rejected" :key="item.barcode">{{ item.barcode }} — {{ item.reason }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="lp-field">
                    <label for="writeoff-warehouse">Склад <span class="text-red-500">*</span></label>
                    <Select v-model="warehouseId" input-id="writeoff-warehouse" :options="warehouses" option-label="name" option-value="id"
                            placeholder="Выберите склад" :invalid="!!errors.warehouse" fluid />
                    <small v-if="errors.warehouse" class="text-red-600 dark:text-red-400">{{ errors.warehouse }}</small>
                </div>
                <div class="lp-field">
                    <label for="writeoff-date">Дата <span class="text-red-500">*</span></label>
                    <DatePicker v-model="date" input-id="writeoff-date" date-format="dd.mm.yy" show-icon icon-display="input" :invalid="!!errors.date" fluid />
                    <small v-if="errors.date" class="text-red-600 dark:text-red-400">{{ errors.date }}</small>
                </div>
            </div>

            <section aria-label="Товары для списания" class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                <div v-if="loadError" role="alert" class="flex items-center justify-between gap-2 bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-200">
                    {{ loadError }}
                    <button type="button" class="font-semibold underline" @click="loadDevices">Повторить</button>
                </div>
                <p v-else-if="loadingDevices" class="p-6 text-center text-sm text-slate-500">Загрузка…</p>
                <p v-else-if="isEmpty" class="p-6 text-center text-sm text-slate-500">Отсканированные устройства появятся здесь</p>

                <div v-for="group in groups" :key="group.itemId" class="border-b border-slate-200 p-4 last:border-b-0 dark:border-slate-700">
                    <div class="flex items-center gap-3">
                        <span class="lp-badge lp-badge-category">{{ group.category }}</span>
                        <span class="min-w-0 flex-1 font-semibold">{{ group.name }}</span>
                        <span class="whitespace-nowrap font-semibold">{{ formatNumber(group.devices.length) }} шт</span>
                        <Button v-if="!editing" icon="pi pi-trash" severity="danger" text rounded :aria-label="`Убрать ${group.name}`" @click="removeGroup(group.itemId)" />
                    </div>
                    <p v-if="group.statusOnly" class="mt-1 text-sm text-amber-700 dark:text-amber-300">
                        Брак из возврата: {{ group.statusOnly }} шт, остаток по ним не изменится
                    </p>
                    <ul class="mt-2 flex max-h-40 flex-wrap gap-2 overflow-y-auto">
                        <li v-for="device in group.devices" :key="device.id" class="inline-flex items-center gap-1.5 rounded-md bg-slate-100 py-1 pl-2.5 pr-1 text-sm dark:bg-slate-800">
                            <span class="tabular-nums">{{ device.barcode }}</span>
                            <span v-if="!device.affects_stock" class="text-xs text-amber-700 dark:text-amber-300">остаток не изменится</span>
                            <span v-else-if="device.defective" class="text-xs text-red-600 dark:text-red-400">брак</span>
                            <button type="button" class="inline-flex size-6 items-center justify-center rounded hover:bg-slate-200 dark:hover:bg-slate-700" :aria-label="`Убрать ${device.barcode}`" @click="removeDevice(device.id)">
                                <i class="pi pi-times text-xs" aria-hidden="true" />
                            </button>
                        </li>
                    </ul>
                </div>

                <div v-for="(item, index) in manualRows" :key="item.key" class="grid grid-cols-1 items-end gap-3 border-b border-slate-200 p-4 last:border-b-0 sm:grid-cols-[1fr_1.4fr_9rem_auto] dark:border-slate-700">
                    <div class="lp-field">
                        <label :for="`writeoff-category-${item.key}`">Категория</label>
                        <Select :model-value="item.category_id" :input-id="`writeoff-category-${item.key}`" :options="categoryList" option-label="label" option-value="value"
                                placeholder="Все категории" show-clear fluid @update:model-value="value => changeItemCategory(item, value, goods)" />
                    </div>
                    <div class="lp-field">
                        <label :for="`writeoff-good-${item.key}`">Товар <span class="text-red-500">*</span></label>
                        <Select v-model="item.item_id" :input-id="`writeoff-good-${item.key}`" :options="goodsForCategory(goods, item.category_id, item.item_id)" option-label="label" option-value="value"
                                placeholder="Выберите товар" filter fluid :invalid="!!errors.items && !item.item_id" @change="changeGood(item)" />
                    </div>
                    <div class="lp-field">
                        <label :for="`writeoff-amount-${item.key}`">Количество <span class="text-red-500">*</span></label>
                        <InputNumber v-model="item.amount" :input-id="`writeoff-amount-${item.key}`" :min="1" :max-fraction-digits="0" :invalid="!!errors.items && !(item.amount > 0)" fluid />
                    </div>
                    <Button v-if="!editing" icon="pi pi-trash" severity="danger" text rounded :aria-label="`Убрать строку ${index + 1}`" @click="manualRows.splice(index, 1)" />
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-50 px-4 py-3 text-sm dark:bg-slate-900">
                    <Button v-if="!editing" label="Товар без заводского номера" icon="pi pi-plus" size="small" severity="secondary" @click="manualRows.push(newRow())" />
                    <span class="ml-auto">
                        С остатка: <b>{{ formatNumber(stockTotal) }} шт</b>
                        <template v-if="statusOnlyTotal"> · только статус: <b>{{ formatNumber(statusOnlyTotal) }} шт</b></template>
                    </span>
                </div>
            </section>
            <small v-if="errors.items" role="alert" class="-mt-3 text-red-600 dark:text-red-400">{{ errors.items }}</small>

            <div class="lp-field">
                <label for="writeoff-note">Примечание</label>
                <Textarea id="writeoff-note" v-model="note" rows="2" maxlength="1000" auto-resize fluid />
                <small v-if="errors.note" class="text-red-600 dark:text-red-400">{{ errors.note }}</small>
            </div>
        </div>

        <template #footer>
            <Button label="Отменить" severity="secondary" :disabled="saving" @click="visible = false" />
            <Button v-if="!editing" label="Создать и создать еще один" severity="secondary" :disabled="busy" @click="submit(true)" />
            <Button :label="editing ? 'Сохранить' : 'Создать'" icon="pi pi-check" :loading="saving" :disabled="busy" @click="submit()" />
        </template>
    </Dialog>

    <Dialog v-model:visible="confirming" modal :draggable="false" :closable="!saving" header="Списать без заводского номера?" class="w-[92vw] max-w-lg">
        <p class="text-sm">Вы действительно хотите списать эти товары по количеству, без заводского номера?</p>
        <ul class="my-3 flex flex-col gap-1 rounded-lg bg-amber-50 p-3 text-sm text-amber-950 dark:bg-amber-950 dark:text-amber-100">
            <li v-for="item in manualRows" :key="item.key" class="flex justify-between gap-4">
                <span>{{ goodsById.get(item.item_id)?.name }}</span>
                <b class="whitespace-nowrap">{{ formatNumber(item.amount) }} шт</b>
            </li>
        </ul>
        <p class="text-sm">Склад: <b>{{ warehouseNames.get(warehouseId) }}</b></p>
        <template #footer>
            <Button label="Отмена" severity="secondary" autofocus :disabled="saving" @click="confirming = false" />
            <Button label="Да, списать" severity="danger" :loading="saving" @click="save" />
        </template>
    </Dialog>
</template>
