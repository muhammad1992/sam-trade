<script setup>
import {computed, onMounted, reactive, ref, watch} from 'vue'
import Button from 'primevue/button'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import DatePicker from 'primevue/datepicker'
import Select from 'primevue/select'
import Toast from 'primevue/toast'
import {useToast} from 'primevue/usetoast'
import FilterCard from '../../../../Inventory/resources/js/shared/FilterCard.vue'
import InventoryHeader from '../../../../Inventory/resources/js/shared/InventoryHeader.vue'
import StatCard from '../../../../Inventory/resources/js/shared/StatCard.vue'
import TableFooter from '../../../../Inventory/resources/js/shared/TableFooter.vue'
import {mountPageAction, onRecordsChanged, usePagination} from '../../../../Inventory/resources/js/shared/composables.js'
import {formatDate, formatMoneyTotals, formatNumber, monthRange, percentChange, toDateKey} from '../../../../Inventory/resources/js/shared/format.js'
import {printableTableHtml, printHtml} from '../shared/printTable.js'
import PaymentFormDialog from './PaymentFormDialog.vue'
import {amountsByCurrency, averageBaseAmount, CASHBOX_CATEGORY_ICONS, filterPayments, orderOptions, PAYMENT_TABS, paymentTabCounts} from './payments.js'

const props = defineProps({wire: Object, mingleData: {type: Object, default: () => ({})}})
const toast = useToast()
const {
    customers = [], cashboxes = [], cashbox_categories: cashboxCategories = [], currencies = [],
    base_currency_id: baseCurrencyId = 1, can = {},
} = props.mingleData
const today = props.mingleData.today ?? toDateKey(new Date())
const usdCurrencyId = currencies.find(currency => currency.id !== baseCurrencyId)?.id ?? null
const currencyName = id => currencies.find(currency => currency.id === id)?.name ?? ''
const categoryIcon = id => CASHBOX_CATEGORY_ICONS[cashboxCategories.find(category => category.id === id)?.name] ?? 'pi-wallet'

const rows = ref([])
const previousCount = ref(null)
const loading = ref(false)
const loadError = ref('')
const period = ref(monthRange(today))
const tab = ref('all')
const dateOrder = ref(-1)
const selection = ref([])
const exporting = ref(false)
const formVisible = ref(false)
const editedPayment = ref(null)
const filters = reactive({customer_id: null, order_id: null, cashbox_id: null, currency_id: null})

const tabCounts = computed(() => paymentTabCounts(rows.value, filters))
const tabs = computed(() => PAYMENT_TABS.map(item => ({...item, count: tabCounts.value[item.value]})))
const filteredRows = computed(() => {
    const result = filterPayments(rows.value, filters, tab.value)
    return dateOrder.value < 0 ? result : [...result].sort((a, b) => a.date.localeCompare(b.date) || a.id - b.id)
})
const {first, pageSize, pagedRows} = usePagination(filteredRows, 10)
const orders = computed(() => orderOptions(rows.value))
const hasFilters = computed(() => Object.values(filters).some(value => value != null))
const defaultPeriod = monthRange(today).map(toDateKey).join()
const canReset = computed(() => hasFilters.value || tab.value !== 'all' || (period.value ?? []).map(toDateKey).join() !== defaultPeriod)

const cards = computed(() => {
    const totals = amountsByCurrency(filteredRows.value)
    const trend = !hasFilters.value && tab.value === 'all' ? percentChange(filteredRows.value.length, previousCount.value) : null

    return [
        {label: 'Всего платежей', value: formatNumber(filteredRows.value.length), icon: 'pi-money-bill', tone: 'blue', trend},
        {label: `Сумма платежей (${currencyName(baseCurrencyId)})`, value: formatNumber(totals[baseCurrencyId]), unit: currencyName(baseCurrencyId), icon: 'pi-wallet', tone: 'green'},
        ...(usdCurrencyId ? [{label: `Сумма платежей (${currencyName(usdCurrencyId)})`, value: formatNumber(totals[usdCurrencyId]), unit: currencyName(usdCurrencyId), icon: 'pi-dollar', tone: 'amber'}] : []),
        {label: 'Средний платеж', value: formatNumber(Math.round(averageBaseAmount(filteredRows.value, baseCurrencyId))), unit: currencyName(baseCurrencyId), icon: 'pi-calculator', tone: 'purple'},
    ]
})
const pageTotal = computed(() => formatMoneyTotals(amountsByCurrency(pagedRows.value), currencies, baseCurrencyId))
const selectedIds = computed(() => selection.value.map(row => row.id))

let loadVersion = 0
async function loadRows() {
    const [from, to] = period.value ?? []
    if (!from || !to) {
        return
    }
    const version = ++loadVersion
    loading.value = true
    loadError.value = ''
    try {
        const result = await props.wire.loadRows(toDateKey(from), toDateKey(to))
        if (version === loadVersion) {
            rows.value = result?.rows ?? []
            previousCount.value = result?.previous_count ?? null
            selection.value = []
        }
    } catch (error) {
        console.error('Unable to load payments:', error)
        if (version === loadVersion) {
            loadError.value = 'Не удалось загрузить платежи. Попробуйте ещё раз.'
        }
    } finally {
        if (version === loadVersion) {
            loading.value = false
        }
    }
}

function openCreate() {
    editedPayment.value = null
    formVisible.value = true
}

function openEdit(row) {
    editedPayment.value = row
    formVisible.value = true
}

function onPaymentSaved(message) {
    toast.add({severity: 'success', summary: message, life: 3000})

    return loadRows()
}

function resetFilters() {
    Object.assign(filters, {customer_id: null, order_id: null, cashbox_id: null, currency_id: null})
    tab.value = 'all'
    period.value = monthRange(today)
}

async function exportRows(ids) {
    exporting.value = true
    try {
        await props.wire.exportPayments(ids)
    } catch (error) {
        console.error('Unable to export payments:', error)
        toast.add({severity: 'error', summary: 'Не удалось выгрузить Excel', detail: 'Попробуйте ещё раз.', life: 5000})
    } finally {
        exporting.value = false
    }
}

function printRows() {
    const [from, to] = (period.value ?? []).map(toDateKey)
    const printed = printHtml(printableTableHtml({
        title: 'Платежи',
        subtitle: `Период: ${formatDate(from)} – ${formatDate(to)} · ${formatNumber(filteredRows.value.length)} платежей · ${formatMoneyTotals(amountsByCurrency(filteredRows.value), currencies, baseCurrencyId)}`,
        headings: ['№', 'Дата', 'Клиент', 'Заказ', 'Сумма', 'Валюта', 'Касса', 'Описание'],
        rows: filteredRows.value.map(row => [row.id, formatDate(row.date), row.customer_name, row.order_id ? `Заказ #${row.order_id}` : null, formatNumber(row.amount), row.currency, row.cashbox_name, row.note]),
        numericColumns: [4],
    }))
    if (!printed) {
        toast.add({severity: 'warn', summary: 'Разрешите всплывающие окна для печати', life: 4000})
    }
}

watch(period, loadRows)
watch([() => ({...filters}), tab], () => {
    selection.value = []
}, {deep: true})
onMounted(loadRows)
onRecordsChanged(loadRows)
</script>

<template>
    <div class="inv-page flex min-w-0 flex-col gap-4" :aria-busy="loading">
        <Toast />
        <InventoryHeader title="Платежи" subtitle="Поступления от клиентов по заказам, продажам и договорам" icon="pi-money-bill">
            <template #actions>
                <Button label="Экспорт" icon="pi pi-download" severity="secondary" :loading="exporting" :disabled="!filteredRows.length" @click="exportRows(filteredRows.map(row => row.id))" />
                <Button label="Печать" icon="pi pi-print" severity="secondary" :disabled="!filteredRows.length" @click="printRows" />
                <Button v-if="can.create" label="Создать платеж" icon="pi pi-plus" @click="openCreate" />
            </template>
        </InventoryHeader>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Сводка платежей">
            <StatCard v-for="card in cards" :key="card.label" v-bind="card" />
        </section>

        <FilterCard class="pay-filters" :filters="filters" :categories="[]" :items="[]" :warehouses="[]" :fields="[]" :can-reset="canReset" @reset="resetFilters">
            <template #start>
                <div class="inv-field">
                    <label for="pay-filter-period">Период</label>
                    <DatePicker v-model="period" input-id="pay-filter-period" selection-mode="range" date-format="dd.mm.yy" :manual-input="false" show-icon icon-display="input" fluid />
                </div>
                <div class="inv-field">
                    <label for="pay-filter-customer">Клиент</label>
                    <Select v-model="filters.customer_id" :options="customers" option-label="name" option-value="id" input-id="pay-filter-customer" placeholder="Все клиенты" show-clear filter fluid />
                </div>
                <div class="inv-field">
                    <label for="pay-filter-order">Заказ</label>
                    <Select v-model="filters.order_id" :options="orders" option-label="name" option-value="id" input-id="pay-filter-order" placeholder="Все заказы" empty-message="Нет заказов" show-clear filter fluid />
                </div>
                <div class="inv-field">
                    <label for="pay-filter-cashbox">Касса</label>
                    <Select v-model="filters.cashbox_id" :options="cashboxes" option-label="name" option-value="id" input-id="pay-filter-cashbox" placeholder="Все кассы" show-clear filter fluid />
                </div>
                <div class="inv-field">
                    <label for="pay-filter-currency">Валюта</label>
                    <Select v-model="filters.currency_id" :options="currencies" option-label="name" option-value="id" input-id="pay-filter-currency" placeholder="Все" show-clear fluid />
                </div>
            </template>
        </FilterCard>

        <div v-if="loadError" role="alert" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-200">
            {{ loadError }}
            <button type="button" class="font-semibold underline" @click="loadRows">Повторить</button>
        </div>

        <nav class="inv-tabs" aria-label="Тип платежа">
            <button v-for="item in tabs" :key="item.value" type="button" class="inv-tab" :aria-pressed="tab === item.value" @click="tab = item.value">
                <i v-if="item.icon" :class="['pi', item.icon]" aria-hidden="true" />
                {{ item.label }} ({{ formatNumber(item.count) }})
            </button>
        </nav>

        <section class="inv-card inv-table-card" aria-label="Список платежей">
            <div v-if="selection.length" class="inv-bulk">
                <span class="font-semibold">Выбрано: {{ selection.length }}</span>
                <Button label="Экспорт" icon="pi pi-file-excel" size="small" severity="secondary" :loading="exporting" @click="exportRows(selectedIds)" />
                <Button v-if="can.delete_any" label="Удалить" icon="pi pi-trash" size="small" severity="danger" outlined @click="mountPageAction(wire, 'deleteSelected', {ids: selectedIds})" />
                <Button label="Снять выбор" size="small" text @click="selection = []" />
            </div>
            <DataTable v-model:selection="selection" :value="pagedRows" data-key="key" :loading="loading" size="small" class="inv-table" :table-style="{minWidth: '1100px'}">
                <Column selection-mode="multiple" style="width: 2.75rem" />
                <Column header="№" style="width: 5rem">
                    <template #body="{data}">
                        <a v-if="data.view_url" :href="data.view_url" class="inv-link">{{ data.id }}</a>
                        <span v-else class="font-semibold">{{ data.id }}</span>
                    </template>
                </Column>
                <Column style="width: 7rem">
                    <template #header>
                        <button type="button" class="inv-sort-button" :aria-label="dateOrder < 0 ? 'Сначала старые' : 'Сначала новые'" @click="dateOrder = -dateOrder">
                            Дата <i :class="['pi', dateOrder < 0 ? 'pi-sort-amount-down' : 'pi-sort-amount-up-alt', 'text-xs']" aria-hidden="true" />
                        </button>
                    </template>
                    <template #body="{data}"><span class="whitespace-nowrap">{{ formatDate(data.date) }}</span></template>
                </Column>
                <Column header="Клиент" style="min-width: 11rem">
                    <template #body="{data}">
                        <span class="inline-flex items-center gap-2">
                            <i class="pi pi-user text-blue-600 dark:text-blue-300" aria-hidden="true" />
                            <a v-if="data.customer_url" :href="data.customer_url" class="font-medium hover:text-blue-600">{{ data.customer_name }}</a>
                            <span v-else class="font-medium">{{ data.customer_name ?? '—' }}</span>
                        </span>
                    </template>
                </Column>
                <Column header="Заказ">
                    <template #body="{data}">
                        <a v-if="data.order_url" :href="data.order_url" class="inv-link whitespace-nowrap">Заказ #{{ data.order_id }}</a>
                        <span v-else class="text-slate-400">—</span>
                    </template>
                </Column>
                <Column header="Сумма" header-class="inv-num" body-class="inv-num">
                    <template #body="{data}"><b>{{ formatNumber(data.amount) }}</b></template>
                </Column>
                <Column header="Валюта" header-class="inv-center" body-class="inv-center">
                    <template #body="{data}"><span class="inv-badge inv-badge-info">{{ data.currency }}</span></template>
                </Column>
                <Column header="Касса" style="min-width: 11rem">
                    <template #body="{data}">
                        <span class="inline-flex items-center gap-2">
                            <i :class="['pi', categoryIcon(data.cashbox_category_id), 'pay-cashbox-icon']" aria-hidden="true" />
                            {{ data.cashbox_name ?? '—' }}
                        </span>
                    </template>
                </Column>
                <Column header="Описание">
                    <template #body="{data}"><span class="inv-note" :title="data.note || undefined">{{ data.note || '—' }}</span></template>
                </Column>
                <Column header="Действия" header-class="inv-actions" style="width: 7.5rem">
                    <template #body="{data}">
                        <div class="flex items-center justify-end gap-0.5">
                            <a v-if="data.view_url" :href="data.view_url" class="inv-icon-button" :aria-label="`Просмотр платежа ${data.id}`" v-tooltip.top="'Просмотр'"><i class="pi pi-eye" aria-hidden="true" /></a>
                            <button v-if="data.can_update" type="button" class="inv-icon-button" :aria-label="`Изменить платеж ${data.id}`" v-tooltip.top="'Изменить'" @click="openEdit(data)"><i class="pi pi-pencil" aria-hidden="true" /></button>
                            <button v-if="data.can_delete" type="button" class="inv-icon-button inv-icon-button-danger" :aria-label="`Удалить платеж ${data.id}`" v-tooltip.top="'Удалить'" @click="mountPageAction(wire, 'delete', {record: data.id})"><i class="pi pi-trash" aria-hidden="true" /></button>
                        </div>
                    </template>
                </Column>
                <template #empty>
                    <div class="flex flex-col items-center gap-2 py-14 text-slate-500">
                        <i class="pi pi-inbox text-3xl text-slate-300" aria-hidden="true" />
                        <p class="font-medium">{{ loading ? 'Загрузка…' : 'Платежи не найдены' }}</p>
                        <Button v-if="canReset && !loading" label="Сбросить фильтры" text @click="resetFilters" />
                    </div>
                </template>
            </DataTable>
            <TableFooter v-model:first="first" v-model:rows="pageSize" :total="filteredRows.length" noun="платежей">
                <template #totals>
                    <span class="text-sm text-slate-600 dark:text-slate-300">Итого на странице:</span>
                    <span class="inv-chip font-semibold">{{ pageTotal }}</span>
                </template>
            </TableFooter>
        </section>

        <PaymentFormDialog v-if="can.create || can.update" v-model:visible="formVisible" :payment="editedPayment" :customers="customers" :cashboxes="cashboxes" :cashbox-categories="cashboxCategories"
                           :currencies="currencies" :base-currency-id="baseCurrencyId" :today="today" :wire="wire" @saved="onPaymentSaved" />
    </div>
</template>

<style scoped>
@media (min-width: 1280px) {
    .pay-filters { grid-template-columns: minmax(0, 1.2fr) repeat(4, minmax(0, 1fr)) auto; }
}

.pay-cashbox-icon { color: #16a34a; }
.dark .pay-cashbox-icon { color: #5fd58f; }
</style>
