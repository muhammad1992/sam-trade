<script setup>
import {computed, onMounted, ref, watch} from 'vue'
import Button from 'primevue/button'
import DatePicker from 'primevue/datepicker'
import Dialog from 'primevue/dialog'
import Toast from 'primevue/toast'
import {useToast} from 'primevue/usetoast'
import FilterCard from '../shared/FilterCard.vue'
import InventoryHeader from '../shared/InventoryHeader.vue'
import MovementTable from '../shared/MovementTable.vue'
import StatCard from '../shared/StatCard.vue'
import TableFooter from '../shared/TableFooter.vue'
import {mountPageAction, onRecordsChanged, printPage, useProductFilters, usePagination} from '../shared/composables.js'
import {addDays, formatDate, formatMoneyTotals, formatNumber, monthRange, plural, sumBy, toDateKey, totalsByCurrency} from '../shared/format.js'

const props = defineProps({wire: Object, mingleData: {type: Object, default: () => ({})}})
const toast = useToast()
const {
    categories = [], warehouses = [], goods = [], currencies = [], base_currency_id: baseCurrencyId = 1,
    initial_filters: initialFilters = {}, urls = {}, can = {},
} = props.mingleData
const today = props.mingleData.today ?? toDateKey(new Date())

const rows = ref([])
const loading = ref(false)
const loadError = ref('')
const period = ref(monthRange(today))
const tab = ref('all')
const dateOrder = ref(-1)
const selection = ref([])
const exporting = ref(false)
const viewed = ref(null)
const devices = ref([])
const devicesLoading = ref(false)
const {filters, itemOptions, matches, hasFilters, reset: resetProductFilters} = useProductFilters(goods, initialFilters)

const tabRanges = {
    today: [today, today],
    week: [addDays(today, -6), today],
    month: [addDays(today, -29), today],
}
const inTab = (row, name) => name === 'all' || (row.date >= tabRanges[name][0] && row.date <= tabRanges[name][1])
const baseRows = computed(() => rows.value.filter(matches))
const tabs = computed(() => [
    {value: 'all', label: 'Все приходы'},
    {value: 'today', label: 'Сегодня'},
    {value: 'week', label: 'За неделю'},
    {value: 'month', label: 'За месяц'},
].map(item => ({...item, count: baseRows.value.filter(row => inTab(row, item.value)).length})))
const filteredRows = computed(() => {
    const result = baseRows.value.filter(row => inTab(row, tab.value))
    return dateOrder.value < 0 ? result : [...result].sort((a, b) => a.date.localeCompare(b.date) || a.id - b.id)
})
const {first, pageSize, pagedRows} = usePagination(filteredRows)

const totals = computed(() => ({
    count: filteredRows.value.length,
    amount: sumBy(filteredRows.value, 'amount'),
    boxes: sumBy(filteredRows.value, 'boxes'),
    money: formatMoneyTotals(totalsByCurrency(filteredRows.value), currencies, baseCurrencyId),
}))
const cards = computed(() => [
    {label: 'Всего приходов', value: formatNumber(totals.value.count), icon: 'pi-box', tone: 'blue'},
    {label: 'Всего товаров', value: formatNumber(totals.value.amount), unit: 'шт', icon: 'pi-objects-column', tone: 'green'},
    {label: 'В коробках', value: formatNumber(totals.value.boxes), unit: plural(totals.value.boxes, 'коробка', 'коробки', 'коробок'), icon: 'pi-th-large', tone: 'purple'},
    {label: 'На сумму', value: totals.value.money, icon: 'pi-wallet', tone: 'amber'},
])
const defaultPeriod = monthRange(today).map(toDateKey).join()
const canReset = computed(() => hasFilters.value || tab.value !== 'all' || (period.value ?? []).map(toDateKey).join() !== defaultPeriod)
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
            rows.value = result ?? []
            selection.value = []
        }
    } catch (error) {
        console.error('Unable to load receipts:', error)
        if (version === loadVersion) {
            loadError.value = 'Не удалось загрузить приходы. Попробуйте ещё раз.'
        }
    } finally {
        if (version === loadVersion) {
            loading.value = false
        }
    }
}

function resetFilters() {
    resetProductFilters()
    tab.value = 'all'
    period.value = monthRange(today)
}

async function exportRows(ids) {
    exporting.value = true
    try {
        await props.wire.exportReceipts(ids)
    } catch (error) {
        console.error('Unable to export receipts:', error)
        toast.add({severity: 'error', summary: 'Не удалось выгрузить Excel', detail: 'Попробуйте ещё раз.', life: 5000})
    } finally {
        exporting.value = false
    }
}

async function openView(row) {
    viewed.value = row
    devices.value = []
    devicesLoading.value = true
    try {
        const result = await props.wire.receiptDevices(row.id)
        if (viewed.value?.id === row.id) {
            devices.value = result ?? []
        }
    } catch (error) {
        console.error('Unable to load receipt devices:', error)
        toast.add({severity: 'error', summary: 'Не удалось загрузить заводские номера', life: 5000})
    } finally {
        devicesLoading.value = false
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
        <InventoryHeader title="Приход" subtitle="Поступление товаров на склады" icon="pi-inbox">
            <template #actions>
                <Button label="Экспорт" icon="pi pi-file-excel" severity="secondary" :loading="exporting" :disabled="!filteredRows.length" @click="exportRows(filteredRows.map(row => row.id))" />
                <Button label="Печать" icon="pi pi-print" severity="secondary" @click="printPage" />
                <Button v-if="urls.batch" as="a" :href="urls.batch" label="Партийный приход" icon="pi pi-qrcode" severity="secondary" />
                <Button v-if="can.create" label="Создать приход" icon="pi pi-plus" @click="mountPageAction(wire, 'create')" />
            </template>
        </InventoryHeader>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Сводка приходов">
            <StatCard v-for="card in cards" :key="card.label" v-bind="card" />
        </section>

        <FilterCard :filters="filters" :categories="categories" :items="itemOptions" :warehouses="warehouses" :fields="['warehouse', 'category', 'item']" :can-reset="canReset" @reset="resetFilters">
            <template #start>
                <div class="inv-field">
                    <label for="inv-filter-period">Период</label>
                    <DatePicker v-model="period" input-id="inv-filter-period" selection-mode="range" date-format="dd.mm.yy" :manual-input="false" show-icon icon-display="input" fluid />
                </div>
            </template>
        </FilterCard>

        <div v-if="loadError" role="alert" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-200">
            {{ loadError }}
            <button type="button" class="font-semibold underline" @click="loadRows">Повторить</button>
        </div>

        <nav class="inv-tabs inv-no-print" aria-label="Быстрый период">
            <button v-for="item in tabs" :key="item.value" type="button" class="inv-tab" :aria-pressed="tab === item.value" @click="tab = item.value">
                {{ item.label }} ({{ formatNumber(item.count) }})
            </button>
        </nav>

        <section class="inv-card inv-table-card" aria-label="Список приходов">
            <div v-if="selection.length" class="inv-bulk inv-no-print">
                <span class="font-semibold">Выбрано: {{ selection.length }}</span>
                <Button label="Экспорт" icon="pi pi-file-excel" size="small" severity="secondary" :loading="exporting" @click="exportRows(selectedIds)" />
                <Button v-if="can.merge && selection.length > 1" label="Объединить" icon="pi pi-clone" size="small" severity="warn" @click="mountPageAction(wire, 'merge', {ids: selectedIds})" />
                <Button v-if="can.delete_any" label="Удалить" icon="pi pi-trash" size="small" severity="danger" outlined @click="mountPageAction(wire, 'deleteSelected', {ids: selectedIds})" />
                <Button label="Снять выбор" size="small" text @click="selection = []" />
            </div>
            <MovementTable
                v-model:selection="selection"
                v-model:date-order="dateOrder"
                :rows="pagedRows"
                :group-source="filteredRows"
                :currencies="currencies"
                :base-currency-id="baseCurrencyId"
                :loading="loading"
                show-boxes
                empty-message="Приходы не найдены"
                @view="openView"
            >
                <template #actions="{row}">
                    <button type="button" class="inv-icon-button" :aria-label="`Просмотр ${row.number}`" v-tooltip.top="'Просмотр'" @click="openView(row)"><i class="pi pi-eye" aria-hidden="true" /></button>
                    <a v-if="row.edit_url" :href="row.edit_url" class="inv-icon-button" :aria-label="`Изменить ${row.number}`" v-tooltip.top="'Изменить'"><i class="pi pi-pencil" aria-hidden="true" /></a>
                    <button v-if="row.can_delete" type="button" class="inv-icon-button inv-icon-button-danger" :aria-label="`Удалить ${row.number}`" v-tooltip.top="'Удалить'" @click="mountPageAction(wire, 'delete', {record: row.id})"><i class="pi pi-trash" aria-hidden="true" /></button>
                </template>
                <template #empty-hint>
                    <Button v-if="canReset" label="Сбросить фильтры" text @click="resetFilters" />
                </template>
            </MovementTable>
            <TableFooter v-model:first="first" v-model:rows="pageSize" :total="filteredRows.length">
                <template #totals>
                    <span class="inv-chip"><i class="pi pi-box" aria-hidden="true" />Всего: {{ formatNumber(totals.amount) }} шт</span>
                    <span class="inv-chip"><i class="pi pi-th-large" aria-hidden="true" />{{ formatNumber(totals.boxes) }} {{ plural(totals.boxes, 'коробка', 'коробки', 'коробок') }}</span>
                    <span class="inv-chip"><i class="pi pi-wallet" aria-hidden="true" />{{ totals.money }}</span>
                </template>
            </TableFooter>
        </section>

        <Dialog :visible="!!viewed" modal :header="viewed ? `Приход ${viewed.number}` : ''" class="w-[95vw] max-w-xl" @update:visible="value => { if (!value) viewed = null }">
            <dl v-if="viewed" class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                <dt class="text-slate-500">Дата</dt><dd>{{ formatDate(viewed.date) }}</dd>
                <dt class="text-slate-500">Склад</dt><dd>{{ viewed.warehouse_name }}</dd>
                <dt class="text-slate-500">Категория</dt><dd>{{ viewed.category_name ?? '—' }}</dd>
                <dt class="text-slate-500">Товар</dt><dd class="font-medium">{{ viewed.item_name }}</dd>
                <dt class="text-slate-500">Количество</dt><dd>{{ formatNumber(viewed.amount) }} шт<span v-if="viewed.package_breakdown" class="text-slate-500"> ({{ viewed.package_breakdown }})</span></dd>
                <dt class="text-slate-500">Цена</dt><dd>{{ viewed.price == null ? '—' : `${formatNumber(viewed.price)} ${viewed.currency ?? ''}` }}</dd>
                <dt class="text-slate-500">Сумма</dt><dd class="font-semibold">{{ viewed.total == null ? '—' : `${formatNumber(viewed.total)} ${viewed.currency ?? ''}` }}</dd>
                <dt class="text-slate-500">Примечание</dt><dd class="whitespace-pre-line">{{ viewed.note || '—' }}</dd>
            </dl>
            <div class="mt-5 flex flex-col gap-2">
                <h3 class="text-sm font-semibold">Заводские номера <span v-if="devices.length" class="text-slate-500">({{ devices.length }})</span></h3>
                <p v-if="devicesLoading" class="text-sm text-slate-500">Загрузка…</p>
                <p v-else-if="!devices.length" class="text-sm text-slate-500">Заводские номера не привязаны.</p>
                <ul v-else class="max-h-64 overflow-y-auto rounded-lg border border-slate-200 text-sm dark:border-slate-700">
                    <li v-for="device in devices" :key="device.id" class="flex items-center justify-between gap-3 border-b border-slate-100 px-3 py-1.5 last:border-0 dark:border-slate-800">
                        <span class="font-mono">{{ device.factory_number || device.barcode }}</span>
                        <span class="text-xs text-slate-500">{{ device.status }}</span>
                    </li>
                </ul>
            </div>
            <template #footer>
                <Button v-if="viewed?.edit_url" as="a" :href="viewed.edit_url" label="Изменить" icon="pi pi-pencil" severity="secondary" />
                <Button label="Закрыть" @click="viewed = null" />
            </template>
        </Dialog>
    </div>
</template>
