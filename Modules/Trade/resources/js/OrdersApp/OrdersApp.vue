<script setup>
import {computed, onMounted, reactive, ref, watch} from 'vue'
import Button from 'primevue/button'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import DatePicker from 'primevue/datepicker'
import Menu from 'primevue/menu'
import Popover from 'primevue/popover'
import Select from 'primevue/select'
import Toast from 'primevue/toast'
import {useToast} from 'primevue/usetoast'
import FilterCard from '../../../../Inventory/resources/js/shared/FilterCard.vue'
import PageHeader from '@/js/shared/listPage/PageHeader.vue'
import StatCard from '@/js/shared/listPage/StatCard.vue'
import TableFooter from '@/js/shared/listPage/TableFooter.vue'
import {mountPageAction, onRecordsChanged, usePagination} from '@/js/shared/listPage/composables.js'
import {useProductFilters} from '../../../../Inventory/resources/js/shared/useProductFilters.js'
import {formatDate, formatMoneyTotals, formatNumber, monthRange, percentChange, plural, toDateKey} from '@/js/shared/listPage/format.js'
import {printableTableHtml, printHtml} from '../shared/printTable.js'
import {matchesOrderFilters, PAYMENT_STATUS_OPTIONS, productTotals, STATUS_CARDS, statusCounts, totalsByCurrency} from './orders.js'

const props = defineProps({wire: Object, mingleData: {type: Object, default: () => ({})}})
const toast = useToast()
const {
    customers = [], categories = [], goods = [], cashboxes = [], statuses = [], currencies = [],
    base_currency_id: baseCurrencyId = 1, urls = {}, can = {},
} = props.mingleData
const today = props.mingleData.today ?? toDateKey(new Date())
const defaultStatus = statuses[0]?.value ?? null
const usdCurrencyId = currencies.find(currency => currency.id !== baseCurrencyId)?.id ?? null
const currencyName = id => currencies.find(currency => currency.id === id)?.name ?? ''

const rows = ref([])
const previousCount = ref(null)
const loading = ref(false)
const loadError = ref('')
const period = ref(monthRange(today))
const status = ref(props.mingleData.initial_status ?? defaultStatus)
const dateOrder = ref(-1)
const selection = ref([])
const exporting = ref(false)
const productsRow = ref(null)
const productsPopover = ref(null)
const printRow = ref(null)
const printMenu = ref(null)
const {filters: productFilters, itemOptions, reset: resetProductFilters} = useProductFilters(goods)
const filters = reactive({customer_id: null, payment_status: null, cashbox_id: null})

const allFilters = computed(() => ({...filters, category_id: productFilters.category_id, item_id: productFilters.item_id}))
const baseRows = computed(() => rows.value.filter(row => matchesOrderFilters(row, allFilters.value)))
const counts = computed(() => statusCounts(baseRows.value))
const statusCards = computed(() => statuses.map(item => ({...item, ...STATUS_CARDS[item.value], count: counts.value[item.value] ?? 0})))
const filteredRows = computed(() => {
    const result = baseRows.value.filter(row => status.value == null || row.status === status.value)
    return dateOrder.value < 0 ? result : [...result].sort((a, b) => a.date.localeCompare(b.date) || a.id - b.id)
})
const {first, pageSize, pagedRows} = usePagination(filteredRows, 10)
const hasFilters = computed(() => Object.values(allFilters.value).some(value => value != null))
const defaultPeriod = monthRange(today).map(toDateKey).join()
const canReset = computed(() => hasFilters.value || status.value !== defaultStatus || (period.value ?? []).map(toDateKey).join() !== defaultPeriod)

const cards = computed(() => {
    const totals = totalsByCurrency(baseRows.value)
    const quantity = baseRows.value.reduce((total, row) => total + Number(row.quantity), 0)

    return [
        {label: 'Всего продаж', value: formatNumber(baseRows.value.length), icon: 'pi-shopping-cart', tone: 'blue', trend: hasFilters.value ? null : percentChange(baseRows.value.length, previousCount.value)},
        {label: `Сумма продаж (${currencyName(baseCurrencyId)})`, value: formatNumber(totals[baseCurrencyId]), unit: currencyName(baseCurrencyId), icon: 'pi-wallet', tone: 'green'},
        ...(usdCurrencyId ? [{label: `Сумма продаж (${currencyName(usdCurrencyId)})`, value: formatNumber(totals[usdCurrencyId]), unit: currencyName(usdCurrencyId), icon: 'pi-dollar', tone: 'amber'}] : []),
        {label: 'Товаров продано', value: formatNumber(quantity), unit: 'шт', icon: 'pi-box', tone: 'purple'},
    ]
})
const pageTotal = computed(() => formatMoneyTotals(totalsByCurrency(pagedRows.value), currencies, baseCurrencyId))
const soldProducts = computed(() => productTotals(filteredRows.value))
const selectedIds = computed(() => selection.value.map(row => row.id))
const printItems = computed(() => [
    {label: 'Квитанция', icon: 'pi pi-print', url: printRow.value?.receipt_url, target: '_blank'},
    {label: 'Квитанция (QZ Tray)', icon: 'pi pi-print', command: () => mountPageAction(props.wire, 'receipt', {record: printRow.value?.id})},
])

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
        console.error('Unable to load orders:', error)
        if (version === loadVersion) {
            loadError.value = 'Не удалось загрузить продажи. Попробуйте ещё раз.'
        }
    } finally {
        if (version === loadVersion) {
            loading.value = false
        }
    }
}

function toggleStatus(value) {
    status.value = status.value === value ? null : value
}

function resetFilters() {
    resetProductFilters()
    Object.assign(filters, {customer_id: null, payment_status: null, cashbox_id: null})
    status.value = defaultStatus
    period.value = monthRange(today)
}

function showProducts(event, row) {
    productsRow.value = row
    productsPopover.value?.toggle(event)
}

function showPrintMenu(event, row) {
    printRow.value = row
    printMenu.value?.toggle(event)
}

async function exportRows(ids) {
    exporting.value = true
    try {
        await props.wire.exportOrders(ids)
    } catch (error) {
        console.error('Unable to export orders:', error)
        toast.add({severity: 'error', summary: 'Не удалось выгрузить Excel', detail: 'Попробуйте ещё раз.', life: 5000})
    } finally {
        exporting.value = false
    }
}

function printRows() {
    const [from, to] = (period.value ?? []).map(toDateKey)
    const printed = printHtml(printableTableHtml({
        title: 'Продажи',
        subtitle: `Период: ${formatDate(from)} – ${formatDate(to)} · ${formatNumber(filteredRows.value.length)} заказов · ${formatMoneyTotals(totalsByCurrency(filteredRows.value), currencies, baseCurrencyId)}`,
        headings: ['№ заказа', 'Дата', 'Клиент', 'Сумма', 'Оплачено', 'Долг', 'Валюта', 'Товары', 'Количество', 'Статус'],
        rows: filteredRows.value.map(row => [row.number, `${formatDate(row.date)} ${row.time ?? ''}`, row.customer_name, formatNumber(row.total), formatNumber(row.paid), formatNumber(row.debt), row.currency, row.positions, `${formatNumber(row.quantity)} шт`, row.status_label]),
        numericColumns: [3, 4, 5, 7, 8],
    }))
    if (!printed) {
        toast.add({severity: 'warn', summary: 'Разрешите всплывающие окна для печати', life: 4000})
    }
}

watch(period, loadRows)
watch([() => ({...allFilters.value}), status], () => {
    selection.value = []
}, {deep: true})
onMounted(loadRows)
onRecordsChanged(loadRows)
</script>

<template>
    <div class="lp-page flex min-w-0 flex-col gap-4" :aria-busy="loading">
        <Toast />
        <PageHeader title="Продажи" subtitle="Управление заказами и продажами" icon="pi-shopping-cart">
            <template #actions>
                <Button label="Экспорт" icon="pi pi-download" severity="secondary" :loading="exporting" :disabled="!filteredRows.length" @click="exportRows(filteredRows.map(row => row.id))" />
                <Button label="Печать" icon="pi pi-print" severity="secondary" :disabled="!filteredRows.length" @click="printRows" />
                <Button v-if="urls.create" as="a" :href="urls.create" label="Создать продажу" icon="pi pi-plus" />
            </template>
        </PageHeader>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Сводка продаж">
            <StatCard v-for="card in cards" :key="card.label" v-bind="card" />
        </section>

        <nav class="grid grid-cols-1 gap-3 md:grid-cols-3" aria-label="Статус заказа">
            <button v-for="card in statusCards" :key="card.value" type="button" class="ord-status" :class="`lp-tone-${card.tone}`"
                    :aria-pressed="status === card.value" @click="toggleStatus(card.value)">
                <span class="inline-flex items-center gap-3">
                    <i :class="['pi', card.icon, 'text-lg']" aria-hidden="true" />
                    {{ card.label }}
                </span>
                <span class="ord-status-count">{{ formatNumber(card.count) }}</span>
            </button>
        </nav>

        <FilterCard class="ord-filters" :filters="productFilters" :categories="categories" :items="itemOptions" :warehouses="[]" :fields="['category', 'item']" :can-reset="canReset" @reset="resetFilters">
            <template #start>
                <div class="lp-field">
                    <label for="ord-filter-period">Период</label>
                    <DatePicker v-model="period" input-id="ord-filter-period" selection-mode="range" date-format="dd.mm.yy" :manual-input="false" show-icon icon-display="input" fluid />
                </div>
                <div class="lp-field">
                    <label for="ord-filter-customer">Клиент</label>
                    <Select v-model="filters.customer_id" :options="customers" option-label="name" option-value="id" input-id="ord-filter-customer" placeholder="Все клиенты" show-clear filter fluid />
                </div>
            </template>
            <template #end>
                <div class="lp-field">
                    <label for="ord-filter-payment">Статус оплаты</label>
                    <Select v-model="filters.payment_status" :options="PAYMENT_STATUS_OPTIONS" option-label="name" option-value="id" input-id="ord-filter-payment" placeholder="Все" show-clear fluid />
                </div>
                <div class="lp-field">
                    <label for="ord-filter-cashbox">Касса</label>
                    <Select v-model="filters.cashbox_id" :options="cashboxes" option-label="name" option-value="id" input-id="ord-filter-cashbox" placeholder="Все кассы" show-clear filter fluid />
                </div>
            </template>
        </FilterCard>

        <div v-if="loadError" role="alert" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-200">
            {{ loadError }}
            <button type="button" class="font-semibold underline" @click="loadRows">Повторить</button>
        </div>

        <section class="lp-card lp-table-card" aria-label="Список продаж">
            <div v-if="selection.length" class="lp-bulk">
                <span class="font-semibold">Выбрано: {{ selection.length }}</span>
                <Button label="Экспорт" icon="pi pi-file-excel" size="small" severity="secondary" :loading="exporting" @click="exportRows(selectedIds)" />
                <Button v-if="can.delete_any" label="Удалить" icon="pi pi-trash" size="small" severity="danger" outlined @click="mountPageAction(wire, 'deleteSelected', {ids: selectedIds})" />
                <Button label="Снять выбор" size="small" text @click="selection = []" />
            </div>
            <DataTable v-model:selection="selection" :value="pagedRows" data-key="key" :loading="loading" size="small" class="lp-table" :table-style="{minWidth: '1180px'}">
                <Column selection-mode="multiple" style="width: 2.75rem" />
                <Column header="№ заказа" style="width: 7.5rem">
                    <template #body="{data}">
                        <a v-if="data.view_url" :href="data.view_url" class="lp-link whitespace-nowrap">{{ data.number }}</a>
                        <span v-else class="whitespace-nowrap font-semibold">{{ data.number }}</span>
                    </template>
                </Column>
                <Column style="width: 9rem">
                    <template #header>
                        <button type="button" class="lp-sort-button" :aria-label="dateOrder < 0 ? 'Сначала старые' : 'Сначала новые'" @click="dateOrder = -dateOrder">
                            Дата <i :class="['pi', dateOrder < 0 ? 'pi-sort-amount-down' : 'pi-sort-amount-up-alt', 'text-xs']" aria-hidden="true" />
                        </button>
                    </template>
                    <template #body="{data}"><span class="whitespace-nowrap">{{ formatDate(data.date) }} {{ data.time }}</span></template>
                </Column>
                <Column header="Клиент" style="min-width: 10rem">
                    <template #body="{data}">
                        <span class="inline-flex items-center gap-2">
                            <i class="pi pi-user text-blue-600 dark:text-blue-300" aria-hidden="true" />
                            <a v-if="data.customer_url" :href="data.customer_url" class="font-medium hover:text-blue-600">{{ data.customer_name }}</a>
                            <span v-else class="font-medium">{{ data.customer_name ?? '—' }}</span>
                        </span>
                    </template>
                </Column>
                <Column header="Сумма" header-class="lp-num" body-class="lp-num">
                    <template #body="{data}"><b>{{ formatNumber(data.total) }} {{ data.currency }}</b></template>
                </Column>
                <Column header="Оплачено" header-class="lp-num" body-class="lp-num">
                    <template #body="{data}">{{ formatNumber(data.paid) }}</template>
                </Column>
                <Column header="Долг" header-class="lp-center" body-class="lp-center">
                    <template #body="{data}">
                        <span class="lp-badge" :class="data.debt > 0 ? 'lp-badge-danger' : 'lp-badge-success'">{{ formatNumber(Math.max(data.debt, 0)) }}</span>
                    </template>
                </Column>
                <Column header="Товары" header-class="lp-center" body-class="lp-center">
                    <template #body="{data}">
                        <button type="button" class="inline-flex items-center gap-1.5 font-medium hover:text-blue-600" :aria-label="`Товары ${data.number}`" :disabled="!data.positions" @click="showProducts($event, data)">
                            <i class="pi pi-box text-slate-500" aria-hidden="true" />{{ data.positions }}
                        </button>
                    </template>
                </Column>
                <Column header="Количество" header-class="lp-center" body-class="lp-center">
                    <template #body="{data}">{{ formatNumber(data.quantity) }} шт</template>
                </Column>
                <Column header="Статус" header-class="lp-center" body-class="lp-center">
                    <template #body="{data}">
                        <span class="lp-badge" :class="STATUS_CARDS[data.status]?.badge">
                            <i :class="['pi', STATUS_CARDS[data.status]?.icon, 'text-xs']" aria-hidden="true" />{{ data.status_label }}
                        </span>
                    </template>
                </Column>
                <Column header="Действия" header-class="lp-actions" style="width: 10rem">
                    <template #body="{data}">
                        <div class="flex items-center justify-end gap-0.5">
                            <a v-if="data.view_url" :href="data.view_url" class="lp-icon-button" :aria-label="`Просмотр ${data.number}`" v-tooltip.top="'Просмотр'"><i class="pi pi-eye" aria-hidden="true" /></a>
                            <a v-if="data.edit_url" :href="data.edit_url" class="lp-icon-button" :aria-label="`Изменить ${data.number}`" v-tooltip.top="'Изменить'"><i class="pi pi-pencil" aria-hidden="true" /></a>
                            <a v-if="data.copy_url" :href="data.copy_url" class="lp-icon-button" :aria-label="`Копировать ${data.number}`" v-tooltip.top="'Копировать'"><i class="pi pi-copy" aria-hidden="true" /></a>
                            <button type="button" class="lp-icon-button" :aria-label="`Печать ${data.number}`" v-tooltip.top="'Квитанция'" aria-haspopup="true" @click="showPrintMenu($event, data)"><i class="pi pi-print" aria-hidden="true" /></button>
                            <button v-if="data.can_delete" type="button" class="lp-icon-button lp-icon-button-danger" :aria-label="`Удалить ${data.number}`" v-tooltip.top="'Удалить'" @click="mountPageAction(wire, 'delete', {record: data.id})"><i class="pi pi-trash" aria-hidden="true" /></button>
                        </div>
                    </template>
                </Column>
                <template #empty>
                    <div class="flex flex-col items-center gap-2 py-14 text-slate-500">
                        <i class="pi pi-inbox text-3xl text-slate-300" aria-hidden="true" />
                        <p class="font-medium">{{ loading ? 'Загрузка…' : 'Продажи не найдены' }}</p>
                        <Button v-if="canReset && !loading" label="Сбросить фильтры" text @click="resetFilters" />
                    </div>
                </template>
            </DataTable>
            <TableFooter v-model:first="first" v-model:rows="pageSize" :total="filteredRows.length" noun="заказов">
                <template #totals>
                    <span class="text-sm text-slate-600 dark:text-slate-300">Итого на странице:</span>
                    <span class="lp-chip font-semibold">{{ pageTotal }}</span>
                </template>
            </TableFooter>
        </section>

        <section v-if="soldProducts.items.length" class="lp-card lp-table-card" aria-labelledby="ord-products-title">
            <header class="ord-products-header">
                <span class="ord-products-icon"><i class="pi pi-box" aria-hidden="true" /></span>
                <div class="min-w-0">
                    <h2 id="ord-products-title" class="text-base font-bold text-slate-900 dark:text-white">Продано по товарам</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">По всем продажам с выбранными фильтрами</p>
                </div>
                <span class="lp-chip ml-auto">{{ formatNumber(soldProducts.items.length) }} {{ plural(soldProducts.items.length, 'товар', 'товара', 'товаров') }}</span>
            </header>
            <div class="overflow-x-auto">
                <table class="ord-products-table">
                    <thead>
                        <tr>
                            <th class="w-12">№</th>
                            <th>Товар</th>
                            <th class="text-right">Продаж</th>
                            <th class="text-right">Количество</th>
                            <th class="w-[34%]">Доля</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(product, index) in soldProducts.items" :key="product.id">
                            <td class="text-slate-500">{{ index + 1 }}</td>
                            <td class="font-semibold">{{ product.name }}</td>
                            <td class="text-right">{{ formatNumber(product.orders) }}</td>
                            <td class="text-right"><b>{{ formatNumber(product.amount) }}</b> шт</td>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="ord-share" role="presentation"><span :style="{width: `${product.share}%`}" /></div>
                                    <span class="w-14 text-right text-xs font-semibold text-slate-600 dark:text-slate-300">{{ formatNumber(product.share) }}%</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td />
                            <td>Всего</td>
                            <td />
                            <td class="text-right">{{ formatNumber(soldProducts.total) }} шт</td>
                            <td />
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <Popover ref="productsPopover">
            <div v-if="productsRow" class="flex min-w-64 flex-col gap-2 text-sm">
                <p class="font-semibold">{{ productsRow.number }}</p>
                <ul class="flex flex-col divide-y divide-slate-100 dark:divide-slate-700">
                    <li v-for="product in productsRow.products" :key="product.name" class="flex justify-between gap-6 py-1.5">
                        <span>{{ product.name }}</span><b class="whitespace-nowrap">{{ formatNumber(product.amount) }} шт</b>
                    </li>
                </ul>
                <p v-if="productsRow.warehouses.length" class="text-xs text-slate-500">Склад: {{ productsRow.warehouses.join(', ') }}</p>
            </div>
        </Popover>
        <Menu ref="printMenu" :model="printItems" popup />
    </div>
</template>

<style scoped>
.ord-status {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: .85rem 1.1rem;
    border: 1px solid var(--lp-edge);
    border-radius: .75rem;
    background: var(--lp-tint);
    color: var(--lp-accent);
    font-weight: 700;
    cursor: pointer;
    transition: box-shadow .15s, border-color .15s;
}

.ord-status:hover { border-color: var(--lp-accent); }
.ord-status:focus-visible { outline: 2px solid var(--lp-accent); outline-offset: 2px; }
.ord-status[aria-pressed="true"] { border: 2px solid var(--lp-accent); box-shadow: 0 2px 8px rgb(15 23 42 / 8%); }
.ord-status[aria-pressed="false"] { opacity: .85; }

.ord-status-count {
    min-width: 2.25rem;
    padding: .1rem .55rem;
    border-radius: 999px;
    background: var(--lp-accent);
    color: #fff;
    font-size: .8rem;
    text-align: center;
}

.dark .ord-status { background: color-mix(in srgb, var(--lp-accent) 12%, #172033); border-color: color-mix(in srgb, var(--lp-accent) 30%, #334155); }
.dark .ord-status-count { color: #0f172a; }

.ord-products-header {
    display: flex;
    align-items: center;
    gap: .75rem;
    padding: .9rem 1.1rem;
    border-bottom: 1px solid var(--lp-border);
}
.ord-products-icon {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 2.5rem;
    height: 2.5rem;
    border-radius: .65rem;
    background: #f1ebff;
    color: #7c3aed;
    font-size: 1.15rem;
}
.dark .ord-products-icon { background: rgb(139 92 246 / 18%); color: #c4b5fd; }

.ord-products-table { width: 100%; min-width: 640px; border-collapse: collapse; font-size: .8rem; font-variant-numeric: tabular-nums; }
.ord-products-table th {
    padding: .65rem 1.1rem;
    border-bottom: 1px solid var(--lp-border);
    background: var(--lp-heading);
    color: #475569;
    font-size: .75rem;
    font-weight: 650;
    text-align: left;
    white-space: nowrap;
}
.ord-products-table th.text-right { text-align: right; }
.dark .ord-products-table th { color: #cbd5e1; }
.ord-products-table td { padding: .6rem 1.1rem; border-bottom: 1px solid var(--lp-border); white-space: nowrap; }
.ord-products-table tbody tr:hover { background: var(--lp-hover); }
.ord-products-table tfoot td { border-bottom: 0; background: var(--lp-group); color: var(--lp-group-text); font-weight: 750; }

.ord-share { flex: 1; height: .5rem; overflow: hidden; border-radius: 999px; background: var(--lp-heading); }
.ord-share > span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, #8b5cf6, #6366f1); }

@media (min-width: 1280px) {
    .ord-filters { grid-template-columns: minmax(0, 1.2fr) repeat(5, minmax(0, 1fr)) auto; }
}
</style>
