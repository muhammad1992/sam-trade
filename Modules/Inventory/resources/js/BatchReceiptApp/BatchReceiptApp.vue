<script setup>
import {categoryOptions, goodsForCategory} from '../../../../../resources/js/shared/goodCategories.js'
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
import Tag from 'primevue/tag'
import BarcodeListModal from './BarcodeListModal.vue'
import {formatPackageBreakdown} from '@/js/shared/packageBreakdown'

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
const exporting = ref(false)
const barcodeModalRef = ref(null)
const editingBarcodeIndex = ref(null)
const activeBoxItemId = ref(null)
const activeBoxItemName = ref('')
const packageBarcode = ref(null)

// Options
const warehouseOptions = computed(() => warehouses.map(w => ({label: w.name, value: w.id})))
const selectedCategoryId = ref(null)
const categories = categoryOptions(props.mingleData.categories || [])
const goodOptions = (itemId) => goodsForCategory(goods, selectedCategoryId.value, itemId)

function findGood(itemId) {
    return goods.find(g => g.id === itemId)
}

// Eksport/modal uchun tovar nomi (edit rejimda item_name bo'lmasligi mumkin)
function itemLabel(item) {
    return item.item_name || findGood(item.item_id)?.name || ''
}

// Qator uchun штрих-код soni
function barcodeCount(item) {
    return String(item.barcodes || '').split(',').filter(b => b.trim()).length
}

// Tovar qatori uchun "коробка + штук" matni (units_per_package bo'lsa)
function boxBreakdown(item) {
    const good = findGood(item.item_id)
    if (!good || !good.units_per_package || good.units_per_package < 1) {
        return ''
    }
    const amount = parseFloat(item.amount) || 0
    if (amount <= 0) {
        return ''
    }
    return formatPackageBreakdown(amount, good.units_per_package)
}

// ===== Штрих-код'larni Excelga eksport =====
const barcodeRows = computed(() => items.value
    .filter(i => String(i.barcodes || '').trim())
    .map(i => ({item_name: itemLabel(i), barcodes: i.barcodes})))

async function exportBarcodes() {
    if (barcodeRows.value.length === 0) {
        toast.add({severity: 'warn', summary: 'Нет штрих-кодов для экспорта', life: 3000})
        return
    }

    exporting.value = true
    try {
        await wire.exportBarcodes(barcodeRows.value)
    } catch (e) {
        toast.add({severity: 'error', summary: 'Ошибка экспорта', detail: e.message, life: 4000})
    } finally {
        exporting.value = false
    }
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

        if (result.found && result.isPackage) {
            // Korobka skanlandi — aktiv korobka sifatida saqlash
            activeBoxItemId.value = result.item_id
            activeBoxItemName.value = result.item_name
            packageBarcode.value = barcode

            const packageBarcodes = result.barcodes || ''
            const existingIdx = items.value.findIndex(i => i.item_id === result.item_id)
            if (existingIdx >= 0) {
                const prev = items.value[existingIdx].barcodes || ''
                items.value[existingIdx].barcodes = prev ? prev + ', ' + packageBarcodes : packageBarcodes
            } else {
                items.value.push({
                    item_id: result.item_id,
                    item_name: result.item_name,
                    amount: 1,
                    cost: parseFloat(result.cost) || 0,
                    currency: result.currency || '',
                    barcodes: packageBarcodes,
                })
            }
            toast.add({severity: 'success', summary: 'Коробка активирована', detail: `${result.item_name} — ${result.amount} шт. Сканируйте устройства.`, life: 4000})
        } else if (result.isPackage && !result.found) {
            // Korobka bazada topilmadi — yangi korobka sifatida saqlash
            packageBarcode.value = barcode
            // Agar mavjud itemlar bo'lsa, birinchisining ma'lumotlarini olish
            if (items.value.length > 0) {
                const firstItem = items.value[0]
                activeBoxItemId.value = firstItem.item_id
                activeBoxItemName.value = firstItem.item_name
                toast.add({severity: 'success', summary: 'Новая коробка', detail: `${barcode} — привязана к ${firstItem.item_name}`, life: 4000})
            } else {
                activeBoxItemId.value = null
                activeBoxItemName.value = ''
                toast.add({severity: 'info', summary: 'Новая коробка', detail: `${barcode} — сканируйте устройства для привязки`, life: 4000})
            }
        } else if (result.found) {
            // Topilgan device — o'z tovariga qo'shish
            addBarcodeToItem(result.item_id, result.item_name, parseFloat(result.cost) || 0, result.currency || '', barcode)
        } else {
            const detectedId = result.item_id || null
            const detectedName = result.item_name || ''
            const detectedCost = parseFloat(result.cost) || 0
            const detectedCurrency = result.currency || ''

            if (detectedId) {
                // detectModelId orqali tovar aniqlandi
                addBarcodeToItem(detectedId, detectedName, detectedCost, detectedCurrency, barcode)
                toast.add({severity: 'success', summary: 'Товар определён', detail: detectedName, life: 3000})
            } else {
                toast.add({severity: 'warn', summary: 'Товар не определён', detail: `${barcode} — устройство не добавлено.`, life: 5000})
            }
        }
    } catch (e) {
        toast.add({severity: 'error', summary: 'Ошибка', detail: e.message, life: 3000})
    }
}

function addBarcodeToItem(itemId, itemName, cost, currency, barcode) {
    const existingIdx = items.value.findIndex(i => i.item_id === itemId)
    if (existingIdx >= 0) {
        const prev = items.value[existingIdx].barcodes || ''
        items.value[existingIdx].barcodes = prev ? prev + ', ' + barcode : barcode
    } else {
        items.value.push({
            item_id: itemId,
            item_name: itemName,
            amount: 1,
            cost: cost,
            currency: currency,
            barcodes: barcode,
        })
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
    }
}

function clearActiveBox() {
    activeBoxItemId.value = null
    activeBoxItemName.value = ''
    packageBarcode.value = null
    toast.add({severity: 'info', summary: 'Коробка сброшена', detail: 'Сканируйте новую коробку', life: 3000})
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

    if (items.value.some(item => !Number.isFinite(Number(item.amount)) || Number(item.amount) < 0 || barcodeCount(item) > Number(item.amount))) {
        toast.add({severity: 'error', summary: 'Проверьте количество', detail: 'Количество заводских номеров не может превышать количество товара. Укажите количество отдельно.', life: 5000})
        return
    }

    saving.value = true

    try {
        const data = items.value.map(i => ({
            item_id: i.item_id,
            amount: Number(i.amount),
            cost: parseFloat(i.cost) || 0,
            barcodes: i.barcodes || '',
        }))

        const result = await wire.save(formatDate(date.value), warehouseId.value, data, props.mingleData.receiptId || null, packageBarcode.value || null)

        if (result.success) {
            toast.add({severity: 'success', summary: result.message, life: 3000})
            if (!isEdit) {
                items.value = []
                activeBoxItemId.value = null
                activeBoxItemName.value = ''
                packageBarcode.value = null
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

        <!-- Aktiv korobka indikatori -->
        <div v-if="packageBarcode" class="mb-4 flex items-center gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 dark:border-green-800 dark:bg-green-900/30">
            <i class="pi pi-box text-xl text-green-600 dark:text-green-400"></i>
            <div class="flex-1">
                <span class="text-sm text-green-800 dark:text-green-300">Активная коробка:</span>
                <strong class="ml-2 text-green-900 dark:text-green-100">{{ packageBarcode }}</strong>
                <span v-if="activeBoxItemName" class="ml-2 text-sm text-green-700 dark:text-green-400">({{ activeBoxItemName }})</span>
            </div>
            <Button icon="pi pi-times" severity="secondary" text rounded size="small" @click="clearActiveBox" />
        </div>
        <div v-else class="mb-4 flex items-center gap-3 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 dark:border-yellow-800 dark:bg-yellow-900/30">
            <i class="pi pi-info-circle text-xl text-yellow-600 dark:text-yellow-400"></i>
            <span class="text-sm text-yellow-800 dark:text-yellow-300">Сканируйте коробку, чтобы привязать устройства</span>
        </div>

        <div class="flex max-w-sm flex-col gap-1 pb-4">
            <label for="receipt-good-category" class="text-sm font-medium">Категория товаров</label>
            <Select inputId="receipt-good-category" v-model="selectedCategoryId" :options="categories"
                    optionLabel="label" optionValue="value" placeholder="Все категории" filter showClear fluid />
        </div>

        <!-- Jadval -->
        <DataTable :value="items" stripedRows showGridlines class="mb-4"
                   emptyMessage="Отсканируйте коробку, затем устройства">
            <Column header="#" style="width: 50px">
                <template #body="{index}">{{ index + 1 }}</template>
            </Column>
            <Column header="Категория" style="min-width: 160px">
                <template #body="{data}">{{ findGood(data.item_id)?.category_name || '—' }}</template>
            </Column>
            <Column header="Товар" style="min-width: 200px">
                <template #body="{data}">
                    <Select v-model="data.item_id" :options="goodOptions(data.item_id)" optionLabel="label"
                            optionValue="value" placeholder="Выберите товар" filter fluid
                            @change="onItemChange(data, $event)" />
                </template>
            </Column>
            <Column header="Количество" style="width: 180px">
                <template #body="{data}">
                    <InputNumber v-model="data.amount" :min="1" fluid locale="ru-RU" />
                    <span v-if="boxBreakdown(data)"
                          class="mt-1 inline-flex w-fit items-center gap-1 whitespace-nowrap rounded-md bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                        <i class="pi pi-box" style="font-size: 10px"></i>{{ boxBreakdown(data) }}
                    </span>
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
            <Column header="Штрих-коды" style="width: 280px; max-width: 280px">
                <template #body="{data, index}">
                    <div class="flex items-center gap-2">
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <span class="text-sm text-gray-700 dark:text-gray-300" :title="data.barcodes"
                                  style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; word-break: break-all;">
                                {{ data.barcodes || '—' }}
                            </span>
                            <span v-if="barcodeCount(data) > 0"
                                  class="inline-flex w-fit items-center gap-1 whitespace-nowrap rounded-md bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                <i class="pi pi-qrcode" style="font-size: 10px"></i>{{ barcodeCount(data) }} шт
                            </span>
                        </div>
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



        <!-- Footer -->
        <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <Button :label="isEdit ? 'Сохранить' : 'Создать'" icon="pi pi-check" :loading="saving" @click="save"
                        :disabled="items.length === 0" />
                <Button label="Экспорт штрих-кодов" icon="pi pi-file-excel" severity="success" outlined
                        :loading="exporting" :disabled="barcodeRows.length === 0" @click="exportBarcodes" />
            </div>

            <span v-if="totalDevices > 0" class="text-sm font-medium text-gray-600 dark:text-gray-400">
                Всего: <strong class="text-primary-600">{{ totalDevices }}</strong> устройств
            </span>
        </div>

        <BarcodeListModal ref="barcodeModalRef"
                          :barcodes="editingBarcodeIndex !== null ? items[editingBarcodeIndex]?.barcodes || '' : ''"
                          :item-name="editingBarcodeIndex !== null ? itemLabel(items[editingBarcodeIndex] || {}) : ''"
                          :wire="wire"
                          @update:barcodes="onBarcodesUpdate" />

        <Toast />
    </div>
</template>
