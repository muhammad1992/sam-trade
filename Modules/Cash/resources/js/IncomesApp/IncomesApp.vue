<script setup>
import {computed, onMounted, reactive, ref, watch} from 'vue'
import Button from 'primevue/button'
import DatePicker from 'primevue/datepicker'
import Dialog from 'primevue/dialog'
import Select from 'primevue/select'
import Toast from 'primevue/toast'
import {useToast} from 'primevue/usetoast'
import PageHeader from '@/js/shared/listPage/PageHeader.vue'
import StatCard from '@/js/shared/listPage/StatCard.vue'
import TableFooter from '@/js/shared/listPage/TableFooter.vue'
import {mountPageAction, onRecordsChanged, usePagination} from '@/js/shared/listPage/composables.js'
import {formatDate, formatMoneyTotals, formatNumber, monthRange, percentChange, toDateKey, totalsByCurrency} from '@/js/shared/listPage/format.js'
import {cashboxesForCategory, categoryForCashbox, selectCashboxCategory} from '@/js/shared/cashboxCategories.js'
import CashMovementTable from '../shared/CashMovementTable.vue'

const TYPES = {
    sale: {label: 'Продажи', icon: 'pi-shopping-cart', tone: 'lp-badge-success'},
    client_payment: {label: 'Оплата от клиентов', icon: 'pi-users', tone: 'lp-badge-purple'},
    repair: {label: 'Ремонт', icon: 'pi-wrench', tone: 'lp-badge-info'},
    transfer: {label: 'Переводы между кассами', icon: 'pi-arrow-right-arrow-left', tone: 'lp-badge-neutral'},
    exchange: {label: 'Обмен валют', icon: 'pi-sync', tone: 'lp-badge-info'},
    other: {label: 'Прочие', icon: 'pi-wallet', tone: 'lp-badge-warn'},
}

const props = defineProps({wire: Object, mingleData: {type: Object, default: () => ({})}})
const toast = useToast()
const {
    cashboxes = [], cashbox_categories: cashboxCategories = [], currencies = [], base_currency_id: baseCurrencyId = 1, usd_currency_id: usdCurrencyId = 2, can = {},
} = props.mingleData
const today = props.mingleData.today ?? toDateKey(new Date())
const currencyName = id => currencies.find(currency => currency.id === id)?.name ?? ''

const rows = ref([])
const previousRows = ref([])
const loading = ref(false)
const loadError = ref('')
const period = ref(monthRange(today))
const trashed = ref(false)
const tab = ref('all')
const dateOrder = ref(-1)
const selection = ref([])
const exporting = ref(false)
const viewed = ref(null)
const filters = reactive({cashbox_category_id: null, cashbox_id: null, currency_id: null})

const cashboxOptions = computed(() => cashboxesForCategory(cashboxes, filters.cashbox_category_id))
const matches = row => (filters.cashbox_category_id == null || categoryForCashbox(cashboxes, row.cashbox_id) === filters.cashbox_category_id)
    && (filters.cashbox_id == null || row.cashbox_id === filters.cashbox_id)
    && (filters.currency_id == null || row.currency_id === filters.currency_id)
const inTab = (row, name) => name === 'all' || row.type === name
const baseRows = computed(() => rows.value.filter(matches))
/** Types without records in the period are hidden, except the one that is selected. */
const tabs = computed(() => [
    {value: 'all', label: 'Все приходы', count: baseRows.value.length},
    ...Object.entries(TYPES).map(([value, type]) => ({value, label: type.label, icon: type.icon, count: baseRows.value.filter(row => row.type === value).length})),
].filter(item => item.value === 'all' || item.count > 0 || item.value === tab.value))
const filteredRows = computed(() => {
    const result = baseRows.value.filter(row => inTab(row, tab.value))
    return dateOrder.value < 0
        ? result
        : [...result].sort((a, b) => a.date.localeCompare(b.date) || String(a.created_at ?? '').localeCompare(String(b.created_at ?? '')))
})
const previousFiltered = computed(() => previousRows.value.filter(row => matches(row) && inTab(row, tab.value)))
const {first, pageSize, pagedRows} = usePagination(filteredRows)

const totals = computed(() => {
    const byCurrency = totalsByCurrency(filteredRows.value, 'amount')
    const baseCount = filteredRows.value.filter(row => row.currency_id === baseCurrencyId).length
    return {
        count: filteredRows.value.length,
        base: byCurrency[baseCurrencyId] ?? 0,
        usd: byCurrency[usdCurrencyId] ?? 0,
        average: baseCount ? Math.round((byCurrency[baseCurrencyId] ?? 0) / baseCount) : 0,
        money: formatMoneyTotals(byCurrency, currencies, baseCurrencyId),
    }
})
const cards = computed(() => [
    {
        label: trashed.value ? 'Удалено приходов' : 'Всего приходов',
        value: formatNumber(totals.value.count),
        icon: 'pi-database',
        tone: 'blue',
        trend: trashed.value ? null : percentChange(totals.value.count, previousFiltered.value.length),
    },
    {label: `Сумма приходов (${currencyName(baseCurrencyId)})`, value: formatNumber(totals.value.base), unit: currencyName(baseCurrencyId), icon: 'pi-wallet', tone: 'green'},
    {label: `Сумма приходов (${currencyName(usdCurrencyId)})`, value: formatNumber(totals.value.usd), unit: currencyName(usdCurrencyId), icon: 'pi-dollar', tone: 'amber'},
    {label: 'Средний приход', value: formatNumber(totals.value.average), unit: currencyName(baseCurrencyId), icon: 'pi-chart-bar', tone: 'purple'},
])
const defaultPeriod = monthRange(today).map(toDateKey).join()
const canReset = computed(() => Object.values(filters).some(value => value != null) || tab.value !== 'all'
    || (period.value ?? []).map(toDateKey).join() !== defaultPeriod)
const deletableIds = computed(() => selection.value.filter(row => row.can_delete).map(row => row.id))
const typeBadge = row => TYPES[row.type] ?? TYPES.other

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
        const result = await props.wire.loadRows(toDateKey(from), toDateKey(to), trashed.value)
        if (version === loadVersion) {
            rows.value = result?.rows ?? []
            previousRows.value = result?.previous ?? []
            selection.value = []
        }
    } catch (error) {
        console.error('Unable to load cash incomes:', error)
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
    Object.assign(filters, {cashbox_category_id: null, cashbox_id: null, currency_id: null})
    tab.value = 'all'
    period.value = monthRange(today)
}

async function exportRows(keys) {
    exporting.value = true
    try {
        await props.wire.exportIncomes(keys, trashed.value)
    } catch (error) {
        console.error('Unable to export cash incomes:', error)
        toast.add({severity: 'error', summary: 'Не удалось выгрузить Excel', detail: 'Попробуйте ещё раз.', life: 5000})
    } finally {
        exporting.value = false
    }
}

function toggleTrash() {
    trashed.value = !trashed.value
    tab.value = 'all'
}

watch([period, trashed], loadRows)
watch([() => ({...filters}), tab], () => {
    selection.value = []
}, {deep: true})
onMounted(loadRows)
onRecordsChanged(loadRows)
</script>

<template>
    <div class="lp-page flex min-w-0 flex-col gap-4" :aria-busy="loading">
        <Toast />
        <PageHeader title="Приход кассы" subtitle="Поступления денежных средств в кассу" icon="pi-money-bill">
            <template #actions>
                <Button label="Экспорт" icon="pi pi-file-excel" severity="secondary" :loading="exporting" :disabled="!filteredRows.length" @click="exportRows(filteredRows.map(row => row.key))" />
                <Button v-if="can.create" label="Создать приход" icon="pi pi-plus" @click="mountPageAction(wire, 'create')" />
            </template>
        </PageHeader>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Сводка приходов">
            <StatCard v-for="card in cards" :key="card.label" v-bind="card" />
        </section>

        <section class="lp-card lp-filters" aria-label="Фильтры">
            <div class="lp-field">
                <label for="lp-filter-period">Период</label>
                <DatePicker v-model="period" input-id="lp-filter-period" selection-mode="range" date-format="dd.mm.yy" :manual-input="false" show-icon icon-display="input" fluid />
            </div>
            <div class="lp-field">
                <label for="lp-filter-cashbox-category">Категория кассы</label>
                <Select :model-value="filters.cashbox_category_id" :options="cashboxCategories" option-label="name" option-value="id" input-id="lp-filter-cashbox-category" placeholder="Все категории" show-clear fluid @update:model-value="value => selectCashboxCategory(filters, value ?? null, cashboxes)" />
            </div>
            <div class="lp-field">
                <label for="lp-filter-cashbox">Касса</label>
                <Select v-model="filters.cashbox_id" :options="cashboxOptions" option-label="label" option-value="value" input-id="lp-filter-cashbox" placeholder="Все кассы" empty-message="Нет касс" show-clear filter fluid />
            </div>
            <div class="lp-field">
                <label for="lp-filter-currency">Валюта</label>
                <Select v-model="filters.currency_id" :options="currencies" option-label="name" option-value="id" input-id="lp-filter-currency" placeholder="Все валюты" show-clear fluid />
            </div>
            <Button label="Сбросить" icon="pi pi-refresh" severity="danger" text class="lp-reset" :disabled="!canReset" @click="resetFilters" />
        </section>

        <div v-if="loadError" role="alert" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-200">
            {{ loadError }}
            <button type="button" class="font-semibold underline" @click="loadRows">Повторить</button>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <nav class="lp-tabs" aria-label="Категории приходов">
                <button v-for="item in tabs" :key="item.value" type="button" class="lp-tab" :aria-pressed="tab === item.value" @click="tab = item.value">
                    <i v-if="item.icon" :class="['pi', item.icon, 'text-xs']" aria-hidden="true" />{{ item.label }} ({{ formatNumber(item.count) }})
                </button>
            </nav>
            <Button :label="trashed ? 'Вернуться к приходам' : 'Корзина'" :icon="trashed ? 'pi pi-arrow-left' : 'pi pi-trash'" severity="secondary" size="small" :outlined="!trashed" @click="toggleTrash" />
        </div>

        <section class="lp-card lp-table-card" :aria-label="trashed ? 'Удалённые приходы' : 'Список приходов'">
            <div v-if="trashed" class="lp-bulk"><i class="pi pi-trash" aria-hidden="true" />Корзина: удалённые приходы за выбранный период. Их можно восстановить или удалить навсегда.</div>
            <div v-if="selection.length" class="lp-bulk">
                <span class="font-semibold">Выбрано: {{ selection.length }}</span>
                <Button label="Экспорт" icon="pi pi-file-excel" size="small" severity="secondary" :loading="exporting" @click="exportRows(selection.map(row => row.key))" />
                <Button v-if="can.delete_any && deletableIds.length" :label="`Удалить приходы (${deletableIds.length})`" icon="pi pi-trash" size="small" severity="danger" outlined @click="mountPageAction(wire, 'deleteSelected', {ids: deletableIds})" />
                <Button label="Снять выбор" size="small" text @click="selection = []" />
            </div>
            <CashMovementTable
                v-model:selection="selection"
                v-model:date-order="dateOrder"
                :rows="pagedRows"
                :group-source="filteredRows"
                :currencies="currencies"
                :base-currency-id="baseCurrencyId"
                :badge="typeBadge"
                :nouns="['приход', 'прихода', 'приходов']"
                :loading="loading"
                show-time
                cashbox-first
                :empty-message="trashed ? 'Корзина пуста' : 'Приходы не найдены'"
                @view="row => viewed = row"
            >
                <template #actions="{row}">
                    <button type="button" class="lp-icon-button" :aria-label="`Просмотр ${row.number}`" v-tooltip.top="'Просмотр'" @click="viewed = row"><i class="pi pi-eye" aria-hidden="true" /></button>
                    <a v-if="row.url" :href="row.url" class="lp-icon-button" :aria-label="`Открыть ${row.number} в разделе`" v-tooltip.top="'Открыть в разделе'"><i class="pi pi-external-link" aria-hidden="true" /></a>
                    <button v-if="row.can_update" type="button" class="lp-icon-button" :aria-label="`Изменить ${row.number}`" v-tooltip.top="'Изменить'" @click="mountPageAction(wire, 'edit', {record: row.id})"><i class="pi pi-pencil" aria-hidden="true" /></button>
                    <button v-if="row.can_delete" type="button" class="lp-icon-button lp-icon-button-danger" :aria-label="`Удалить ${row.number}`" v-tooltip.top="'Удалить'" @click="mountPageAction(wire, 'delete', {record: row.id})"><i class="pi pi-trash" aria-hidden="true" /></button>
                    <button v-if="row.can_restore" type="button" class="lp-icon-button" :aria-label="`Восстановить ${row.number}`" v-tooltip.top="'Восстановить'" @click="mountPageAction(wire, 'restore', {record: row.id})"><i class="pi pi-replay" aria-hidden="true" /></button>
                    <button v-if="row.can_force_delete" type="button" class="lp-icon-button lp-icon-button-danger" :aria-label="`Удалить навсегда ${row.number}`" v-tooltip.top="'Удалить навсегда'" @click="mountPageAction(wire, 'forceDelete', {record: row.id})"><i class="pi pi-times-circle" aria-hidden="true" /></button>
                </template>
                <template #empty-hint>
                    <Button v-if="canReset" label="Сбросить фильтры" text @click="resetFilters" />
                </template>
            </CashMovementTable>
            <TableFooter v-model:first="first" v-model:rows="pageSize" :total="filteredRows.length">
                <template #totals>
                    <span class="lp-chip"><i class="pi pi-wallet" aria-hidden="true" />{{ totals.money }}</span>
                </template>
            </TableFooter>
        </section>

        <Dialog :visible="!!viewed" modal :header="viewed ? `${typeBadge(viewed).label} ${viewed.number}` : ''" class="w-[95vw] max-w-xl" @update:visible="value => { if (!value) viewed = null }">
            <dl v-if="viewed" class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                <dt class="text-slate-500">Дата</dt><dd>{{ formatDate(viewed.date) }}{{ viewed.time ? ` ${viewed.time}` : '' }}</dd>
                <dt class="text-slate-500">Касса</dt><dd>{{ viewed.cashbox_name ?? '—' }}</dd>
                <dt class="text-slate-500">Категория</dt><dd>{{ typeBadge(viewed).label }}</dd>
                <dt class="text-slate-500">Сумма</dt><dd class="font-semibold">{{ formatNumber(viewed.amount) }} {{ viewed.currency ?? '' }}</dd>
                <dt class="text-slate-500">Описание</dt><dd class="whitespace-pre-line">{{ viewed.note || '—' }}</dd>
            </dl>
            <template #footer>
                <Button v-if="viewed?.url" as="a" :href="viewed.url" label="Открыть в разделе" icon="pi pi-external-link" severity="secondary" />
                <Button v-if="viewed?.can_update" label="Изменить" icon="pi pi-pencil" severity="secondary" @click="mountPageAction(wire, 'edit', {record: viewed.id}); viewed = null" />
                <Button label="Закрыть" @click="viewed = null" />
            </template>
        </Dialog>
    </div>
</template>
