<script setup>
import {categoryOptions, goodsForCategory, changeItemCategory} from '../../../../../resources/js/shared/goodCategories.js'
import {categoryForCashbox, cashboxesForCategory, selectCashboxCategory} from '@/js/shared/cashboxCategories.js'
import {ref, computed, onMounted, onUnmounted, watch} from 'vue'
import {useToast} from 'primevue/usetoast'
import Toast from 'primevue/toast'
import DatePicker from 'primevue/datepicker'
import Select from 'primevue/select'
import InputText from 'primevue/inputtext'
import InputNumber from 'primevue/inputnumber'
import InputGroup from 'primevue/inputgroup'
import ButtonGroup from 'primevue/buttongroup'
import InputGroupAddon from 'primevue/inputgroupaddon'
import Button from 'primevue/button'
import Textarea from 'primevue/textarea'
import SelectButton from 'primevue/selectbutton'
import Fieldset from 'primevue/fieldset'
import Divider from 'primevue/divider'
import Checkbox from 'primevue/checkbox'
import ToggleSwitch from 'primevue/toggleswitch'
import Dialog from 'primevue/dialog'
import BarcodeListModal from './BarcodeListModal.vue'
import {formatPackageBreakdown} from '@/js/shared/packageBreakdown'

const DELIVERY_TEMPLATE = 'Имя: \nТелефон: \nАдрес: \nВремя доставки: '

const props = defineProps({
    wire: Object,
    wireId: String,
    mingleData: {type: Object, default: () => ({})}
})

const toast = useToast()
const wire = props.wire

// Reference data (goods/customers — reaktiv, chunki inline yaratishda to'ldiriladi)
const goods = ref(props.mingleData.goods || [])
const warehouses = props.mingleData.warehouses || []
const currencies = props.mingleData.currencies || []
const customers = ref(props.mingleData.customers || [])
const cashboxes = props.mingleData.cashboxes || []
const statuses = props.mingleData.statuses || {}
const isEdit = !!props.mingleData.orderId

// Form state
const form = ref({
    order_id: props.mingleData.orderId || null,
    customer_id: null,
    date: new Date(props.mingleData.defaultDate),
    status: 1,
    note: '',
    warehouse_id: props.mingleData.defaultWarehouseId,
    currency_id: props.mingleData.defaultCurrencyId,
    discount: 0,
    delivery_information: '',
})

const hasDelivery = ref(false)

// Checkbox yoqilganda, matn bo'sh bo'lsa shablon bilan to'ldiramiz
function onDeliveryToggle(val) {
    if (val && !String(form.value.delivery_information || '').trim()) {
        form.value.delivery_information = DELIVERY_TEMPLATE
    }
}

// ===== Inline yaratish: mijoz va tovar (Filament createOptionForm bilan parity) =====
const showCustomerDialog = ref(false)
const savingCustomer = ref(false)
const customerForm = ref({name: '', phone: '', email: '', address: '', note: '', status: true})

function openCustomerDialog() {
    customerForm.value = {name: '', phone: '', email: '', address: '', note: '', status: true}
    showCustomerDialog.value = true
}

async function submitCustomer() {
    if (!customerForm.value.name.trim()) {
        toast.add({severity: 'warn', summary: 'Введите имя клиента', life: 3000})
        return
    }
    savingCustomer.value = true
    try {
        const result = await wire.createCustomer({...customerForm.value})
        if (result.success) {
            customers.value.push(result.customer)
            form.value.customer_id = result.customer.id
            showCustomerDialog.value = false
            toast.add({severity: 'success', summary: 'Клиент создан', detail: result.customer.name, life: 3000})
        } else {
            toast.add({severity: 'error', summary: result.message, life: 4000})
        }
    } catch (e) {
        toast.add({severity: 'error', summary: 'Ошибка', detail: e.message, life: 4000})
    } finally {
        savingCustomer.value = false
    }
}

const showGoodDialog = ref(false)
const savingGood = ref(false)
const goodForm = ref({name: '', category_id: null, currency_id: props.mingleData.defaultCurrencyId, cost: 0, price: 0, sort_order: 1000, units_per_package: null, status: true})

function openGoodDialog() {
    goodForm.value = {name: '', category_id: null, currency_id: form.value.currency_id || props.mingleData.defaultCurrencyId, cost: 0, price: 0, sort_order: 1000, units_per_package: null, status: true}
    showGoodDialog.value = true
}

async function submitGood() {
    if (!goodForm.value.name.trim()) {
        toast.add({severity: 'warn', summary: 'Введите название товара', life: 3000})
        return
    }
    savingGood.value = true
    try {
        const result = await wire.createItem({...goodForm.value})
        if (result.success) {
            goods.value.push(result.good)
            // Yangi tovar uchun qator qo'shamiz — narxni order valyutasiga o'tkazib
            const convertedPrice = await wire.convertPrice(
                parseFloat(result.good.price) || 0,
                result.good.currency_id,
                form.value.currency_id,
                formatDate(form.value.date)
            )
            items.value.push({
                item_id: result.good.id,
                category_id: result.good.category_id ?? null,
                item_name: result.good.name,
                amount: 1,
                price: convertedPrice,
                warehouse_id: form.value.warehouse_id,
                barcodes: '',
            })
            showGoodDialog.value = false
            toast.add({severity: 'success', summary: 'Товар создан', detail: result.good.name, life: 3000})
        } else {
            toast.add({severity: 'error', summary: result.message, life: 4000})
        }
    } catch (e) {
        toast.add({severity: 'error', summary: 'Ошибка', detail: e.message, life: 4000})
    } finally {
        savingGood.value = false
    }
}

const items = ref([])
const payments = ref([])
const changes = ref([])
const barcodeInput = ref('')
const saving = ref(false)
const exporting = ref(false)

// Options
const warehouseOptions = computed(() => warehouses.map(w => ({label: w.name, value: w.id})))
const currencyOptions = computed(() => currencies.map(c => ({label: c.name, value: c.id})))
const customerOptions = computed(() => [{label: '—', value: null}, ...customers.value.map(c => ({label: c.name, value: c.id}))])
const cashboxCategories = [{label: 'Все', value: null}, ...categoryOptions(props.mingleData.cashboxCategories || [])]
const cashboxOptions = (categoryId) => cashboxesForCategory(cashboxes, categoryId)
const categories = categoryOptions(props.mingleData.categories || [])
const goodOptions = (item) => goodsForCategory(goods.value, item.category_id, item.item_id)
const statusColors = {1: 'contrast', 2: 'warn', 3: 'success'}
const statusOptions = computed(() => Object.entries(statuses).map(([value, label]) => ({
    label, value: parseInt(value), color: statusColors[parseInt(value)] || 'secondary'
})))

function findGood(itemId) {
    return goods.value.find(g => g.id === itemId)
}

// Eksport/modal uchun tovar nomi (edit rejimda item_name bo'lmasligi mumkin)
function itemLabel(item) {
    return item.item_name || findGood(item.item_id)?.name || ''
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

// Valyuta o'zgarganda barcha item narxlarini qayta hisoblash
watch(() => form.value.currency_id, async (newCurrencyId, oldCurrencyId) => {
    if (!newCurrencyId || !oldCurrencyId || newCurrencyId === oldCurrencyId) return
    const date = formatDate(form.value.date)
    for (const item of items.value) {
        if (!item.item_id) continue
        const good = findGood(item.item_id)
        if (!good) continue
        item.price = await wire.convertPrice(
            parseFloat(good.price) || 0,
            good.currency_id,
            newCurrencyId,
            date
        )
    }
})

// Yuqoridagi sklad o'zgarsa, barcha tovar qatorlariga tarqaladi (Filament form bilan parity)
watch(() => form.value.warehouse_id, (newWarehouseId, oldWarehouseId) => {
    if (!newWarehouseId || newWarehouseId === oldWarehouseId) return
    for (const item of items.value) {
        item.warehouse_id = newWarehouseId
    }
})

function getCurrencyName(currencyId) {
    const c = currencies.find(c => c.id === currencyId)
    return c ? c.name : ''
}

// Summary
const totalAmount = computed(() => {
    return items.value.reduce((sum, item) => {
        return sum + ((parseFloat(item.amount) || 0) * (parseFloat(item.price) || 0))
    }, 0)
})

const paidAmount = ref(0)
const changesAmount = ref(0)

const debtAmount = computed(() => {
    return totalAmount.value - paidAmount.value + changesAmount.value - (parseFloat(form.value.discount) || 0)
})

// Payment/change summani valyuta konvertatsiyasi bilan hisoblash
async function recalcSummary() {
    const orderCurrencyId = form.value.currency_id
    const orderDate = formatDate(form.value.date)

    let paid = 0
    for (const p of payments.value) {
        const amount = parseFloat(p.amount) || 0
        if (amount > 0) {
            paid += await wire.convertPrice(amount, p.currency_id || orderCurrencyId, orderCurrencyId, formatDate(p.date) || orderDate, p.exchange_rate || null)
        }
    }
    paidAmount.value = paid

    let returned = 0
    for (const c of changes.value) {
        const amount = parseFloat(c.amount) || 0
        if (amount > 0) {
            returned += await wire.convertPrice(amount, c.currency_id || orderCurrencyId, orderCurrencyId, formatDate(c.date) || orderDate, c.exchange_rate || null)
        }
    }
    changesAmount.value = returned
}

watch([() => form.value.currency_id, payments, changes], () => { recalcSummary() }, {deep: true})

// Global barcode scanner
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
    if (props.mingleData.orderData) {
        const od = props.mingleData.orderData
        form.value = {
            order_id: od.id,
            customer_id: od.customer_id,
            date: new Date(od.date),
            status: od.status,
            note: od.note || '',
            warehouse_id: od.warehouse_id,
            currency_id: od.currency_id,
            discount: parseFloat(od.discount) || 0,
            delivery_information: od.delivery_information || '',
        }
        hasDelivery.value = !!String(od.delivery_information || '').trim()
        items.value = (od.items || []).map(i => ({...i, category_id: findGood(i.item_id)?.category_id ?? null}))
        payments.value = (od.payments || []).map(p => ({...p, date: new Date(p.date), cashbox_category_id: categoryForCashbox(cashboxes, p.cashbox_id)}))
        changes.value = (od.changes || []).map(c => ({...c, date: new Date(c.date), cashbox_category_id: categoryForCashbox(cashboxes, c.cashbox_id)}))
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
            // Korobka skanlandi — barcha devicelarni qo'shish
            const packageBarcodes = result.barcodes || ''
            const existingIdx = items.value.findIndex(i => i.item_id === result.item_id)
            if (existingIdx >= 0) {
                items.value[existingIdx].amount = (parseFloat(items.value[existingIdx].amount) || 0) + result.amount
                const prev = items.value[existingIdx].barcodes || ''
                items.value[existingIdx].barcodes = prev ? prev + ', ' + packageBarcodes : packageBarcodes
            } else {
                const convertedPrice = await wire.convertPrice(
                    parseFloat(result.price) || 0,
                    result.currency_id || form.value.currency_id,
                    form.value.currency_id,
                    formatDate(form.value.date)
                )
                items.value.push({
                    item_id: result.item_id,
                    category_id: findGood(result.item_id)?.category_id ?? null,
                    item_name: result.item_name,
                    amount: result.amount,
                    price: convertedPrice,
                    warehouse_id: form.value.warehouse_id,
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
            } else {
                // Convert price to order currency
                const convertedPrice = await wire.convertPrice(
                    parseFloat(result.price) || 0,
                    result.currency_id || form.value.currency_id,
                    form.value.currency_id,
                    formatDate(form.value.date)
                )
                items.value.push({
                    item_id: result.item_id,
                    category_id: findGood(result.item_id)?.category_id ?? null,
                    item_name: result.item_name,
                    amount: 1,
                    price: convertedPrice,
                    warehouse_id: form.value.warehouse_id,
                    barcodes: barcode,
                })
            }
        } else {
            // detectModelId orqali aniqlangan bo'lsa — avto tanlash
            const detectedId = result.item_id || null
            if (detectedId) {
                const existingIdx = items.value.findIndex(i => i.item_id === detectedId)
                if (existingIdx >= 0) {
                    items.value[existingIdx].amount = (parseFloat(items.value[existingIdx].amount) || 1) + 1
                    const prev = items.value[existingIdx].barcodes || ''
                    items.value[existingIdx].barcodes = prev ? prev + ', ' + barcode : barcode
                } else {
                    const convertedPrice = await wire.convertPrice(
                        parseFloat(result.price) || 0,
                        result.currency_id || form.value.currency_id,
                        form.value.currency_id,
                        formatDate(form.value.date)
                    )
                    items.value.push({
                        item_id: detectedId,
                        category_id: findGood(detectedId)?.category_id ?? null,
                        item_name: result.item_name || '',
                        amount: 1,
                        price: convertedPrice,
                        warehouse_id: form.value.warehouse_id,
                        barcodes: barcode,
                    })
                }
                toast.add({severity: 'success', summary: 'Товар определён', detail: result.item_name, life: 3000})
            } else {
                items.value.push({
                    item_id: null,
                    category_id: null,
                    item_name: '',
                    amount: 1,
                    price: 0,
                    warehouse_id: form.value.warehouse_id,
                    barcodes: barcode,
                })
                toast.add({severity: 'info', summary: 'Новое устройство', detail: `${barcode} не найден. Выберите товар.`, life: 4000})
            }
        }
    } catch (e) {
        toast.add({severity: 'error', summary: 'Ошибка', detail: e.message, life: 3000})
    }
}

async function onItemChange(item, event) {
    const good = findGood(event.value)
    if (good) {
        item.item_id = good.id
        item.category_id = good.category_id ?? null
        item.item_name = good.name
        // Tovar narxini uning valyutasidan order valyutasiga o'tkazamiz
        const convertedPrice = await wire.convertPrice(
            parseFloat(good.price) || 0,
            good.currency_id,
            form.value.currency_id,
            formatDate(form.value.date)
        )
        if (item.item_id === good.id) {
            item.price = convertedPrice
        }
    }
}

function removeItem(index) { items.value.splice(index, 1) }

// To'lov / sdacha qatoriga sanasidagi jadval kursini qo'yadi; kassir uni qo'lda o'zgartirishi mumkin
async function fillDefaultRate(row) {
    row.exchange_rate = await wire.usdRate(formatDate(row.date))
}

function isCrossCurrency(row) {
    return !!row.currency_id && row.currency_id !== form.value.currency_id
}

function addPayment() {
    payments.value.push({
        date: new Date(form.value.date),
        amount: 0,
        currency_id: form.value.currency_id,
        cashbox_id: props.mingleData.defaultCashboxId,
        cashbox_category_id: categoryForCashbox(cashboxes, props.mingleData.defaultCashboxId),
        exchange_rate: null,
    })
    fillDefaultRate(payments.value[payments.value.length - 1])
}

function removePayment(index) { payments.value.splice(index, 1) }

function addChange() {
    changes.value.push({
        date: new Date(form.value.date),
        amount: 0,
        currency_id: form.value.currency_id,
        cashbox_id: props.mingleData.defaultCashboxId,
        cashbox_category_id: categoryForCashbox(cashboxes, props.mingleData.defaultCashboxId),
        exchange_rate: null,
    })
    fillDefaultRate(changes.value[changes.value.length - 1])
}

function removeChange(index) { changes.value.splice(index, 1) }

function formatDate(d) {
    if (!d) return new Date().toISOString().slice(0, 10)
    const dt = d instanceof Date ? d : new Date(d)
    const y = dt.getFullYear()
    const m = String(dt.getMonth() + 1).padStart(2, '0')
    const day = String(dt.getDate()).padStart(2, '0')
    return `${y}-${m}-${day}`
}

function formatNumber(n) {
    return new Intl.NumberFormat('ru-RU').format(n || 0)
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
        const data = {
            order_id: form.value.order_id,
            date: formatDate(form.value.date),
            customer_id: form.value.customer_id,
            warehouse_id: form.value.warehouse_id,
            currency_id: form.value.currency_id,
            status: form.value.status,
            discount: parseFloat(form.value.discount) || 0,
            note: form.value.note || '',
            delivery_information: hasDelivery.value ? (form.value.delivery_information || '') : null,
            items: items.value.map(i => ({
                item_id: i.item_id,
                amount: parseFloat(i.amount) || 1,
                price: parseFloat(i.price) || 0,
                warehouse_id: i.warehouse_id || form.value.warehouse_id,
                barcodes: i.barcodes || '',
            })),
            payments: payments.value.map(p => ({
                date: formatDate(p.date),
                amount: parseFloat(p.amount) || 0,
                currency_id: p.currency_id,
                cashbox_id: p.cashbox_id,
                exchange_rate: p.exchange_rate || null,
            })),
            changes: changes.value.map(c => ({
                date: formatDate(c.date),
                amount: parseFloat(c.amount) || 0,
                currency_id: c.currency_id,
                cashbox_id: c.cashbox_id,
                exchange_rate: c.exchange_rate || null,
            })),
        }

        const result = await wire.save(data)
        if (result.success) {
            // Server order jadvaliga (mos status tabiga) redirect qiladi — bu yerda hech narsa qilmaymiz
            if (result.redirect) {
                return
            }
            toast.add({severity: 'success', summary: result.message, life: 3000})
            if (!isEdit) {
                items.value = []
                payments.value = []
                changes.value = []
            }
        } else {
            toast.add({severity: 'error', summary: result.message, life: 5000})
        }
    } catch (e) {
        toast.add({severity: 'error', summary: 'Ошибка', detail: e.message, life: 5000})
    } finally {
        saving.value = false
    }
}
</script>

<template>
    <div v-bind="$attrs">
        <!-- Row 1: Client, Date, Status -->
        <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium">Клиент</label>
                <div class="flex items-center gap-2">
                    <div class="flex-1">
                        <Select v-model="form.customer_id" :options="customerOptions" optionLabel="label" optionValue="value"
                                placeholder="Выбрать вариант" filter fluid />
                    </div>
                    <Button icon="pi pi-plus" severity="secondary" outlined @click="openCustomerDialog" aria-label="Создать клиента" />
                </div>
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium">Дата <span class="text-red-500">*</span></label>
                <DatePicker v-model="form.date" dateFormat="dd/mm/yy" showIcon fluid />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium">Статус</label>
                <div class="flex gap-1">
                    <ButtonGroup>
                        <Button v-for="s in statusOptions" :key="s.value" :label="s.label" size="small"
                                :severity="form.status === s.value ? s.color : 'secondary'"
                                :outlined="form.status !== s.value"
                                @click="form.status = s.value" />
                    </ButtonGroup>
                </div>
            </div>
        </div>

        <!-- Row 2: Note + Информация о доставке + Summary -->
        <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium">Примечание</label>
                <Textarea v-model="form.note" rows="4" fluid />
            </div>
            <div class="flex flex-col gap-2">
                <div class="flex items-center gap-2">
                    <Checkbox v-model="hasDelivery" :binary="true" inputId="hasDelivery" @update:modelValue="onDeliveryToggle" />
                    <label for="hasDelivery" class="cursor-pointer text-sm font-medium">Информация о доставке</label>
                </div>
                <Textarea v-if="hasDelivery" v-model="form.delivery_information" rows="4" fluid
                          style="font-size: 0.9rem; line-height: 1.3;" />
            </div>
            <div class="flex flex-col gap-1 rounded-lg bg-gray-50 p-3 text-sm dark:bg-gray-800">
                <div class="flex justify-between"><span>Сумма:</span><strong>{{ formatNumber(totalAmount) }} {{ getCurrencyName(form.currency_id) }}</strong></div>
                <div class="flex justify-between"><span>Оплачено:</span><strong>{{ formatNumber(paidAmount) }} {{ getCurrencyName(form.currency_id) }}</strong></div>
                <div class="flex justify-between"><span>Сдача:</span><strong>{{ formatNumber(changesAmount) }} {{ getCurrencyName(form.currency_id) }}</strong></div>
                <div class="flex justify-between"><span>Уступка:</span><strong>{{ formatNumber(form.discount) }} {{ getCurrencyName(form.currency_id) }}</strong></div>
                <Divider />
                <div class="flex justify-between text-base"><span>Долг:</span><strong :class="debtAmount > 0 ? 'text-red-500' : 'text-green-500'">{{ formatNumber(debtAmount) }} {{ getCurrencyName(form.currency_id) }}</strong></div>
            </div>
        </div>

        <!-- Row 3: Warehouse, Barcode, Currency, Discount -->
        <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium">С какого склада <span class="text-red-500">*</span></label>
                    <Select v-model="form.warehouse_id" :options="warehouseOptions" optionLabel="label" optionValue="value" fluid />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium">Сканируйте штрих-код</label>
                    <InputText v-model="barcodeInput" @keydown.enter.prevent="onBarcodeScan"
                               placeholder="Штрих-код..." class="barcode-global-input" fluid />
                </div>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium">Валюта продажи <span class="text-red-500">*</span></label>
                    <Select v-model="form.currency_id" :options="currencyOptions" optionLabel="label" optionValue="value" fluid />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium">Сделана уступка</label>
                    <InputGroup>
                        <InputNumber v-model="form.discount" :minFractionDigits="0" :maxFractionDigits="2" fluid mode="decimal" locale="ru-RU" />
                        <InputGroupAddon>{{ getCurrencyName(form.currency_id) }}</InputGroupAddon>
                    </InputGroup>
                </div>
            </div>
        </div>

        <!-- Main content: Items + Payments/Changes -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <!-- Left: Items -->
            <Fieldset legend="Товары">
                <div v-for="(item, index) in items" :key="index" class="relative mb-4 rounded-lg border border-gray-200 p-4 pt-2 dark:border-gray-700">
                    <div class="flex items-center justify-between gap-2 pb-2">
                        <Select :inputId="`order-good-category-${index}`" :modelValue="item.category_id" :options="categories"
                                optionLabel="label" optionValue="value" placeholder="Все категории" filter showClear
                                size="small" class="w-48 min-w-0" aria-label="Категория товара"
                                @update:modelValue="changeItemCategory(item, $event, goods)" />
                        <Button icon="pi pi-trash" severity="danger" text rounded size="small" class="shrink-0"
                                aria-label="Удалить товар" @click="removeItem(index)" />
                    </div>

                    <!-- Row 1: Товар + Количество + Цена -->
                    <div style="margin-bottom: 16px !important" class="flex flex-col gap-3 sm:flex-row sm:flex-nowrap sm:items-start">
                        <div class="flex min-w-0 flex-1 flex-col gap-1" style="flex: 3">
                            <label class="text-sm font-medium">Товар <span class="text-red-500">*</span></label>
                            <Select v-model="item.item_id" :options="goodOptions(item)" optionLabel="label" optionValue="value"
                                    placeholder="Выбрать вариант" filter fluid @change="onItemChange(item, $event)" />
                        </div>
                        <div class="flex min-w-0 flex-col gap-1" style="flex: 1">
                            <label class="text-sm font-medium">Кол-во <span class="text-red-500">*</span></label>
                            <InputNumber v-model="item.amount" :min="0.01" fluid locale="ru-RU" />
                            <span v-if="boxBreakdown(item)"
                                  class="inline-flex w-fit items-center gap-1 whitespace-nowrap rounded-md bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                <i class="pi pi-box" style="font-size: 10px"></i>{{ boxBreakdown(item) }}
                            </span>
                        </div>
                        <div class="flex min-w-0 flex-col gap-1" style="flex: 2">
                            <label class="text-sm font-medium">Цена <span class="text-red-500">*</span></label>
                            <InputGroup>
                                <InputNumber v-model="item.price" :minFractionDigits="0" :maxFractionDigits="2" fluid mode="decimal" locale="ru-RU" />
                                <InputGroupAddon>{{ getCurrencyName(form.currency_id) }}</InputGroupAddon>
                            </InputGroup>
                        </div>
                    </div>

                    <!-- Row 2: Склад + Штрих-коды -->
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="flex flex-col gap-1">
                            <label class="text-sm font-medium">С какого склада <span class="text-red-500">*</span></label>
                            <Select v-model="item.warehouse_id" :options="warehouseOptions" optionLabel="label" optionValue="value" fluid />
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-sm font-medium">Штрих-коды</label>
                            <div class="flex items-center gap-2" style="min-height: 38px">
                                <span class="text-sm text-gray-700 dark:text-gray-300" :title="item.barcodes"
                                      style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                    {{ item.barcodes || '—' }}
                                </span>
                                <Button v-if="item.barcodes" icon="pi pi-pencil" severity="secondary" text rounded size="small"
                                        @click="$refs['barcodeModal_' + index][0].open()" />
                            </div>
                            <BarcodeListModal :ref="'barcodeModal_' + index"
                                              :barcodes="item.barcodes"
                                              :item-name="itemLabel(item)"
                                              :wire="wire"
                                              @update:barcodes="val => { item.barcodes = val; item.amount = val ? val.split(',').filter(b => b.trim()).length : 0 }" />
                        </div>
                    </div>
                </div>

                <div v-if="items.length === 0" class="rounded-lg border border-dashed border-gray-300 p-6 text-center text-gray-400 dark:border-gray-600">
                    Отсканируйте штрих-код или добавьте товар вручную
                </div>

                <div class="mt-2 flex justify-center gap-2">
                    <Button label="Добавить товар" icon="pi pi-plus" severity="secondary" outlined
                            @click="items.push({item_id: null, category_id: null, item_name: '', amount: 1, price: 0, warehouse_id: form.warehouse_id, barcodes: ''})" />
                    <Button v-if="props.mingleData.canCreateGood" label="Создать товар" icon="pi pi-box" severity="secondary" outlined @click="openGoodDialog" />
                </div>
            </Fieldset>

            <!-- Right: Payments + Changes -->
            <div class="flex flex-col gap-4">
                <Fieldset legend="Платежи">
                    <div v-for="(payment, pi) in payments" :key="pi" class="mb-3 flex flex-col gap-3 rounded-lg border border-gray-200 p-3 pt-2 dark:border-gray-700">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex min-w-0 flex-wrap gap-1" role="group" aria-label="Категория кассы платежа">
                                <Button v-for="category in cashboxCategories" :key="category.value ?? 'all'"
                                        :label="category.label" size="small" rounded class="px-2! py-1! text-xs!"
                                        :severity="payment.cashbox_category_id === category.value ? 'primary' : 'secondary'"
                                        :outlined="payment.cashbox_category_id !== category.value"
                                        :aria-pressed="payment.cashbox_category_id === category.value"
                                        @click="selectCashboxCategory(payment, category.value, cashboxes)" />
                            </div>
                            <Button icon="pi pi-trash" severity="danger" text rounded size="small" class="shrink-0"
                                    aria-label="Удалить платеж" @click="removePayment(pi)" />
                        </div>
                        <div class="grid grid-cols-2 items-end gap-3 sm:grid-cols-4">
                            <div class="flex min-w-0 flex-col gap-1" style="flex: 1">
                                <label class="text-sm font-medium">Дата <span class="text-red-500">*</span></label>
                                <DatePicker v-model="payment.date" dateFormat="dd/mm/yy" showIcon fluid @update:modelValue="fillDefaultRate(payment)" />
                            </div>
                            <div class="flex min-w-0 flex-col gap-1" style="flex: 1">
                                <label class="text-sm font-medium">Сумма <span class="text-red-500">*</span></label>
                                <InputNumber v-model="payment.amount" :minFractionDigits="0" :maxFractionDigits="2" fluid mode="decimal" locale="ru-RU" />
                            </div>
                            <div class="flex min-w-0 flex-col gap-1" style="flex: 1">
                                <label class="text-sm font-medium">Валюта <span class="text-red-500">*</span></label>
                                <Select v-model="payment.currency_id" :options="currencyOptions" optionLabel="label" optionValue="value" fluid />
                            </div>
                            <div class="flex min-w-0 flex-col gap-1" style="flex: 1">
                                <label class="text-sm font-medium">Касса <span class="text-red-500">*</span></label>
                                <Select v-model="payment.cashbox_id" :options="cashboxOptions(payment.cashbox_category_id)" optionLabel="label" optionValue="value" placeholder="Выберите кассу" fluid />
                            </div>
                            <div v-if="isCrossCurrency(payment)" class="flex min-w-0 flex-col gap-1" style="flex: 1">
                                <label class="text-sm font-medium">Курс</label>
                                <InputNumber v-model="payment.exchange_rate" :minFractionDigits="0" :maxFractionDigits="4" :min="0" fluid mode="decimal" locale="ru-RU" />
                            </div>
                        </div>
                    </div>
                    <div class="text-center">
                        <Button label="Добавить платеж" icon="pi pi-plus" severity="secondary" outlined @click="addPayment" />
                    </div>
                </Fieldset>

                <Fieldset legend="Сдача">
                    <div v-for="(change, ci) in changes" :key="ci" class="mb-3 flex flex-col gap-3 rounded-lg border border-gray-200 p-3 pt-2 dark:border-gray-700">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex min-w-0 flex-wrap gap-1" role="group" aria-label="Категория кассы сдачи">
                                <Button v-for="category in cashboxCategories" :key="category.value ?? 'all'"
                                        :label="category.label" size="small" rounded class="px-2! py-1! text-xs!"
                                        :severity="change.cashbox_category_id === category.value ? 'primary' : 'secondary'"
                                        :outlined="change.cashbox_category_id !== category.value"
                                        :aria-pressed="change.cashbox_category_id === category.value"
                                        @click="selectCashboxCategory(change, category.value, cashboxes)" />
                            </div>
                            <Button icon="pi pi-trash" severity="danger" text rounded size="small" class="shrink-0"
                                    aria-label="Удалить сдачу" @click="removeChange(ci)" />
                        </div>
                        <div class="grid grid-cols-2 items-end gap-3 sm:grid-cols-4">
                            <div class="flex min-w-0 flex-col gap-1" style="flex: 1">
                                <label class="text-sm font-medium">Дата <span class="text-red-500">*</span></label>
                                <DatePicker v-model="change.date" dateFormat="dd/mm/yy" showIcon fluid @update:modelValue="fillDefaultRate(change)" />
                            </div>
                            <div class="flex min-w-0 flex-col gap-1" style="flex: 1">
                                <label class="text-sm font-medium">Сумма <span class="text-red-500">*</span></label>
                                <InputNumber v-model="change.amount" :minFractionDigits="0" :maxFractionDigits="2" fluid mode="decimal" locale="ru-RU" />
                            </div>
                            <div class="flex min-w-0 flex-col gap-1" style="flex: 1">
                                <label class="text-sm font-medium">Валюта <span class="text-red-500">*</span></label>
                                <Select v-model="change.currency_id" :options="currencyOptions" optionLabel="label" optionValue="value" fluid />
                            </div>
                            <div class="flex min-w-0 flex-col gap-1" style="flex: 1">
                                <label class="text-sm font-medium">Касса <span class="text-red-500">*</span></label>
                                <Select v-model="change.cashbox_id" :options="cashboxOptions(change.cashbox_category_id)" optionLabel="label" optionValue="value" placeholder="Выберите кассу" fluid />
                            </div>
                            <div v-if="isCrossCurrency(change)" class="flex min-w-0 flex-col gap-1" style="flex: 1">
                                <label class="text-sm font-medium">Курс</label>
                                <InputNumber v-model="change.exchange_rate" :minFractionDigits="0" :maxFractionDigits="4" :min="0" fluid mode="decimal" locale="ru-RU" />
                            </div>
                        </div>
                    </div>
                    <div class="text-center">
                        <Button label="Добавить сдачу" icon="pi pi-plus" severity="secondary" outlined @click="addChange" />
                    </div>
                </Fieldset>
            </div>
        </div>

        <!-- Footer -->
        <div class="mt-6 flex flex-wrap items-center gap-2">
            <Button :label="isEdit ? 'Сохранить' : 'Создать'" icon="pi pi-check" :loading="saving" @click="save" />
            <Button label="Экспорт штрих-кодов" icon="pi pi-file-excel" severity="success" outlined
                    :loading="exporting" :disabled="barcodeRows.length === 0" @click="exportBarcodes" />
        </div>

        <!-- Inline: Новый клиент -->
        <Dialog v-model:visible="showCustomerDialog" modal header="Новый клиент" :style="{ width: '32rem', maxWidth: '95vw' }">
            <div class="flex flex-col gap-3">
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium">Имя <span class="text-red-500">*</span></label>
                    <InputText v-model="customerForm.name" fluid autofocus />
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="flex flex-col gap-1">
                        <label class="text-sm font-medium">Телефон</label>
                        <InputText v-model="customerForm.phone" fluid />
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-sm font-medium">Email</label>
                        <InputText v-model="customerForm.email" fluid />
                    </div>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium">Адрес</label>
                    <Textarea v-model="customerForm.address" rows="2" fluid />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium">Заметка</label>
                    <Textarea v-model="customerForm.note" rows="2" fluid />
                </div>
                <div class="flex items-center gap-2">
                    <Checkbox v-model="customerForm.status" :binary="true" inputId="customerStatus" />
                    <label for="customerStatus" class="cursor-pointer text-sm font-medium">Актив</label>
                </div>
            </div>
            <template #footer>
                <Button label="Отмена" severity="secondary" text @click="showCustomerDialog = false" />
                <Button label="Создать" icon="pi pi-check" :loading="savingCustomer" @click="submitCustomer" />
            </template>
        </Dialog>

        <!-- Inline: Новый товар -->
        <Dialog v-model:visible="showGoodDialog" modal header="Новый товар" :style="{ width: '42rem', maxWidth: '95vw' }">
            <div class="flex flex-col gap-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-1">
                        <label class="text-sm font-medium">Название <span class="text-red-500">*</span></label>
                        <InputText v-model="goodForm.name" fluid autofocus />
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="new-good-category" class="text-sm font-medium">Категория</label>
                        <Select inputId="new-good-category" v-model="goodForm.category_id" :options="categories"
                                optionLabel="label" optionValue="value" placeholder="Без категории" filter showClear fluid />
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-sm font-medium">Валюта <span class="text-red-500">*</span></label>
                        <Select v-model="goodForm.currency_id" :options="currencyOptions" optionLabel="label" optionValue="value" fluid />
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-1">
                        <label class="text-sm font-medium">Себестоимость</label>
                        <InputGroup>
                            <InputNumber v-model="goodForm.cost" :minFractionDigits="0" :maxFractionDigits="2" mode="decimal" fluid locale="ru-RU" />
                            <InputGroupAddon>{{ getCurrencyName(goodForm.currency_id) }}</InputGroupAddon>
                        </InputGroup>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-sm font-medium">Цена</label>
                        <InputGroup>
                            <InputNumber v-model="goodForm.price" :minFractionDigits="0" :maxFractionDigits="2" mode="decimal" fluid locale="ru-RU" />
                            <InputGroupAddon>{{ getCurrencyName(goodForm.currency_id) }}</InputGroupAddon>
                        </InputGroup>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-1">
                        <label class="text-sm font-medium">Порядок сортировки</label>
                        <InputNumber v-model="goodForm.sort_order" fluid locale="ru-RU" :useGrouping="false" />
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-sm font-medium">Кол-во в коробке</label>
                        <InputNumber v-model="goodForm.units_per_package" :min="1" fluid locale="ru-RU" />
                        <small class="text-xs text-gray-500 dark:text-gray-400">Стандартное число устройств в одной коробке (напр. 6). Пусто — товар без коробки.</small>
                    </div>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium">Актив <span class="text-red-500">*</span></label>
                    <ToggleSwitch v-model="goodForm.status" />
                </div>
            </div>
            <template #footer>
                <Button label="Отмена" severity="secondary" text @click="showGoodDialog = false" />
                <Button label="Создать" icon="pi pi-check" :loading="savingGood" @click="submitGood" />
            </template>
        </Dialog>

        <Toast />
    </div>
</template>
