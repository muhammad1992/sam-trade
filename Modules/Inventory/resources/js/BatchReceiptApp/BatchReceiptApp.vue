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
import Tag from 'primevue/tag'
import InputGroup from 'primevue/inputgroup'
import InputGroupAddon from 'primevue/inputgroupaddon'

const props = defineProps({
    wire: Object,
    wireId: String,
    mingleData: {
        type: Object,
        default: () => ({})
    }
})

const toast = useToast()
const wire = props.wire

const goods = props.mingleData.goods || []
const warehouses = props.mingleData.warehouses || []

const date = ref(new Date(props.mingleData.defaultDate))
const warehouseId = ref(props.mingleData.defaultWarehouseId)
const barcodeInput = ref('')
const rows = ref([])
const saving = ref(false)

// Global barcode scanner support
let scanBuffer = ''
let scanTimeout = null

function onGlobalKeydown(e) {
    const active = document.activeElement

    // barcodeInput da focus bo'lsa — mavjud logika ishlaydi
    if (active?.classList?.contains('barcode-global-input')) return

    if (e.key === 'Enter' && scanBuffer.length > 0) {
        e.preventDefault()
        processScan(scanBuffer)
        scanBuffer = ''
        clearTimeout(scanTimeout)
        return
    }

    // Faqat printable belgilar
    if (e.key.length === 1) {
        scanBuffer += e.key
        clearTimeout(scanTimeout)
        scanTimeout = setTimeout(() => { scanBuffer = '' }, 200)
    }
}

onMounted(() => document.addEventListener('keydown', onGlobalKeydown))
onUnmounted(() => document.removeEventListener('keydown', onGlobalKeydown))

const totalDevices = computed(() => rows.value.length)

const warehouseOptions = computed(() =>
    warehouses.map(w => ({label: w.name, value: w.id}))
)

const goodOptions = computed(() =>
    goods.map(g => ({label: g.name, value: g.id}))
)

function findGood(itemId) {
    return goods.find(g => g.id === itemId)
}

function onBarcodeScan() {
    const barcode = barcodeInput.value.trim()
    barcodeInput.value = ''
    processScan(barcode)
}

async function processScan(barcode) {
    if (!barcode) return

    // Duplicate tekshirish
    if (rows.value.some(r => r.barcode === barcode)) {
        toast.add({severity: 'warn', summary: 'Это устройство уже в списке', detail: `Штрих-код: ${barcode}`, life: 3000})
        return
    }

    try {
        const result = await wire.scanBarcode(barcode)

        if (result.found) {
            rows.value.push({
                device_id: result.device_id,
                barcode: result.barcode,
                factory_number: result.factory_number,
                item_id: result.item_id,
                item_name: result.item_name,
                amount: 1,
                cost: parseFloat(result.cost) || 0,
                currency: result.currency || '',
                is_new: false,
            })
        } else {
            rows.value.push({
                device_id: null,
                barcode: barcode,
                factory_number: barcode,
                item_id: null,
                item_name: '',
                amount: 1,
                cost: 0,
                currency: '',
                is_new: true,
            })
            toast.add({severity: 'info', summary: 'Новое устройство', detail: `Штрих-код ${barcode} не найден в базе. Выберите товар.`, life: 4000})
        }
    } catch (e) {
        toast.add({severity: 'error', summary: 'Ошибка', detail: e.message, life: 3000})
    }
}

function onItemChange(row, event) {
    const good = findGood(event.value)
    if (good) {
        row.item_id = good.id
        row.item_name = good.name
        row.cost = parseFloat(good.cost) || 0
        row.currency = good.currency || ''
    }
}

function removeRow(index) {
    rows.value.splice(index, 1)
}

function formatDate(d) {
    const year = d.getFullYear()
    const month = String(d.getMonth() + 1).padStart(2, '0')
    const day = String(d.getDate()).padStart(2, '0')
    return `${year}-${month}-${day}`
}

async function save() {
    if (rows.value.length === 0) {
        toast.add({severity: 'error', summary: 'Добавьте хотя бы одно устройство', life: 3000})
        return
    }

    const invalidRows = rows.value.filter(r => !r.item_id)
    if (invalidRows.length > 0) {
        toast.add({severity: 'error', summary: 'Выберите товар для всех устройств', life: 3000})
        return
    }

    saving.value = true

    try {
        const data = rows.value.map(r => ({
            device_id: r.device_id,
            barcode: r.barcode,
            item_id: r.item_id,
            amount: r.amount,
            cost: r.cost,
            is_new: r.is_new,
        }))

        const result = await wire.save(formatDate(date.value), warehouseId.value, data)

        if (result.success) {
            toast.add({severity: 'success', summary: result.message, life: 3000})
            rows.value = []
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
        <!-- Tepasi: Дата va Склад -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium text-gray-950 dark:text-white">Дата</label>
                <DatePicker v-model="date" dateFormat="dd.mm.yy" showIcon fluid />
            </div>
            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium text-gray-950 dark:text-white">Склад</label>
                <Select v-model="warehouseId" :options="warehouseOptions" optionLabel="label" optionValue="value"
                        placeholder="Выберите склад" fluid />
            </div>
        </div>

        <!-- Barcode skaner -->
        <div class="mb-4">
            <label class="text-sm font-medium text-gray-950 dark:text-white">Сканируйте штрих-код</label>
            <InputText v-model="barcodeInput" @keydown.enter.prevent="onBarcodeScan" placeholder="Штрих-код..."
                       class="barcode-global-input mt-1 w-full" autofocus />
        </div>

        <!-- Jadval -->
        <DataTable :value="rows" stripedRows showGridlines class="mb-4"
                   emptyMessage="Отсканируйте штрих-код для добавления">
            <Column header="#" style="width: 50px">
                <template #body="{index}">{{ index + 1 }}</template>
            </Column>
            <Column header="Товар" style="min-width: 200px">
                <template #body="{data}">
                    <Select v-if="data.is_new" v-model="data.item_id" :options="goodOptions" optionLabel="label"
                            optionValue="value" placeholder="Выберите товар" fluid
                            @change="onItemChange(data, $event)" />
                    <span v-else>{{ data.item_name }}</span>
                </template>
            </Column>
            <Column header="Количество" style="width: 130px">
                <template #body="{data}">
                    <InputNumber v-model="data.amount" :min="1" fluid />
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
                        <InputNumber v-model="data.cost" :maxFractionDigits="2" fluid mode="decimal" />
                        <InputGroupAddon v-if="data.currency">{{ data.currency }}</InputGroupAddon>
                    </InputGroup>
                </template>
            </Column>
            <Column header="Штрих-код / Заводской номер" style="min-width: 200px">
                <template #body="{data}">
                    <span class="font-mono">{{ data.barcode }}</span>
                </template>
            </Column>
            <Column header="" style="width: 60px">
                <template #body="{index}">
                    <Button icon="pi pi-trash" severity="danger" text rounded size="small"
                            @click="removeRow(index)" />
                </template>
            </Column>
        </DataTable>

        <!-- Footer -->
        <div class="flex items-center justify-between">
            <Button label="Сохранить" icon="pi pi-check" :loading="saving" @click="save"
                    :disabled="rows.length === 0" />

            <span v-if="totalDevices > 0" class="text-sm font-medium text-gray-600 dark:text-gray-400">
                Всего: <strong class="text-primary-600">{{ totalDevices }}</strong> устройств
            </span>
        </div>

        <Toast />
    </div>
</template>
