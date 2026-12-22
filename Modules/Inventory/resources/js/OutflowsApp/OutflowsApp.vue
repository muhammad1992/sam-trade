<script setup>
import {computed, onMounted, ref, watch} from 'vue'
import Button from 'primevue/button'
import DatePicker from 'primevue/datepicker'
import Dialog from 'primevue/dialog'
import Toast from 'primevue/toast'
import {useToast} from 'primevue/usetoast'
import WriteoffDialog from './WriteoffDialog.vue'
import FilterCard from '../shared/FilterCard.vue'
import PageHeader from '@/js/shared/listPage/PageHeader.vue'
import MovementTable from '../shared/MovementTable.vue'
import StatCard from '@/js/shared/listPage/StatCard.vue'
import TableFooter from '@/js/shared/listPage/TableFooter.vue'
import {mountPageAction, onRecordsChanged, usePagination} from '@/js/shared/listPage/composables.js'
import {useProductFilters} from '../shared/useProductFilters.js'
import {formatDate, formatMoneyTotals, formatNumber, monthRange, percentChange, sumBy, toDateKey, totalsByCurrency} from '@/js/shared/listPage/format.js'

const props = defineProps({wire: Object, mingleData: {type: Object, default: () => ({})}})
const toast = useToast()
const {
    categories = [], warehouses = [], goods = [], currencies = [], base_currency_id: baseCurrencyId = 1,
    initial_filters: initialFilters = {}, can = {},
} = props.mingleData
const today = props.mingleData.today ?? toDateKey(new Date())

const rows = ref([])
const previousRows = ref([])
const loading = ref(false)
const loadError = ref('')
const period = ref(monthRange(today))
const tab = ref('all')
const dateOrder = ref(-1)
const selection = ref([])
const exporting = ref(false)
const viewed = ref(null)
const viewedDevices = ref([])
const viewedDevicesError = ref(false)
const writeoffVisible = ref(false)
const editedWriteoff = ref(null)
const {filters, itemOptions, matches, hasFilters, reset: resetProductFilters} = useProductFilters(goods, initialFilters)

const typeLabels = {sale: 'Продажа', writeoff: 'Списание'}
const inTab = (row, name) => name === 'all' || row.type === name
const baseRows = computed(() => rows.value.filter(matches))
const tabs = computed(() => [
    {value: 'all', label: 'Все расходы'},
    {value: 'sale', label: 'Продажи'},
    {value: 'writeoff', label: 'Списания'},
].map(item => ({...item, count: baseRows.value.filter(row => inTab(row, item.value)).length})))
const filteredRows = computed(() => {
    const result = baseRows.value.filter(row => inTab(row, tab.value))
    return dateOrder.value < 0 ? result : [...result].sort((a, b) => a.date.localeCompare(b.date) || a.key.localeCompare(b.key))
})
const previousFiltered = computed(() => previousRows.value.filter(row => matches(row) && inTab(row, tab.value)))
const {first, pageSize, pagedRows} = usePagination(filteredRows)

const totals = computed(() => ({
    count: filteredRows.value.length,
    amount: sumBy(filteredRows.value, 'amount'),
    money: formatMoneyTotals(totalsByCurrency(filteredRows.value), currencies, baseCurrencyId),
}))
const cards = computed(() => [
    {label: 'Всего расходов', value: formatNumber(totals.value.count), icon: 'pi-download', tone: 'blue', trend: percentChange(totals.value.count, previousFiltered.value.length)},
    {label: 'Всего товаров', value: formatNumber(totals.value.amount), unit: 'шт', icon: 'pi-box', tone: 'green', trend: percentChange(totals.value.amount, sumBy(previousFiltered.value, 'amount'))},
    {label: 'На сумму', value: totals.value.money, icon: 'pi-database', tone: 'amber'},
    {label: 'Средняя позиция', value: formatNumber(totals.value.count ? Math.round(totals.value.amount / totals.value.count) : 0), unit: 'шт', icon: 'pi-shopping-cart', tone: 'purple'},
])
const defaultPeriod = monthRange(today).map(toDateKey).join()
const canReset = computed(() => hasFilters.value || tab.value !== 'all' || (period.value ?? []).map(toDateKey).join() !== defaultPeriod)
const selectedWriteoffIds = computed(() => selection.value.filter(row => row.type === 'writeoff' && row.can_delete).map(row => row.id))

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
            previousRows.value = result?.previous ?? []
            selection.value = []
        }
    } catch (error) {
        console.error('Unable to load outflows:', error)
        if (version === loadVersion) {
            loadError.value = 'Не удалось загрузить расходы. Попробуйте ещё раз.'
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

async function exportRows(keys) {
    exporting.value = true
    try {
        await props.wire.exportOutflows(keys)
    } catch (error) {
        console.error('Unable to export outflows:', error)
        toast.add({severity: 'error', summary: 'Не удалось выгрузить Excel', detail: 'Попробуйте ещё раз.', life: 5000})
    } finally {
        exporting.value = false
    }
}

function openView(row) {
    if (row.type === 'sale' && row.view_url) {
        window.location.href = row.view_url
        return
    }
    viewed.value = row
    loadViewedDevices(row)
}

async function loadViewedDevices(row) {
    viewedDevices.value = []
    viewedDevicesError.value = false
    if (!row.devices_count) {
        return
    }
    try {
        const devices = await props.wire.writeoffDevices(row.id)
        if (viewed.value?.key === row.key) {
            viewedDevices.value = devices
        }
    } catch (error) {
        console.error('Unable to load write-off devices:', error)
        if (viewed.value?.key === row.key) {
            viewedDevicesError.value = true
        }
    }
}

function openWriteoff(row = null) {
    editedWriteoff.value = row
    viewed.value = null
    writeoffVisible.value = true
}

watch(period, loadRows)
watch([() => ({...filters}), tab], () => {
    selection.value = []
}, {deep: true})
onMounted(loadRows)
onRecordsChanged(loadRows)
</script>

<template>
    <div class="lp-page flex min-w-0 flex-col gap-4" :aria-busy="loading">
        <Toast />
        <PageHeader title="Расход" subtitle="Выдача товаров со склада (продажа, списание)" icon="pi-shopping-bag">
            <template #actions>
                <Button label="Экспорт" icon="pi pi-file-excel" severity="secondary" :loading="exporting" :disabled="!filteredRows.length" @click="exportRows(filteredRows.map(row => row.key))" />
                <Button v-if="can.create" label="Создать расход" icon="pi pi-plus" @click="openWriteoff()" />
            </template>
        </PageHeader>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Сводка расходов">
            <StatCard v-for="card in cards" :key="card.label" v-bind="card" />
        </section>

        <FilterCard :filters="filters" :categories="categories" :items="itemOptions" :warehouses="warehouses" :fields="['warehouse', 'category', 'item']" :can-reset="canReset" @reset="resetFilters">
            <template #start>
                <div class="lp-field">
                    <label for="lp-filter-period">Период</label>
                    <DatePicker v-model="period" input-id="lp-filter-period" selection-mode="range" date-format="dd.mm.yy" :manual-input="false" show-icon icon-display="input" fluid />
                </div>
            </template>
        </FilterCard>

        <div v-if="loadError" role="alert" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-200">
            {{ loadError }}
            <button type="button" class="font-semibold underline" @click="loadRows">Повторить</button>
        </div>

        <nav class="lp-tabs" aria-label="Тип расхода">
            <button v-for="item in tabs" :key="item.value" type="button" class="lp-tab" :aria-pressed="tab === item.value" @click="tab = item.value">
                {{ item.label }} ({{ formatNumber(item.count) }})
            </button>
        </nav>

        <section class="lp-card lp-table-card" aria-label="Список расходов">
            <div v-if="selection.length" class="lp-bulk">
                <span class="font-semibold">Выбрано: {{ selection.length }}</span>
                <Button label="Экспорт" icon="pi pi-file-excel" size="small" severity="secondary" :loading="exporting" @click="exportRows(selection.map(row => row.key))" />
                <Button v-if="can.delete_any && selectedWriteoffIds.length" :label="`Удалить списания (${selectedWriteoffIds.length})`" icon="pi pi-trash" size="small" severity="danger" outlined @click="mountPageAction(wire, 'deleteSelected', {ids: selectedWriteoffIds})" />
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
                show-type
                empty-message="Расходы не найдены"
                @view="openView"
            >
                <template #actions="{row}">
                    <a v-if="row.type === 'sale' && row.view_url" :href="row.view_url" class="lp-icon-button" :aria-label="`Открыть заказ ${row.number}`" v-tooltip.top="'Открыть заказ'"><i class="pi pi-eye" aria-hidden="true" /></a>
                    <button v-else type="button" class="lp-icon-button" :aria-label="`Просмотр ${row.number}`" v-tooltip.top="'Просмотр'" @click="openView(row)"><i class="pi pi-eye" aria-hidden="true" /></button>
                    <button v-if="row.can_update" type="button" class="lp-icon-button" :aria-label="`Изменить ${row.number}`" v-tooltip.top="'Изменить'" @click="openWriteoff(row)"><i class="pi pi-pencil" aria-hidden="true" /></button>
                    <button v-if="row.can_delete" type="button" class="lp-icon-button lp-icon-button-danger" :aria-label="`Удалить ${row.number}`" v-tooltip.top="'Удалить'" @click="mountPageAction(wire, 'delete', {record: row.id})"><i class="pi pi-trash" aria-hidden="true" /></button>
                </template>
                <template #empty-hint>
                    <Button v-if="canReset" label="Сбросить фильтры" text @click="resetFilters" />
                </template>
            </MovementTable>
            <TableFooter v-model:first="first" v-model:rows="pageSize" :total="filteredRows.length">
                <template #totals>
                    <span class="lp-chip"><i class="pi pi-box" aria-hidden="true" />Всего: {{ formatNumber(totals.amount) }} шт</span>
                    <span class="lp-chip"><i class="pi pi-wallet" aria-hidden="true" />{{ totals.money }}</span>
                </template>
            </TableFooter>
        </section>

        <Dialog :visible="!!viewed" modal :header="viewed ? `${typeLabels[viewed.type]} ${viewed.number}` : ''" class="w-[95vw] max-w-xl" @update:visible="value => { if (!value) viewed = null }">
            <dl v-if="viewed" class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                <dt class="text-slate-500">Дата</dt><dd>{{ formatDate(viewed.date) }}</dd>
                <dt class="text-slate-500">Склад</dt><dd>{{ viewed.warehouse_name }}</dd>
                <dt class="text-slate-500">Категория</dt><dd>{{ viewed.category_name ?? '—' }}</dd>
                <dt class="text-slate-500">Товар</dt><dd class="font-medium">{{ viewed.item_name }}</dd>
                <dt class="text-slate-500">Количество</dt><dd>{{ formatNumber(viewed.amount) }} шт</dd>
                <dt class="text-slate-500">{{ viewed.type === 'sale' ? 'Цена' : 'Себестоимость' }}</dt><dd>{{ viewed.price == null ? '—' : `${formatNumber(viewed.price)} ${viewed.currency ?? ''}` }}</dd>
                <dt class="text-slate-500">Сумма</dt><dd class="font-semibold">{{ viewed.total == null ? '—' : `${formatNumber(viewed.total)} ${viewed.currency ?? ''}` }}</dd>
                <template v-if="viewed.devices_count">
                    <dt class="text-slate-500">Заводские номера</dt>
                    <dd>
                        <button v-if="viewedDevicesError" type="button" class="text-red-600 underline" @click="loadViewedDevices(viewed)">Не удалось загрузить. Повторить</button>
                        <ul v-else class="max-h-48 overflow-y-auto tabular-nums">
                            <li v-for="device in viewedDevices" :key="device.id">
                                {{ device.barcode }}<span v-if="!device.affects_stock" class="text-amber-700 dark:text-amber-300"> — брак из возврата, остаток не изменён</span>
                            </li>
                        </ul>
                    </dd>
                </template>
                <dt class="text-slate-500">Примечание</dt><dd class="whitespace-pre-line">{{ viewed.note || '—' }}</dd>
            </dl>
            <template #footer>
                <Button v-if="viewed?.can_update" label="Изменить" icon="pi pi-pencil" severity="secondary" @click="openWriteoff(viewed)" />
                <Button label="Закрыть" @click="viewed = null" />
            </template>
        </Dialog>

        <WriteoffDialog v-model:visible="writeoffVisible" :wire="wire" :row="editedWriteoff" :categories="categories" :goods="goods" :warehouses="warehouses" :today="today" @saved="loadRows" />
    </div>
</template>
