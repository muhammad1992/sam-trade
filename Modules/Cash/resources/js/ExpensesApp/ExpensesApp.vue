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
import {formatDate, formatMoneyTotals, formatNumber, monthRange, plural, toDateKey, totalsByCurrency} from '@/js/shared/listPage/format.js'
import CashMovementTable from '../shared/CashMovementTable.vue'

/** Categories beyond the five largest are gathered under one «Прочие» tab. */
const VISIBLE_CATEGORY_TABS = 5
const OTHER_TAB = 'other'
const NO_CATEGORY = 0
/** Refunds of device returns have no expense category: they get a tab and a filter option of their own. */
const DEVICE_RETURNS = 'device_returns'
const DEVICE_RETURN_SOURCE = 'device_return_payments'
const CATEGORY_TONES = ['lp-badge-info', 'lp-badge-success', 'lp-badge-warn', 'lp-badge-purple', 'lp-badge-danger', 'lp-badge-neutral']

const props = defineProps({wire: Object, mingleData: {type: Object, default: () => ({})}})
const toast = useToast()
const {
    categories = [], cashboxes = [], currencies = [], base_currency_id: baseCurrencyId = 1, usd_currency_id: usdCurrencyId = 2, can = {},
} = props.mingleData
const today = props.mingleData.today ?? toDateKey(new Date())
const currencyName = id => currencies.find(currency => currency.id === id)?.name ?? ''

const rows = ref([])
const loading = ref(false)
const loadError = ref('')
const period = ref(monthRange(today))
const trashed = ref(false)
const tab = ref('all')
const dateOrder = ref(-1)
const selection = ref([])
const exporting = ref(false)
const viewed = ref(null)
const filesOf = ref(null)
const files = ref([])
const filesLoading = ref(false)
const filters = reactive({category_id: null, cashbox_id: null, currency_id: null})

const isDeviceReturn = row => row.source === DEVICE_RETURN_SOURCE
const categoryKey = row => isDeviceReturn(row) ? DEVICE_RETURNS : (row.category_id ?? NO_CATEGORY)
const matches = row => (filters.category_id == null || categoryKey(row) === filters.category_id)
    && (filters.cashbox_id == null || row.cashbox_id === filters.cashbox_id)
    && (filters.currency_id == null || row.currency_id === filters.currency_id)
const baseRows = computed(() => rows.value.filter(matches))

const categoryBuckets = computed(() => {
    const buckets = new Map()
    for (const row of baseRows.value) {
        const key = categoryKey(row)
        const bucket = buckets.get(key) ?? {value: key, label: row.category_name ?? 'Без категории', count: 0}
        bucket.count++
        buckets.set(key, bucket)
    }
    return [...buckets.values()].sort((a, b) => b.count - a.count || a.label.localeCompare(b.label, 'ru'))
})
const otherCategories = computed(() => categoryBuckets.value.length > VISIBLE_CATEGORY_TABS + 1
    ? new Set(categoryBuckets.value.slice(VISIBLE_CATEGORY_TABS).map(bucket => bucket.value))
    : new Set())
const tabs = computed(() => {
    const visible = categoryBuckets.value.filter(bucket => !otherCategories.value.has(bucket.value))
    const otherCount = categoryBuckets.value.filter(bucket => otherCategories.value.has(bucket.value)).reduce((total, bucket) => total + bucket.count, 0)
    return [
        {value: 'all', label: 'Все расходы', count: baseRows.value.length},
        ...visible,
        ...(otherCount ? [{value: OTHER_TAB, label: visible.some(bucket => bucket.label === 'Прочие') ? 'Прочие категории' : 'Прочие', count: otherCount}] : []),
    ]
})
/** A category tab that disappears after filtering falls back to «Все расходы». */
const activeTab = computed(() => tabs.value.some(item => item.value === tab.value) ? tab.value : 'all')
const inTab = row => activeTab.value === 'all'
    || (activeTab.value === OTHER_TAB ? otherCategories.value.has(categoryKey(row)) : categoryKey(row) === activeTab.value)
const filteredRows = computed(() => {
    const result = baseRows.value.filter(inTab)
    return dateOrder.value < 0 ? result : [...result].sort((a, b) => a.date.localeCompare(b.date) || a.id - b.id)
})
const {first, pageSize, pagedRows} = usePagination(filteredRows)

const totals = computed(() => {
    const byCurrency = totalsByCurrency(filteredRows.value, 'amount')
    return {
        count: filteredRows.value.length,
        base: byCurrency[baseCurrencyId] ?? 0,
        usd: byCurrency[usdCurrencyId] ?? 0,
        categories: new Set(filteredRows.value.map(categoryKey)).size,
        money: formatMoneyTotals(byCurrency, currencies, baseCurrencyId),
    }
})
const cards = computed(() => [
    {label: trashed.value ? 'Удалено расходов' : 'Всего расходов', value: formatNumber(totals.value.count), icon: 'pi-clone', tone: 'blue'},
    {label: `Сумма расходов (${currencyName(baseCurrencyId)})`, value: formatNumber(totals.value.base), unit: currencyName(baseCurrencyId), icon: 'pi-wallet', tone: 'green'},
    {label: `Сумма расходов (${currencyName(usdCurrencyId)})`, value: formatNumber(totals.value.usd), unit: currencyName(usdCurrencyId), icon: 'pi-dollar', tone: 'purple'},
    {label: 'Категорий', value: formatNumber(totals.value.categories), icon: 'pi-tags', tone: 'amber'},
])
const categoryOptions = computed(() => [
    ...categories,
    ...(rows.value.some(row => categoryKey(row) === NO_CATEGORY) ? [{id: NO_CATEGORY, name: 'Без категории'}] : []),
    ...(rows.value.some(isDeviceReturn) ? [{id: DEVICE_RETURNS, name: rows.value.find(isDeviceReturn).category_name}] : []),
])
const defaultPeriod = monthRange(today).map(toDateKey).join()
const canReset = computed(() => Object.values(filters).some(value => value != null) || activeTab.value !== 'all'
    || (period.value ?? []).map(toDateKey).join() !== defaultPeriod)
const deletableIds = computed(() => selection.value.filter(row => row.can_delete).map(row => row.id))

const categoryBadge = row => {
    if (isDeviceReturn(row)) {
        return {label: row.category_name, icon: 'pi-replay', tone: 'lp-badge-danger'}
    }
    return row.category_id == null
        ? null
        : {label: row.category_name, icon: 'pi-tag', tone: CATEGORY_TONES[row.category_id % CATEGORY_TONES.length]}
}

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
            rows.value = result ?? []
            selection.value = []
        }
    } catch (error) {
        console.error('Unable to load expenses:', error)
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
    Object.assign(filters, {category_id: null, cashbox_id: null, currency_id: null})
    tab.value = 'all'
    period.value = monthRange(today)
}

async function exportRows(ids) {
    exporting.value = true
    try {
        await props.wire.exportExpenses(ids, trashed.value)
    } catch (error) {
        console.error('Unable to export expenses:', error)
        toast.add({severity: 'error', summary: 'Не удалось выгрузить Excel', detail: 'Попробуйте ещё раз.', life: 5000})
    } finally {
        exporting.value = false
    }
}

async function openFiles(row) {
    filesOf.value = row
    files.value = []
    filesLoading.value = true
    try {
        files.value = await props.wire.expenseAttachments(row.id) ?? []
    } catch (error) {
        console.error('Unable to load expense attachments:', error)
        toast.add({severity: 'error', summary: 'Не удалось загрузить файлы', detail: row.number, life: 5000})
        filesOf.value = null
    } finally {
        filesLoading.value = false
    }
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
        <PageHeader title="Расход" subtitle="Расход денежных средств из кассы на нужды компании и другие цели" icon="pi-shopping-cart">
            <template #actions>
                <Button label="Экспорт" icon="pi pi-file-excel" severity="secondary" :loading="exporting" :disabled="!filteredRows.length" @click="exportRows(filteredRows.map(row => row.key))" />
                <Button v-if="can.create" label="Расход по разнице" icon="pi pi-calculator" severity="warn" @click="mountPageAction(wire, 'addDifferenceExpense')" />
                <Button v-if="can.create" label="Создать расход" icon="pi pi-plus" @click="mountPageAction(wire, 'create')" />
            </template>
        </PageHeader>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Сводка расходов">
            <StatCard v-for="card in cards" :key="card.label" v-bind="card" />
        </section>

        <section class="lp-card lp-filters" aria-label="Фильтры">
            <div class="lp-field">
                <label for="lp-filter-period">Период</label>
                <DatePicker v-model="period" input-id="lp-filter-period" selection-mode="range" date-format="dd.mm.yy" :manual-input="false" show-icon icon-display="input" fluid />
            </div>
            <div class="lp-field">
                <label for="lp-filter-category">Категория</label>
                <Select v-model="filters.category_id" :options="categoryOptions" option-label="name" option-value="id" input-id="lp-filter-category" placeholder="Все категории" show-clear filter fluid />
            </div>
            <div class="lp-field">
                <label for="lp-filter-cashbox">Касса</label>
                <Select v-model="filters.cashbox_id" :options="cashboxes" option-label="name" option-value="id" input-id="lp-filter-cashbox" placeholder="Все кассы" show-clear filter fluid />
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
            <nav class="lp-tabs" aria-label="Категории расходов">
                <button v-for="item in tabs" :key="item.value" type="button" class="lp-tab" :aria-pressed="activeTab === item.value" @click="tab = item.value">
                    <i v-if="item.value !== 'all'" :class="['pi', item.value === OTHER_TAB ? 'pi-ellipsis-h' : 'pi-tag', 'text-xs']" aria-hidden="true" />{{ item.label }} ({{ formatNumber(item.count) }})
                </button>
            </nav>
            <Button :label="trashed ? 'Вернуться к расходам' : 'Корзина'" :icon="trashed ? 'pi pi-arrow-left' : 'pi pi-trash'" severity="secondary" size="small" :outlined="!trashed" @click="trashed = !trashed" />
        </div>

        <section class="lp-card lp-table-card" :aria-label="trashed ? 'Удалённые расходы' : 'Список расходов'">
            <div v-if="trashed" class="lp-bulk"><i class="pi pi-trash" aria-hidden="true" />Корзина: удалённые расходы за выбранный период. Их можно восстановить или удалить навсегда.</div>
            <div v-if="selection.length" class="lp-bulk">
                <span class="font-semibold">Выбрано: {{ selection.length }}</span>
                <Button label="Экспорт" icon="pi pi-file-excel" size="small" severity="secondary" :loading="exporting" @click="exportRows(selection.map(row => row.key))" />
                <Button v-if="can.delete_any && deletableIds.length" :label="`Удалить (${deletableIds.length})`" icon="pi pi-trash" size="small" severity="danger" outlined @click="mountPageAction(wire, 'deleteSelected', {ids: deletableIds})" />
                <Button label="Снять выбор" size="small" text @click="selection = []" />
            </div>
            <CashMovementTable
                v-model:selection="selection"
                v-model:date-order="dateOrder"
                :rows="pagedRows"
                :group-source="filteredRows"
                :currencies="currencies"
                :base-currency-id="baseCurrencyId"
                :badge="categoryBadge"
                :nouns="['расход', 'расхода', 'расходов']"
                :loading="loading"
                show-attachments
                :empty-message="trashed ? 'Корзина пуста' : 'Расходы не найдены'"
                @view="row => viewed = row"
                @attachments="openFiles"
            >
                <template #actions="{row}">
                    <button type="button" class="lp-icon-button" :aria-label="`Просмотр ${row.number}`" v-tooltip.top="'Просмотр'" @click="viewed = row"><i class="pi pi-eye" aria-hidden="true" /></button>
                    <a v-if="row.url" :href="row.url" class="lp-icon-button" :aria-label="`Открыть ${row.number} в разделе`" v-tooltip.top="'Открыть возврат'"><i class="pi pi-external-link" aria-hidden="true" /></a>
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

        <Dialog :visible="!!viewed" modal :header="viewed ? `Расход ${viewed.number}` : ''" class="w-[95vw] max-w-xl" @update:visible="value => { if (!value) viewed = null }">
            <dl v-if="viewed" class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                <dt class="text-slate-500">Дата</dt><dd>{{ formatDate(viewed.date) }}</dd>
                <dt class="text-slate-500">Категория</dt><dd>{{ viewed.category_name ?? '—' }}</dd>
                <dt class="text-slate-500">Касса</dt><dd>{{ viewed.cashbox_name ?? '—' }}</dd>
                <dt class="text-slate-500">Сумма</dt><dd class="font-semibold">{{ formatNumber(viewed.amount) }} {{ viewed.currency ?? '' }}</dd>
                <dt class="text-slate-500">Описание</dt><dd class="whitespace-pre-line">{{ viewed.note || '—' }}</dd>
                <dt class="text-slate-500">Файлы</dt>
                <dd>
                    <button v-if="viewed.attachments_count" type="button" class="lp-link" @click="openFiles(viewed)">{{ viewed.attachments_count }} {{ plural(viewed.attachments_count, 'файл', 'файла', 'файлов') }}</button>
                    <template v-else>—</template>
                </dd>
            </dl>
            <template #footer>
                <Button v-if="viewed?.url" label="Открыть возврат" icon="pi pi-external-link" severity="secondary" as="a" :href="viewed.url" />
                <Button v-if="viewed?.can_update" label="Изменить" icon="pi pi-pencil" severity="secondary" @click="mountPageAction(wire, 'edit', {record: viewed.id}); viewed = null" />
                <Button label="Закрыть" @click="viewed = null" />
            </template>
        </Dialog>

        <Dialog :visible="!!filesOf" modal :header="filesOf ? `Файлы расхода ${filesOf.number}` : ''" class="w-[95vw] max-w-lg" @update:visible="value => { if (!value) filesOf = null }">
            <p v-if="filesLoading" class="text-sm text-slate-500">Загрузка…</p>
            <ul v-else class="flex flex-col gap-2 text-sm">
                <li v-for="file in files" :key="file.id">
                    <a :href="file.url" target="_blank" rel="noopener" class="lp-link inline-flex items-center gap-2"><i class="pi pi-paperclip" aria-hidden="true" />{{ file.name }}</a>
                </li>
                <li v-if="!files.length" class="text-slate-500">Файлов нет</li>
            </ul>
            <template #footer>
                <Button label="Закрыть" @click="filesOf = null" />
            </template>
        </Dialog>
    </div>
</template>
