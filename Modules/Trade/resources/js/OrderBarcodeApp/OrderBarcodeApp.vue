<script setup>
import {categoryOptions} from '../../../../../resources/js/shared/goodCategories.js'
import {categoryForCashbox, cashboxesForCategory, selectCashboxCategory} from '@/js/shared/cashboxCategories.js'
import {ref, computed, onMounted, onUnmounted, watch, nextTick} from 'vue'
import {useToast} from 'primevue/usetoast'
import Toast from 'primevue/toast'
import DatePicker from 'primevue/datepicker'
import Select from 'primevue/select'
import InputText from 'primevue/inputtext'
import InputNumber from 'primevue/inputnumber'
import InputGroup from 'primevue/inputgroup'
import InputGroupAddon from 'primevue/inputgroupaddon'
import Button from 'primevue/button'
import Textarea from 'primevue/textarea'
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
const urls = props.mingleData.urls || {}
const isEdit = !!props.mingleData.orderId
const copiedFromOrderId = props.mingleData.copiedFromOrderId || null
const pageTitle = isEdit ? `Продажа №${props.mingleData.orderId}` : copiedFromOrderId ? `Копия продажи №${copiedFromOrderId}` : 'Создать продажу'
const pageSubtitle = isEdit ? 'Изменение заказа на продажу товаров' : 'Оформление нового заказа на продажу товаров'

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

function toggleDelivery() {
    hasDelivery.value = !hasDelivery.value
    onDeliveryToggle(hasDelivery.value)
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
const barcodeField = ref(null)
const saving = ref(false)
const exporting = ref(false)

// Options
const warehouseOptions = computed(() => warehouses.map(w => ({label: w.name, value: w.id})))
const currencyOptions = computed(() => currencies.map(c => ({label: c.name, value: c.id})))
const customerOptions = computed(() => customers.value.map(c => ({label: c.name, value: c.id})))
const cashboxCategories = categoryOptions(props.mingleData.cashboxCategories || [])
const cashboxOptions = (categoryId) => cashboxesForCategory(cashboxes, categoryId)
const categories = categoryOptions(props.mingleData.categories || [])
// Tovar tanlash ro'yxati kategoriyalar bo'yicha guruhlangan; qidiruv barcha guruhlar bo'ylab ishlaydi
const groupedGoodOptions = computed(() => {
    const groups = [...categories, {value: null, label: 'Без категории'}].map(category => ({
        label: category.label,
        items: goods.value
            .filter(good => (good.category_id ?? null) === category.value)
            .map(good => ({label: good.name, value: good.id})),
    }))

    return groups.filter(group => group.items.length)
})
const statusOptions = computed(() => Object.entries(statuses).map(([value, label]) => ({label, value: parseInt(value)})))

function findGood(itemId) {
    return goods.value.find(g => g.id === itemId)
}

// Eksport/modal uchun tovar nomi (edit rejimda item_name bo'lmasligi mumkin)
function itemLabel(item) {
    return item.item_name || findGood(item.item_id)?.name || ''
}

function itemCategory(item) {
    return findGood(item.item_id)?.category_name || ''
}

// Qator uchun штрих-код'lar ro'yxati
function barcodeList(item) {
    return String(item.barcodes || '').split(',').map(b => b.trim()).filter(Boolean)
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

const totalQuantity = computed(() => items.value.reduce((sum, item) => sum + (parseFloat(item.amount) || 0), 0))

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

    // Edit (yoki nusxa) rejimi — mavjud ma'lumotlarni yuklash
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

async function focusBarcodeInput() {
    await nextTick()
    barcodeField.value?.$el?.focus()
}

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

function addItem() {
    items.value.push({item_id: null, category_id: null, item_name: '', amount: 1, price: 0, warehouse_id: form.value.warehouse_id, barcodes: ''})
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
    return new Intl.NumberFormat('ru-RU', {maximumFractionDigits: 2}).format(n || 0)
}

function positionsLabel(count) {
    const mod10 = count % 10
    const mod100 = count % 100
    if (mod10 === 1 && mod100 !== 11) return `${count} позиция`
    if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) return `${count} позиции`
    return `${count} позиций`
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
    <div v-bind="$attrs" class="ob-page flex min-w-0 flex-col gap-4 text-slate-900 dark:text-slate-100">
        <header class="flex items-center gap-3">
            <span class="ob-tile size-12 text-2xl"><i class="pi pi-shopping-cart" aria-hidden="true" /></span>
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight">{{ pageTitle }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">{{ pageSubtitle }}</p>
            </div>
        </header>

        <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="flex min-w-0 flex-col gap-4">
                <!-- Mijoz, sana, status, izoh, sklad, shtrix-kod, valyuta, ustupka -->
                <section class="ob-card grid gap-x-5 gap-y-4 p-4 md:grid-cols-2 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,1fr)]">
                    <div class="ob-field">
                        <label for="ob-customer"><i class="pi pi-user" aria-hidden="true" />Клиент</label>
                        <div class="flex items-center gap-2">
                            <Select v-model="form.customer_id" :options="customerOptions" optionLabel="label" optionValue="value" inputId="ob-customer"
                                    placeholder="Выберите клиента" filter showClear class="min-w-0 flex-1" />
                            <Button icon="pi pi-plus" severity="secondary" outlined @click="openCustomerDialog" aria-label="Создать клиента" v-tooltip.top="'Новый клиент'" />
                        </div>
                    </div>
                    <div class="ob-field">
                        <label for="ob-date"><i class="pi pi-calendar" aria-hidden="true" />Дата<span class="text-red-500">*</span></label>
                        <DatePicker v-model="form.date" inputId="ob-date" dateFormat="dd.mm.yy" showIcon iconDisplay="input" fluid />
                    </div>
                    <div class="ob-field">
                        <span class="ob-label"><i class="pi pi-tags" aria-hidden="true" />Статус</span>
                        <div class="ob-segmented" role="group" aria-label="Статус заказа">
                            <button v-for="s in statusOptions" :key="s.value" type="button" :aria-pressed="form.status === s.value" @click="form.status = s.value">
                                {{ s.label }}
                            </button>
                        </div>
                    </div>

                    <div class="ob-field md:col-span-2 xl:col-span-2">
                        <label for="ob-note"><i class="pi pi-pencil" aria-hidden="true" />Примечание</label>
                        <Textarea v-model="form.note" id="ob-note" rows="2" autoResize placeholder="Добавьте примечание к заказу..." fluid />
                    </div>
                    <div class="ob-field">
                        <button type="button" class="ob-delivery-toggle" :aria-pressed="hasDelivery" @click="toggleDelivery">
                            <i class="pi pi-truck" aria-hidden="true" />Информация о доставке
                            <i :class="['pi text-xs', hasDelivery ? 'pi-chevron-up' : 'pi-chevron-down']" aria-hidden="true" />
                        </button>
                        <Textarea v-if="hasDelivery" v-model="form.delivery_information" rows="4" fluid aria-label="Информация о доставке"
                                  style="font-size: 0.9rem; line-height: 1.3;" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 md:col-span-2 xl:col-span-3 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)_minmax(0,0.8fr)_minmax(0,0.8fr)]">
                        <div class="ob-field">
                            <label for="ob-warehouse"><i class="pi pi-warehouse" aria-hidden="true" />С какого склада<span class="text-red-500">*</span></label>
                            <Select v-model="form.warehouse_id" :options="warehouseOptions" optionLabel="label" optionValue="value" inputId="ob-warehouse" fluid />
                        </div>
                        <div class="ob-field">
                            <label for="ob-barcode"><i class="pi pi-barcode" aria-hidden="true" />Сканируйте штрих-код</label>
                            <InputGroup>
                                <InputText ref="barcodeField" v-model="barcodeInput" id="ob-barcode" @keydown.enter.prevent="onBarcodeScan"
                                           placeholder="Отсканируйте или введите штрих-код..." class="barcode-global-input" />
                                <InputGroupAddon><i class="pi pi-qrcode" aria-hidden="true" /></InputGroupAddon>
                            </InputGroup>
                        </div>
                        <div class="ob-field">
                            <label for="ob-currency"><i class="pi pi-money-bill" aria-hidden="true" />Валюта продажи<span class="text-red-500">*</span></label>
                            <Select v-model="form.currency_id" :options="currencyOptions" optionLabel="label" optionValue="value" inputId="ob-currency" fluid />
                        </div>
                        <div class="ob-field">
                            <label for="ob-discount"><i class="pi pi-tag" aria-hidden="true" />Сделана уступка</label>
                            <InputGroup>
                                <InputNumber v-model="form.discount" inputId="ob-discount" :minFractionDigits="0" :maxFractionDigits="2" mode="decimal" locale="ru-RU" />
                                <InputGroupAddon>{{ getCurrencyName(form.currency_id) }}</InputGroupAddon>
                            </InputGroup>
                        </div>
                    </div>
                </section>

                <!-- Tovarlar -->
                <section class="ob-card">
                    <div class="flex flex-wrap items-center justify-between gap-3 px-4 pt-3">
                        <h2 class="ob-section-title"><i class="pi pi-box" aria-hidden="true" />Товары</h2>
                        <div class="flex flex-wrap items-center gap-2">
                            <Button v-if="barcodeRows.length" label="Экспорт штрих-кодов" icon="pi pi-file-excel" severity="success" text size="small"
                                    :loading="exporting" @click="exportBarcodes" />
                            <Button label="Сканировать" icon="pi pi-qrcode" severity="secondary" outlined size="small" @click="focusBarcodeInput" />
                            <Button label="Добавить товар" icon="pi pi-plus" severity="secondary" outlined size="small" @click="addItem" />
                        </div>
                    </div>

                    <div class="overflow-x-auto p-4">
                        <table class="ob-table w-full min-w-[46rem]">
                            <thead>
                                <tr>
                                    <th class="w-7">#</th>
                                    <th>Товар</th>
                                    <th class="w-44">Штрих-код</th>
                                    <th class="w-32 text-center">Кол-во</th>
                                    <th class="w-28">Цена</th>
                                    <th class="w-28 text-right">Сумма</th>
                                    <th class="w-9"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(item, index) in items" :key="index">
                                    <td class="text-slate-500">{{ index + 1 }}</td>
                                    <td>
                                        <div class="flex min-w-0 items-center gap-3">
                                            <span class="ob-item-tile"><i class="pi pi-box" aria-hidden="true" /></span>
                                            <Select v-model="item.item_id" :options="groupedGoodOptions" optionLabel="label" optionValue="value"
                                                    optionGroupLabel="label" optionGroupChildren="items" :inputId="`ob-item-${index}`"
                                                    placeholder="Выберите товар" filter :invalid="!item.item_id" class="ob-item-select min-w-0 flex-1"
                                                    :aria-label="`Товар, строка ${index + 1}`" @change="onItemChange(item, $event)">
                                                <template #value="{value, placeholder}">
                                                    <span v-if="value" class="flex min-w-0 flex-col leading-tight">
                                                        <span v-if="itemCategory(item)" class="truncate text-xs text-slate-500 dark:text-slate-400">{{ itemCategory(item) }}</span>
                                                        <span class="truncate font-semibold">{{ itemLabel(item) }}</span>
                                                    </span>
                                                    <span v-else class="text-slate-400">{{ placeholder }}</span>
                                                </template>
                                            </Select>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-1">
                                            <span class="min-w-0 truncate text-sm" :title="item.barcodes || undefined">
                                                {{ barcodeList(item)[0] || '—' }}
                                            </span>
                                            <span v-if="barcodeList(item).length > 1" class="ob-count">+{{ barcodeList(item).length - 1 }}</span>
                                            <Button v-if="item.barcodes" icon="pi pi-pencil" severity="secondary" text rounded size="small"
                                                    :aria-label="`Штрих-коды, строка ${index + 1}`" @click="$refs['barcodeModal_' + index][0].open()" />
                                        </div>
                                        <Select v-model="item.warehouse_id" :options="warehouseOptions" optionLabel="label" optionValue="value"
                                                placeholder="Выберите склад" size="small" fluid class="ob-warehouse-select"
                                                :aria-label="`Склад, строка ${index + 1}`" />
                                        <BarcodeListModal :ref="'barcodeModal_' + index"
                                                          :barcodes="item.barcodes"
                                                          :item-name="itemLabel(item)"
                                                          :wire="wire"
                                                          @update:barcodes="val => { item.barcodes = val; item.amount = val ? val.split(',').filter(b => b.trim()).length : 0 }" />
                                    </td>
                                    <td>
                                        <InputNumber v-model="item.amount" :min="0.01" :maxFractionDigits="2" locale="ru-RU" showButtons buttonLayout="horizontal"
                                                     incrementIcon="pi pi-plus" decrementIcon="pi pi-minus" inputClass="text-center" size="small" fluid
                                                     style="--p-inputnumber-button-width: 1.75rem"
                                                     :aria-label="`Количество, строка ${index + 1}`" />
                                        <span v-if="boxBreakdown(item)" class="ob-count mt-1 inline-flex items-center gap-1">
                                            <i class="pi pi-box" style="font-size: 10px" aria-hidden="true" />{{ boxBreakdown(item) }}
                                        </span>
                                    </td>
                                    <td>
                                        <InputNumber v-model="item.price" :minFractionDigits="0" :maxFractionDigits="2" mode="decimal" locale="ru-RU" size="small" fluid
                                                     :aria-label="`Цена, строка ${index + 1}`" />
                                    </td>
                                    <td class="whitespace-nowrap text-right font-bold tabular-nums">
                                        {{ formatNumber((parseFloat(item.amount) || 0) * (parseFloat(item.price) || 0)) }}
                                    </td>
                                    <td>
                                        <Button icon="pi pi-trash" severity="danger" text rounded size="small" :aria-label="`Удалить товар, строка ${index + 1}`" @click="removeItem(index)" />
                                    </td>
                                </tr>
                                <tr v-if="items.length === 0">
                                    <td colspan="7" class="py-8 text-center text-slate-400">Отсканируйте штрих-код или добавьте товар вручную</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap justify-center gap-2 px-4 pb-4">
                        <Button label="Добавить товар" icon="pi pi-plus" outlined @click="addItem" />
                        <Button v-if="props.mingleData.canCreateGood" label="Создать товар" icon="pi pi-box" severity="secondary" outlined @click="openGoodDialog" />
                    </div>
                </section>

                <!-- To'lovlar va sdacha -->
                <div class="grid gap-4 2xl:grid-cols-2">
                    <section v-for="section in [{key: 'payments', title: 'Платежи', icon: 'pi-database', rows: payments, add: addPayment, remove: removePayment, addLabel: 'Добавить платеж', empty: 'Платежи не добавлены'}, {key: 'changes', title: 'Сдача', icon: 'pi-sync', rows: changes, add: addChange, remove: removeChange, addLabel: 'Добавить сдачу', empty: 'Сдача не добавлена'}]"
                             :key="section.key" class="ob-card">
                        <div class="flex flex-wrap items-center justify-between gap-3 px-4 pt-3">
                            <h2 class="ob-section-title"><i :class="['pi', section.icon]" aria-hidden="true" />{{ section.title }}</h2>
                            <Button :label="section.addLabel" icon="pi pi-plus" severity="secondary" outlined size="small" @click="section.add" />
                        </div>
                        <div class="overflow-x-auto p-4">
                            <table v-if="section.rows.length" class="ob-table w-full min-w-[34rem]">
                                <thead>
                                    <tr>
                                        <th class="w-8">#</th>
                                        <th>Касса</th>
                                        <th class="w-32">Сумма</th>
                                        <th class="w-24">Валюта</th>
                                        <th class="w-36">Способ</th>
                                        <th class="w-10"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template v-for="(row, rowIndex) in section.rows" :key="rowIndex">
                                        <tr class="ob-money-row">
                                            <td class="text-slate-500">{{ rowIndex + 1 }}</td>
                                            <td>
                                                <Select v-model="row.cashbox_id" :options="cashboxOptions(row.cashbox_category_id)" optionLabel="label" optionValue="value"
                                                        placeholder="Выберите кассу" size="small" fluid :aria-label="`${section.title}: касса, строка ${rowIndex + 1}`" />
                                            </td>
                                            <td>
                                                <InputNumber v-model="row.amount" :minFractionDigits="0" :maxFractionDigits="2" mode="decimal" locale="ru-RU" size="small" fluid
                                                             :aria-label="`${section.title}: сумма, строка ${rowIndex + 1}`" />
                                            </td>
                                            <td>
                                                <Select v-model="row.currency_id" :options="currencyOptions" optionLabel="label" optionValue="value" size="small" fluid
                                                        :aria-label="`${section.title}: валюта, строка ${rowIndex + 1}`" />
                                            </td>
                                            <td>
                                                <Select :modelValue="row.cashbox_category_id" :options="cashboxCategories" optionLabel="label" optionValue="value"
                                                        placeholder="Все" showClear size="small" fluid :aria-label="`${section.title}: способ, строка ${rowIndex + 1}`"
                                                        @update:modelValue="value => selectCashboxCategory(row, value ?? null, cashboxes)" />
                                            </td>
                                            <td>
                                                <Button icon="pi pi-trash" severity="danger" text rounded size="small" :aria-label="`${section.title}: удалить строку ${rowIndex + 1}`" @click="section.remove(rowIndex)" />
                                            </td>
                                        </tr>
                                        <tr class="ob-money-details">
                                            <td></td>
                                            <td colspan="5">
                                                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-slate-500 dark:text-slate-400">
                                                    <label class="inline-flex items-center gap-2">Дата
                                                        <DatePicker v-model="row.date" dateFormat="dd.mm.yy" size="small" class="w-32" @update:modelValue="fillDefaultRate(row)" />
                                                    </label>
                                                    <label v-if="isCrossCurrency(row)" class="inline-flex items-center gap-2">Курс
                                                        <InputNumber v-model="row.exchange_rate" :minFractionDigits="0" :maxFractionDigits="4" :min="0" mode="decimal" locale="ru-RU" size="small" class="w-32" />
                                                    </label>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            <p v-else class="flex items-center justify-center gap-2 py-6 text-sm text-slate-500 dark:text-slate-400">
                                <i class="pi pi-info-circle" aria-hidden="true" />{{ section.empty }}
                            </p>
                        </div>
                    </section>
                </div>
            </div>

            <!-- Itoglar -->
            <aside class="flex flex-col gap-4 xl:sticky xl:top-20">
                <section class="ob-card p-4">
                    <h2 class="mb-3 flex items-center gap-2 text-base font-bold"><i class="pi pi-file text-blue-600 dark:text-blue-400" aria-hidden="true" />Итоги заказа</h2>
                    <dl class="ob-summary">
                        <div><dt><i class="pi pi-shopping-cart" aria-hidden="true" />Товаров</dt><dd>{{ positionsLabel(items.length) }}</dd></div>
                        <div><dt><i class="pi pi-box" aria-hidden="true" />Количество</dt><dd>{{ formatNumber(totalQuantity) }} шт</dd></div>
                        <div><dt><span class="ob-sigma" aria-hidden="true">Σ</span>Сумма</dt><dd>{{ formatNumber(totalAmount) }} {{ getCurrencyName(form.currency_id) }}</dd></div>
                        <div><dt><i class="pi pi-wallet" aria-hidden="true" />Оплачено</dt><dd>{{ formatNumber(paidAmount) }} {{ getCurrencyName(form.currency_id) }}</dd></div>
                        <div v-if="changesAmount"><dt><i class="pi pi-sync" aria-hidden="true" />Сдача</dt><dd>{{ formatNumber(changesAmount) }} {{ getCurrencyName(form.currency_id) }}</dd></div>
                        <div><dt><i class="pi pi-percentage" aria-hidden="true" />Скидка (уступка)</dt><dd>{{ formatNumber(form.discount) }} {{ getCurrencyName(form.currency_id) }}</dd></div>
                    </dl>
                    <div class="ob-debt" :class="debtAmount > 0 ? 'ob-debt-open' : 'ob-debt-closed'">
                        <span class="inline-flex items-center gap-2"><i class="pi pi-calculator" aria-hidden="true" />Долг</span>
                        <b>{{ formatNumber(debtAmount) }} {{ getCurrencyName(form.currency_id) }}</b>
                    </div>
                </section>

                <section class="ob-card flex flex-col gap-2 p-4">
                    <Button :label="isEdit ? 'Сохранить изменения' : 'Сохранить продажу'" icon="pi pi-check" :loading="saving" fluid @click="save" />
                    <Button v-if="urls.receipt" as="a" :href="urls.receipt" target="_blank" label="Печать" icon="pi pi-print" severity="secondary" outlined fluid />
                    <Button v-else label="Печать" icon="pi pi-print" severity="secondary" outlined fluid disabled v-tooltip.top="'Доступно после сохранения'" />
                    <Button v-if="urls.index" as="a" :href="urls.index" label="Отмена" icon="pi pi-times" severity="secondary" outlined fluid />
                </section>
            </aside>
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

<style scoped>
.ob-page { --ob-border: #e5ecf6; --ob-heading: #f3f6fc; --ob-surface: #ffffff; --ob-muted: #64748b; }

.ob-card {
    border: 1px solid var(--ob-border);
    border-radius: .85rem;
    background: var(--ob-surface);
    box-shadow: 0 2px 5px #16356c08;
}

.ob-tile {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    border-radius: .75rem;
    color: #2563eb;
    background: #eaf2ff;
}

.ob-field { display: flex; min-width: 0; flex-direction: column; gap: .45rem; }
.ob-field > label, .ob-label { display: inline-flex; align-items: center; gap: .45rem; font-size: .85rem; font-weight: 600; }
.ob-field > label .pi, .ob-label .pi { color: #2563eb; }

.ob-segmented { display: inline-flex; width: fit-content; overflow: hidden; border: 1px solid var(--ob-border); border-radius: .55rem; }
.ob-segmented button { padding: .5rem .85rem; font-size: .85rem; font-weight: 600; color: var(--ob-muted); background: var(--ob-surface); cursor: pointer; }
.ob-segmented button + button { border-left: 1px solid var(--ob-border); }
.ob-segmented button[aria-pressed="true"] { color: #ffffff; background: #2563eb; }
.ob-segmented button:focus-visible { outline: 2px solid #2563eb; outline-offset: -2px; }

.ob-delivery-toggle { display: inline-flex; align-items: center; gap: .55rem; width: fit-content; padding-top: 1.7rem; font-size: .9rem; font-weight: 600; cursor: pointer; }
.ob-delivery-toggle .pi-truck { color: #2563eb; font-size: 1.1rem; }
.ob-delivery-toggle[aria-pressed="true"] { padding-top: 0; }

.ob-section-title { display: inline-flex; align-items: center; gap: .55rem; padding-bottom: .5rem; border-bottom: 2px solid #2563eb; font-size: 1.05rem; font-weight: 700; }
.ob-section-title .pi { color: #2563eb; }

.ob-table { border-collapse: collapse; font-size: .85rem; }
.ob-table th { padding: .6rem .5rem; background: var(--ob-heading); font-weight: 600; text-align: left; white-space: nowrap; }
.ob-table th.text-right { text-align: right; }
.ob-table th.text-center { text-align: center; }
.ob-table td { padding: .5rem; border-top: 1px solid var(--ob-border); vertical-align: middle; }
.ob-table .ob-money-details td { padding-top: 0; border-top: 0; }

.ob-item-tile { display: inline-grid; flex-shrink: 0; place-items: center; width: 2.4rem; height: 2.4rem; border-radius: .55rem; color: var(--ob-muted); background: var(--ob-heading); }
.ob-item-select :deep(.p-select-label) { padding-top: .35rem; padding-bottom: .35rem; }
.ob-warehouse-select:not(.p-select-open) { background: transparent; border-color: transparent; box-shadow: none; }
.ob-warehouse-select:not(.p-select-open) :deep(.p-select-label) { padding: .2rem 0; color: var(--ob-muted); }
.ob-warehouse-select:not(.p-select-open) :deep(.p-select-dropdown) { display: none; }
.ob-warehouse-select:hover :deep(.p-select-label), .ob-warehouse-select:focus-within :deep(.p-select-label) { text-decoration: underline; }
.ob-count { width: fit-content; padding: .05rem .4rem; border-radius: .4rem; font-size: .72rem; font-weight: 600; color: var(--ob-muted); background: var(--ob-heading); white-space: nowrap; }

.ob-summary { display: flex; flex-direction: column; }
.ob-summary > div { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .6rem 0; border-bottom: 1px solid var(--ob-border); font-size: .9rem; }
.ob-summary dt { display: inline-flex; align-items: center; gap: .6rem; color: var(--ob-muted); }
.ob-summary dt .pi, .ob-sigma { width: 1rem; color: #64748b; text-align: center; font-weight: 700; }
.ob-summary dd { font-weight: 700; text-align: right; white-space: nowrap; }

.ob-debt { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-top: .9rem; padding: .8rem 1rem; border-radius: .6rem; font-size: .95rem; }
.ob-debt b { font-size: 1.05rem; white-space: nowrap; }
.ob-debt-open { color: #b91c1c; background: #fdecee; }
.ob-debt-closed { color: #15803d; background: #e3f8eb; }

/* `.dark` sits on <html>, so a plain ancestor selector keeps the scoped attribute on the element itself. */
.dark .ob-page { --ob-border: #334155; --ob-heading: #202d42; --ob-surface: #182235; --ob-muted: #94a3b8; }
.dark .ob-tile { color: #93c5fd; background: rgb(59 130 246 / 18%); }
.dark .ob-debt-open { color: #fca5a5; background: rgb(239 68 68 / 15%); }
.dark .ob-debt-closed { color: #86efac; background: rgb(34 197 94 / 15%); }
</style>
