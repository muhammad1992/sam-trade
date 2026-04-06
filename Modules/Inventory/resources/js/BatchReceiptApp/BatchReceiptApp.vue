<script setup>
import {ref, computed, onMounted, onUnmounted} from 'vue'
import {useToast} from 'primevue/usetoast'
import Toast from 'primevue/toast'
import DatePicker from 'primevue/datepicker'
import Select from 'primevue/select'
import InputText from 'primevue/inputtext'
import InputNumber from 'primevue/inputnumber'
import Button from 'primevue/button'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import InputGroup from 'primevue/inputgroup'
import InputGroupAddon from 'primevue/inputgroupaddon'
import BarcodeListModal from './BarcodeListModal.vue'

const props = defineProps({
    wire: Object,
    wireId: String,
    mingleData: {type: Object, default: () => ({})}
})

const toast = useToast()
const wire = props.wire

const goods = props.mingleData.goods || []
const warehouses = props.mingleData.warehouses || []
const isEdit = !!props.mingleData.receiptId

const date = ref(new Date(props.mingleData.defaultDate))
const warehouseId = ref(props.mingleData.defaultWarehouseId)
const barcodeInput = ref('')
const items = ref([])
const saving = ref(false)
const barcodeModalRef = ref(null)
const editingBarcodeIndex = ref(null)

// Options
const warehouseOptions = computed(() => warehouses.map(w => ({label: w.name, value: w.id})))
const goodOptions = computed(() => goods.map(g => ({label: g.name, value: g.id})))

function findGood(itemId) {
    return goods.find(g => g.id === itemId)
}

// Total barcodes count
const totalDevices = computed(() => {
    return items.value.reduce((sum, item) => {
        if (!item.barcodes) return sum + (parseFloat(item.amount) || 0)
        return sum + item.barcodes.split(',').filter(b => b.trim()).length
    }, 0)
})

// Global barcode scanner support
let scanBuffer = ''
let scanTimeout = null

function onGlobalKeydown(e) {
    if (document.activeElement?.classList?.contains('barcode-global-input')) return

    if (e.key === 'Enter' && scanBuffer.length > 0) {
        e.preventDefault()
        processScan(scanBuffer)
        scanBuffer = ''
        clearTimeout(scanTimeout)
        return
    }

    if (e.key.length === 1) {
        scanBuffer += e.key
        clearTimeout(scanTimeout)
        scanTimeout = setTimeout(() => { scanBuffer = '' }, 200)
    }
}

onMounted(() => {
    document.addEventListener('keydown', onGlobalKeydown)

    // Edit mode — load existing data
    if (props.mingleData.receiptData) {
        const rd = props.mingleData.receiptData
        date.value = new Date(rd.date)
        warehouseId.value = rd.warehouse_id
        items.value = [{ ...rd.item }]
    }
})
onUnmounted(() => document.removeEventListener('keydown', onGlobalKeydown))

// Barcode scan from input
function onBarcodeScan() {
    const barcode = barcodeInput.value.trim()
    barcodeInput.value = ''
    processScan(barcode)
}

async function processScan(barcode) {
    if (!barcode) return

    // Duplicate check
    for (const item of items.value) {
        const existing = (item.barcodes || '').split(',').map(b => b.trim())
        if (existing.includes(barcode)) {
            toast.add({severity: 'warn', summary: 'Это устройство уже в списке', detail: barcode, life: 3000})
            return
        }
    }

    try {
        const result = await wire.scanBarcode(barcode)

        // Bo'sh qator bormi — item_id yo'q va barcodes bo'sh
        const emptyIdx = items.value.findIndex(i => !i.item_id && !i.barcodes)

        if (result.found && result.isPackage) {
            // Korobka skanlandi — barcha devicelarni qo'shish
            const packageBarcodes = result.barcodes || ''
            const existingIdx = items.value.findIndex(i => i.item_id === result.item_id)
            if (existingIdx >= 0) {
                items.value[existingIdx].amount = (parseFloat(items.value[existingIdx].amount) || 0) + result.amount
                const prev = items.value[existingIdx].barcodes || ''
                items.value[existingIdx].barcodes = prev ? prev + ', ' + packageBarcodes : packageBarcodes
            } else if (emptyIdx >= 0) {
                items.value[emptyIdx].item_id = result.item_id
                items.value[emptyIdx].item_name = result.item_name
                items.value[emptyIdx].amount = result.amount
                items.value[emptyIdx].cost = parseFloat(result.cost) || 0
                items.value[emptyIdx].currency = result.currency || ''
                items.value[emptyIdx].barcodes = packageBarcodes
            } else {
                items.value.push({
                    item_id: result.item_id,
                    item_name: result.item_name,
                    amount: result.amount,
                    cost: parseFloat(result.cost) || 0,
                    currency: result.currency || '',
                    barcodes: packageBarcodes,
                })
            }
            toast.add({severity: 'success', summary: 'Коробка', detail: `${result.item_name} — ${result.amount} шт.`, life: 3000})
        } else if (result.found) {
            // Same item_id exists? → increment amount + append barcode
            const existingIdx = items.value.findIndex(i => i.item_id === result.item_id)
            if (existingIdx >= 0) {
                items.value[existingIdx].amount = (parseFloat(items.value[existingIdx].amount) || 1) + 1
                const prev = items.value[existingIdx].barcodes || ''
                items.value[existingIdx].barcodes = prev ? prev + ', ' + barcode : barcode
            } else if (emptyIdx >= 0) {
                // Bo'sh qatorni to'ldirish
                items.value[emptyIdx].item_id = result.item_id
                items.value[emptyIdx].item_name = result.item_name
                items.value[emptyIdx].amount = 1
                items.value[emptyIdx].cost = parseFloat(result.cost) || 0
                items.value[emptyIdx].currency = result.currency || ''
                items.value[emptyIdx].barcodes = barcode
            } else {
                items.value.push({
                    item_id: result.item_id,
                    item_name: result.item_name,
                    amount: 1,
                    cost: parseFloat(result.cost) || 0,
                    currency: result.currency || '',
                    barcodes: barcode,
                })
            }
        } else {
            const detectedId = result.item_id || null
            const detectedName = result.item_name || ''
            const detectedCost = parseFloat(result.cost) || 0
            const detectedCurrency = result.currency || ''

            if (detectedId) {
                // detectModelId orqali tovar aniqlandi
                const existingIdx = items.value.findIndex(i => i.item_id === detectedId)
                if (existingIdx >= 0) {
                    items.value[existingIdx].amount = (parseFloat(items.value[existingIdx].amount) || 1) + 1
                    const prev = items.value[existingIdx].barcodes || ''
                    items.value[existingIdx].barcodes = prev ? prev + ', ' + barcode : barcode
                } else if (emptyIdx >= 0) {
                    items.value[emptyIdx].item_id = detectedId
                    items.value[emptyIdx].item_name = detectedName
                    items.value[emptyIdx].amount = 1
                    items.value[emptyIdx].cost = detectedCost
                    items.value[emptyIdx].currency = detectedCurrency
                    items.value[emptyIdx].barcodes = barcode
                } else {
                    items.value.push({
                        item_id: detectedId,
                        item_name: detectedName,
                        amount: 1,
                        cost: detectedCost,
                        currency: detectedCurrency,
                        barcodes: barcode,
                    })
                }
                toast.add({severity: 'success', summary: 'Товар определён', detail: `${detectedName}`, life: 3000})
            } else {
                if (emptyIdx >= 0) {
                    items.value[emptyIdx].barcodes = barcode
                } else {
                    items.value.push({
                        item_id: null,
                        item_name: '',
                        amount: 1,
                        cost: 0,
                        currency: '',
                        barcodes: barcode,
                    })
                }
                toast.add({severity: 'info', summary: 'Новое устройство', detail: `${barcode} не найден. Выберите товар.`, life: 4000})
            }
        }
    } catch (e) {
        toast.add({severity: 'error', summary: 'Ошибка', detail: e.message, life: 3000})
    }
}

function onItemChange(item, event) {
    const good = findGood(event.value)
    if (good) {
        item.item_id = good.id
        item.item_name = good.name
        item.cost = parseFloat(good.cost) || 0
        item.currency = good.currency || ''
    }
}

function removeItem(index) {
    items.value.splice(index, 1)
}

function openBarcodeModal(index) {
    editingBarcodeIndex.value = index
    barcodeModalRef.value?.open()
}

function onBarcodesUpdate(val) {
    if (editingBarcodeIndex.value !== null) {
        const item = items.value[editingBarcodeIndex.value]
        item.barcodes = val
        item.amount = val ? val.split(',').filter(b => b.trim()).length : 0
    }
}

function addItem() {
    items.value.push({
        item_id: null,
        item_name: '',
        amount: 1,
        cost: 0,
        currency: '',
        barcodes: '',
    })
}

function formatDate(d) {
    const year = d.getFullYear()
    const month = String(d.getMonth() + 1).padStart(2, '0')
    const day = String(d.getDate()).padStart(2, '0')
    return `${year}-${month}-${day}`
}

async function save() {
    if (items.value.length === 0) {
        toast.add({severity: 'error', summary: 'Добавьте хотя бы один товар', life: 3000})
        return
    }
    if (items.value.some(i => !i.item_id)) {
        toast.add({severity: 'error', summary: 'Выберите товар для всех строк', life: 3000})
        return
    }

    saving.value = true

    try {
        const data = items.value.map(i => ({
            item_id: i.item_id,
            amount: parseFloat(i.amount) || 1,
            cost: parseFloat(i.cost) || 0,
            barcodes: i.barcodes || '',
        }))

        const result = await wire.save(formatDate(date.value), warehouseId.value, data, props.mingleData.receiptId || null)

        if (result.success) {
            toast.add({severity: 'success', summary: result.message, life: 3000})
            if (!isEdit) {
                items.value = []
            }
        } else {
            toast.add({severity: 'error', summary: result.message, life: 5000})
        }
    } catch (e) {
        toast.add({severity: 'error', summary: 'Ошибка сохранения', detail: e.message, life: 5000})
    } finally {
        saving.value = false
    }
}
</script>

<template>
    <div v-bind="$attrs">
        <!-- Tepasi: Дата, Склад, Barcode -->
        <div class="mb-4 grid grid-cols-3 gap-4">
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium text-gray-950 dark:text-white">Дата <span class="text-red-500">*</span></label>
                <DatePicker v-model="date" dateFormat="dd.mm.yy" showIcon fluid />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium text-gray-950 dark:text-white">Склад <span class="text-red-500">*</span></label>
                <Select v-model="warehouseId" :options="warehouseOptions" optionLabel="label" optionValue="value"
                        placeholder="Выберите склад" fluid />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium text-gray-950 dark:text-white">Сканируйте штрих-код</label>
                <InputText v-model="barcodeInput" @keydown.enter.prevent="onBarcodeScan"
                           placeholder="Штрих-код..." class="barcode-global-input" fluid autofocus />
            </div>
        </div>

        <!-- Jadval -->
        <DataTable :value="items" stripedRows showGridlines class="mb-4"
                   emptyMessage="Отсканируйте штрих-код или добавьте товар вручную">
            <Column header="#" style="width: 50px">
                <template #body="{index}">{{ index + 1 }}</template>
            </Column>
            <Column header="Товар" style="min-width: 200px">
                <template #body="{data}">
                    <Select v-model="data.item_id" :options="goodOptions" optionLabel="label"
                            optionValue="value" placeholder="Выберите товар" filter fluid
                            @change="onItemChange(data, $event)" />
                </template>
            </Column>
            <Column header="Количество" style="width: 130px">
                <template #body="{data}">
                    <InputNumber v-model="data.amount" :min="1" fluid locale="ru-RU" />
                </template>
            </Column>
            <Column style="width: 200px">
                <template #header>
                    <div class="flex w-full items-center justify-between">
                        <span class="p-datatable-column-title" data-pc-section="columntitle">Цена</span>
                        <span class="text-xs font-normal text-gray-600">(*Себестоимость)</span>
                    </div>
                </template>
                <template #body="{data}">
                    <InputGroup>
                        <InputNumber v-model="data.cost" :maxFractionDigits="2" fluid mode="decimal" locale="ru-RU" />
                        <InputGroupAddon v-if="data.currency">{{ data.currency }}</InputGroupAddon>
                    </InputGroup>
                </template>
            </Column>
            <Column header="Штрих-коды" style="min-width: 200px">
                <template #body="{data, index}">
                    <div class="flex items-center gap-2">
                        <span class="truncate font-mono text-sm" :title="data.barcodes">{{ data.barcodes || '—' }}</span>
                        <Button v-if="data.barcodes" icon="pi pi-pencil" severity="secondary" text rounded size="small"
                                @click="openBarcodeModal(index)" />
                    </div>
                </template>
            </Column>
            <Column header="" style="width: 60px">
                <template #body="{index}">
                    <Button icon="pi pi-trash" severity="danger" text rounded size="small"
                            @click="removeItem(index)" />
                </template>
            </Column>
        </DataTable>

        <div class="mb-4 text-center">
            <Button label="Добавить товар" icon="pi pi-plus" severity="secondary" outlined @click="addItem" />
        </div>

        <!-- Footer -->
        <div class="mt-4 flex items-center justify-between">
            <Button :label="isEdit ? 'Сохранить' : 'Создать'" icon="pi pi-check" :loading="saving" @click="save"
                    :disabled="items.length === 0" />

            <span v-if="totalDevices > 0" class="text-sm font-medium text-gray-600 dark:text-gray-400">
                Всего: <strong class="text-primary-600">{{ totalDevices }}</strong> устройств
            </span>
        </div>

        <BarcodeListModal ref="barcodeModalRef"
                          :barcodes="editingBarcodeIndex !== null ? items[editingBarcodeIndex]?.barcodes || '' : ''"
                          @update:barcodes="onBarcodesUpdate" />

        <Toast />
    </div>
</template>
