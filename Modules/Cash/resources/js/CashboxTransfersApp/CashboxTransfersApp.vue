<script setup>
import {computed, ref, watch} from 'vue'
import {useToast} from 'primevue/usetoast'
import {useConfirm} from 'primevue/useconfirm'
import Toast from 'primevue/toast'
import ConfirmDialog from 'primevue/confirmdialog'
import Dialog from 'primevue/dialog'
import Select from 'primevue/select'
import DatePicker from 'primevue/datepicker'
import Button from 'primevue/button'
import Checkbox from 'primevue/checkbox'
import TransferFormDialog from './TransferFormDialog.vue'
import {
    filterTransfers, formatAmount, formatDateKey, formatTotals, groupByDate, monthPeriod, pageNumbers, printableHtml,
    sortTransfers, TABS, tabCounts, toDateKey, transferStats, transfersLabel,
} from './transfers.js'

const props = defineProps({
    wire: Object,
    wireId: String,
    mingleData: {type: Object, default: () => ({})},
})

const toast = useToast()
const confirm = useConfirm()

const cashboxes = props.mingleData.cashboxes || []
const currencies = props.mingleData.currencies || []
const today = props.mingleData.today
const canCreate = !!props.mingleData.canCreate
const cashboxOptions = cashboxes.map(cashbox => ({label: cashbox.name, value: cashbox.id}))
const currencyOptions = currencies.map(currency => ({label: currency.name, value: currency.id}))
const perPageOptions = [10, 25, 50, 100].map(value => ({label: String(value), value}))

const period = ref(monthPeriod(today))
const fromCashboxId = ref(null)
const toCashboxId = ref(null)
const currencyId = ref(null)
const tab = ref('all')
const sortDirection = ref('desc')
const page = ref(1)
const perPage = ref(10)
const rows = ref([])
const loading = ref(false)
const loadError = ref('')
const selectedIds = ref(new Set())
const collapsedDates = ref(new Set())
const formVisible = ref(false)
const editingTransfer = ref(null)
const viewingTransfer = ref(null)
const exporting = ref(false)
let loadVersion = 0

const filters = computed(() => ({
    fromCashboxId: fromCashboxId.value,
    toCashboxId: toCashboxId.value,
    currencyId: currencyId.value,
    tab: tab.value,
}))
const filteredRows = computed(() => sortTransfers(filterTransfers(rows.value, filters.value, today), sortDirection.value))
const counts = computed(() => tabCounts(rows.value, filters.value, today))
const stats = computed(() => transferStats(rows.value, filters.value, today))
const visibleTabs = computed(() => TABS.filter(item => item.value !== 'deleted' || counts.value.deleted > 0 || tab.value === 'deleted'))
const pageCount = computed(() => Math.max(1, Math.ceil(filteredRows.value.length / perPage.value)))
const pageRows = computed(() => filteredRows.value.slice((page.value - 1) * perPage.value, page.value * perPage.value))
const groups = computed(() => groupByDate(pageRows.value, filteredRows.value))
const pages = computed(() => pageNumbers(page.value, pageCount.value))
const shownFrom = computed(() => filteredRows.value.length ? (page.value - 1) * perPage.value + 1 : 0)
const shownTo = computed(() => Math.min(page.value * perPage.value, filteredRows.value.length))
const hasFilters = computed(() => fromCashboxId.value != null || toCashboxId.value != null || currencyId.value != null
    || tab.value !== 'all' || toDateKey(period.value?.[0]) !== toDateKey(monthPeriod(today)[0])
    || toDateKey(period.value?.[1]) !== toDateKey(monthPeriod(today)[1]))
const selectableRows = computed(() => pageRows.value.filter(row => row.can_delete))
const allPageSelected = computed(() => selectableRows.value.length > 0 && selectableRows.value.every(row => selectedIds.value.has(row.id)))
const statsCashboxName = computed(() => cashboxes.find(cashbox => cashbox.id === stats.value.cashboxId)?.name)
const cards = computed(() => [
    {key: 'count', label: 'Всего переводов', icon: 'pi-wallet', tone: 'blue', lines: [formatAmount(stats.value.count)]},
    {key: 'income', label: 'Сумма переводов (приход)', icon: 'pi-arrow-right-arrow-left', tone: 'green', lines: formatTotals(stats.value.income, currencies, currencyId.value)},
    {key: 'expense', label: 'Сумма переводов (расход)', icon: 'pi-arrow-right-arrow-left', tone: 'red', lines: formatTotals(stats.value.expense, currencies, currencyId.value)},
    {key: 'net', label: 'Чистый результат', icon: 'pi-calculator', tone: 'purple', lines: formatTotals(stats.value.net, currencies, currencyId.value)},
])

async function load() {
    const [start, end] = period.value || []
    if (!start || !end) {
        return
    }

    const version = ++loadVersion
    loading.value = true
    loadError.value = ''

    try {
        const loaded = await props.wire.loadTransfers(toDateKey(start), toDateKey(end))
        if (version === loadVersion) {
            rows.value = loaded
            selectedIds.value = new Set()
        }
    } catch (error) {
        console.error('Unable to load cashbox transfers:', error)
        if (version === loadVersion) {
            loadError.value = 'Не удалось загрузить переводы. Попробуйте ещё раз.'
        }
    } finally {
        if (version === loadVersion) {
            loading.value = false
        }
    }
}

watch(period, load, {immediate: true})
watch([fromCashboxId, toCashboxId, currencyId, tab, perPage, sortDirection], () => {
    page.value = 1
    selectedIds.value = new Set()
})
watch(pageCount, count => {
    if (page.value > count) {
        page.value = count
    }
})

function resetFilters() {
    fromCashboxId.value = null
    toCashboxId.value = null
    currencyId.value = null
    tab.value = 'all'
    period.value = monthPeriod(today)
}

function toggleSort() {
    sortDirection.value = sortDirection.value === 'desc' ? 'asc' : 'desc'
}

function toggleGroup(date) {
    const collapsed = new Set(collapsedDates.value)
    collapsed.has(date) ? collapsed.delete(date) : collapsed.add(date)
    collapsedDates.value = collapsed
}

function toggleRow(id) {
    const selected = new Set(selectedIds.value)
    selected.has(id) ? selected.delete(id) : selected.add(id)
    selectedIds.value = selected
}

function togglePage() {
    const selected = new Set(selectedIds.value)
    const select = !allPageSelected.value
    selectableRows.value.forEach(row => select ? selected.add(row.id) : selected.delete(row.id))
    selectedIds.value = selected
}

function goToPage(target) {
    page.value = Math.min(Math.max(1, target), pageCount.value)
}

function openCreate() {
    editingTransfer.value = null
    formVisible.value = true
}

function openEdit(row) {
    viewingTransfer.value = null
    editingTransfer.value = row
    formVisible.value = true
}

function onSaved(message) {
    toast.add({severity: 'success', summary: message, life: 3000})

    return load()
}

async function runAction(action, failureMessage) {
    try {
        const result = await action()
        toast.add({severity: 'success', summary: result.message, life: 3000})
        await load()
    } catch (error) {
        toast.add({severity: 'error', summary: failureMessage, detail: error.message, life: 5000})
    }
}

function deleteRows(ids) {
    return runAction(() => props.wire.deleteTransfers(ids), 'Не удалось удалить переводы')
}

function confirmDelete(ids) {
    confirm.require({
        header: 'Удалить переводы?',
        message: ids.length === 1
            ? `Перевод ${rows.value.find(row => row.id === ids[0])?.number} будет удалён, балансы касс пересчитаются.`
            : `Будет удалено ${transfersLabel(ids.length)}, балансы касс пересчитаются.`,
        icon: 'pi pi-exclamation-triangle',
        rejectProps: {label: 'Отмена', severity: 'secondary', outlined: true},
        acceptProps: {label: 'Удалить', severity: 'danger'},
        accept: () => deleteRows(ids),
    })
}

function restore(row) {
    return runAction(() => props.wire.restoreTransfer(row.id), 'Не удалось восстановить перевод')
}

async function exportExcel() {
    exporting.value = true

    try {
        await props.wire.exportTransfers(filteredRows.value.map(row => row.id))
    } catch {
        toast.add({severity: 'error', summary: 'Не удалось выгрузить Excel', detail: 'Попробуйте ещё раз.', life: 5000})
    } finally {
        exporting.value = false
    }
}

function print() {
    const printWindow = window.open('', '_blank')
    if (!printWindow) {
        toast.add({severity: 'warn', summary: 'Разрешите всплывающие окна для печати', life: 4000})

        return
    }

    printWindow.document.write(printableHtml({
        rows: filteredRows.value,
        period: [toDateKey(period.value[0]), toDateKey(period.value[1])],
        currencies,
    }))
    printWindow.document.close()
    printWindow.focus()
    printWindow.print()
}
</script>

<template>
    <div class="ct-page flex min-w-0 flex-col gap-4 text-slate-900 dark:text-slate-100" :aria-busy="loading">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <span class="ct-tile ct-tone-blue size-14 text-2xl"><i class="pi pi-arrow-right-arrow-left" aria-hidden="true"/></span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Переводы между кассами</h1>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Внутренние переводы денежных средств между кассами</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Button label="Экспорт" icon="pi pi-download" severity="secondary" outlined :loading="exporting"
                        :disabled="!filteredRows.length || tab === 'deleted'" @click="exportExcel"/>
                <Button label="Печать" icon="pi pi-print" severity="secondary" outlined :disabled="!filteredRows.length" @click="print"/>
                <Button v-if="canCreate" label="Создать перевод" icon="pi pi-plus" @click="openCreate"/>
            </div>
        </header>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Сводка переводов">
            <article v-for="card in cards" :key="card.key" class="ct-stat" :class="`ct-tone-${card.tone}`">
                <span class="ct-tile size-12 text-xl"><i :class="['pi', card.icon]" aria-hidden="true"/></span>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-600 dark:text-slate-300">{{ card.label }}</p>
                    <p class="ct-stat-value">{{ card.lines[0] }}</p>
                    <p v-for="line in card.lines.slice(1)" :key="line" class="text-sm font-semibold text-slate-600 dark:text-slate-300">{{ line }}</p>
                    <p v-if="card.key !== 'count' && statsCashboxName" class="text-xs text-slate-500 dark:text-slate-400">по кассе «{{ statsCashboxName }}»</p>
                </div>
            </article>
        </section>

        <section class="ct-panel grid gap-3 p-4 md:grid-cols-2 xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto] xl:items-end"
                 aria-label="Фильтры">
            <div class="flex min-w-0 flex-col gap-2">
                <label for="ct-period" class="ct-label">Период</label>
                <DatePicker v-model="period" inputId="ct-period" selectionMode="range" dateFormat="dd.mm.yy" :manualInput="false"
                            showIcon iconDisplay="input" fluid/>
            </div>
            <div class="flex min-w-0 flex-col gap-2">
                <label for="ct-filter-from" class="ct-label">От кассы</label>
                <Select v-model="fromCashboxId" :options="cashboxOptions" optionLabel="label" optionValue="value"
                        inputId="ct-filter-from" placeholder="Все кассы" filter showClear fluid/>
            </div>
            <div class="flex min-w-0 flex-col gap-2">
                <label for="ct-filter-to" class="ct-label">До кассы</label>
                <Select v-model="toCashboxId" :options="cashboxOptions" optionLabel="label" optionValue="value"
                        inputId="ct-filter-to" placeholder="Все кассы" filter showClear fluid/>
            </div>
            <div class="flex min-w-0 flex-col gap-2">
                <label for="ct-filter-currency" class="ct-label">Валюта</label>
                <Select v-model="currencyId" :options="currencyOptions" optionLabel="label" optionValue="value"
                        inputId="ct-filter-currency" placeholder="Все" showClear fluid/>
            </div>
            <Button label="Сбросить" icon="pi pi-refresh" severity="danger" outlined :disabled="!hasFilters" @click="resetFilters"/>
        </section>

        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Быстрый выбор периода">
            <Button v-for="item in visibleTabs" :key="item.value" :label="`${item.label} (${counts[item.value]})`"
                    :severity="tab === item.value ? 'primary' : 'secondary'" :outlined="tab !== item.value"
                    :aria-pressed="tab === item.value" class="ct-chip" @click="tab = item.value"/>
        </div>

        <div v-if="loadError" role="alert" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-200">
            {{ loadError }}
            <button type="button" class="font-semibold underline" @click="load">Повторить</button>
        </div>

        <section class="ct-panel min-w-0 overflow-hidden" aria-label="Список переводов">
            <div v-if="selectedIds.size" class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-700">
                <span class="text-sm font-medium">Выбрано: {{ selectedIds.size }}</span>
                <Button label="Удалить выбранные" icon="pi pi-trash" severity="danger" size="small" outlined
                        @click="confirmDelete([...selectedIds])"/>
            </div>

            <div class="overflow-x-auto">
                <table class="ct-table w-full min-w-[1000px]">
                    <thead>
                        <tr>
                            <th scope="col" class="w-10">
                                <Checkbox :modelValue="allPageSelected" binary :disabled="!selectableRows.length"
                                          aria-label="Выбрать все переводы на странице" @update:modelValue="togglePage"/>
                            </th>
                            <th scope="col" class="w-24">№</th>
                            <th scope="col" class="w-40" :aria-sort="sortDirection === 'desc' ? 'descending' : 'ascending'">
                                <button type="button" class="inline-flex items-center gap-1 font-semibold" @click="toggleSort">
                                    Дата <i :class="['pi text-xs', sortDirection === 'desc' ? 'pi-chevron-down' : 'pi-chevron-up']" aria-hidden="true"/>
                                </button>
                            </th>
                            <th scope="col">От кассы</th>
                            <th scope="col" class="w-10"><i class="pi pi-arrow-right text-blue-600 dark:text-blue-400" aria-label="Направление"/></th>
                            <th scope="col">До кассы</th>
                            <th scope="col" class="text-right">Сумма</th>
                            <th scope="col">Валюта</th>
                            <th scope="col">Примечание</th>
                            <th scope="col" class="text-right">Действия</th>
                        </tr>
                    </thead>
                    <tbody v-for="group in groups" :key="group.date">
                        <tr class="ct-group">
                            <td colspan="6">
                                <button type="button" class="inline-flex items-center gap-3 font-semibold" :aria-expanded="!collapsedDates.has(group.date)"
                                        @click="toggleGroup(group.date)">
                                    <i :class="['pi text-xs', collapsedDates.has(group.date) ? 'pi-chevron-right' : 'pi-chevron-down']" aria-hidden="true"/>
                                    <i class="pi pi-calendar text-blue-600 dark:text-blue-400" aria-hidden="true"/>
                                    {{ formatDateKey(group.date) }} ({{ transfersLabel(group.count) }})
                                </button>
                            </td>
                            <td colspan="4" class="text-right font-semibold text-blue-700 dark:text-blue-300">
                                Итого: {{ formatTotals(group.totals, currencies, currencyId).join(' · ') }}
                            </td>
                        </tr>
                        <template v-if="!collapsedDates.has(group.date)">
                            <tr v-for="row in group.rows" :key="row.id" :class="{'ct-deleted': row.deleted}">
                                <td>
                                    <Checkbox v-if="row.can_delete" :modelValue="selectedIds.has(row.id)" binary
                                              :aria-label="`Выбрать ${row.number}`" @update:modelValue="toggleRow(row.id)"/>
                                </td>
                                <td>
                                    <button type="button" class="font-semibold text-blue-600 underline-offset-2 hover:underline dark:text-blue-400"
                                            @click="viewingTransfer = row">{{ row.number }}</button>
                                </td>
                                <td class="whitespace-nowrap">{{ formatDateKey(row.date) }} {{ row.time }}</td>
                                <td class="font-medium">{{ row.from_cashbox }}</td>
                                <td><i class="pi pi-arrow-right text-slate-500" aria-hidden="true"/></td>
                                <td class="font-medium">{{ row.to_cashbox }}</td>
                                <td class="whitespace-nowrap text-right font-bold tabular-nums">{{ formatAmount(row.amount) }}</td>
                                <td>{{ row.currency }}</td>
                                <td class="ct-note" :title="row.note">{{ row.note || '—' }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <Button icon="pi pi-eye" severity="secondary" outlined size="small" :aria-label="`Просмотр ${row.number}`"
                                                title="Просмотр" @click="viewingTransfer = row"/>
                                        <Button v-if="row.can_update" icon="pi pi-pencil" severity="secondary" outlined size="small"
                                                :aria-label="`Редактировать ${row.number}`" title="Редактировать" @click="openEdit(row)"/>
                                        <Button v-if="row.can_delete" icon="pi pi-trash" severity="danger" outlined size="small"
                                                :aria-label="`Удалить ${row.number}`" title="Удалить" @click="confirmDelete([row.id])"/>
                                        <Button v-if="row.can_restore" icon="pi pi-replay" severity="success" outlined size="small"
                                                :aria-label="`Восстановить ${row.number}`" title="Восстановить" @click="restore(row)"/>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tbody v-if="!groups.length">
                        <tr>
                            <td colspan="10" class="py-14 text-center text-slate-500 dark:text-slate-400">
                                <i class="pi pi-inbox mb-3 block text-3xl text-slate-300 dark:text-slate-600" aria-hidden="true"/>
                                {{ loading ? 'Загрузка переводов…' : 'Переводы не найдены' }}
                                <Button v-if="!loading && hasFilters" label="Сбросить фильтры" text class="mt-2 block w-full" @click="resetFilters"/>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-sm dark:border-slate-700">
                <span class="text-slate-600 dark:text-slate-300">Показано {{ shownFrom }}–{{ shownTo }} из {{ filteredRows.length }} записей</span>
                <nav class="flex items-center gap-1.5" aria-label="Страницы">
                    <Button icon="pi pi-chevron-left" severity="secondary" outlined size="small" aria-label="Предыдущая страница"
                            :disabled="page === 1" @click="goToPage(page - 1)"/>
                    <template v-for="(item, index) in pages" :key="`${item}-${index}`">
                        <span v-if="item === '…'" class="px-1 text-slate-500">…</span>
                        <Button v-else :label="String(item)" size="small" :severity="item === page ? 'primary' : 'secondary'"
                                :outlined="item !== page" :aria-current="item === page ? 'page' : undefined" class="ct-page-button"
                                @click="goToPage(item)"/>
                    </template>
                    <Button icon="pi pi-chevron-right" severity="secondary" outlined size="small" aria-label="Следующая страница"
                            :disabled="page === pageCount" @click="goToPage(page + 1)"/>
                </nav>
                <div class="flex items-center gap-2">
                    <label for="ct-per-page" class="text-slate-600 dark:text-slate-300">На странице:</label>
                    <Select v-model="perPage" :options="perPageOptions" optionLabel="label" optionValue="value" inputId="ct-per-page" size="small"/>
                </div>
            </footer>
        </section>

        <TransferFormDialog v-model:visible="formVisible" :transfer="editingTransfer" :cashboxes="cashboxes" :currencies="currencies"
                            :today="today" :wire="wire" @saved="onSaved"/>

        <Dialog :visible="!!viewingTransfer" modal :draggable="false" class="w-[96vw] max-w-lg"
                :header="viewingTransfer ? `Перевод ${viewingTransfer.number}` : ''"
                @update:visible="value => { if (!value) viewingTransfer = null }">
            <dl v-if="viewingTransfer" class="ct-details grid grid-cols-[auto_1fr] gap-x-6 gap-y-3 text-sm">
                <dt>Дата</dt><dd>{{ formatDateKey(viewingTransfer.date) }} {{ viewingTransfer.time }}</dd>
                <dt>От кассы</dt><dd>{{ viewingTransfer.from_cashbox }}</dd>
                <dt>До кассы</dt><dd>{{ viewingTransfer.to_cashbox }}</dd>
                <dt>Сумма</dt><dd class="font-bold">{{ formatAmount(viewingTransfer.amount) }} {{ viewingTransfer.currency }}</dd>
                <dt>Примечание</dt><dd class="whitespace-pre-line">{{ viewingTransfer.note || '—' }}</dd>
                <template v-if="viewingTransfer.deleted"><dt>Статус</dt><dd class="font-semibold text-red-600">Удалён</dd></template>
            </dl>
            <template #footer>
                <Button label="Закрыть" severity="secondary" outlined @click="viewingTransfer = null"/>
                <Button v-if="viewingTransfer?.can_update" label="Редактировать" icon="pi pi-pencil" @click="openEdit(viewingTransfer)"/>
            </template>
        </Dialog>

        <ConfirmDialog/>
        <Toast/>
    </div>
</template>

<style scoped>
.ct-page { --ct-border: #e5ecf6; --ct-heading: #f3f6fc; --ct-group: #eef4ff; }

.ct-panel {
    border: 1px solid var(--ct-border);
    border-radius: 0.75rem;
    background: #fff;
    box-shadow: 0 2px 5px #16356c08;
}

.ct-tile {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    border-radius: 0.75rem;
    color: var(--ct-accent);
    background: var(--ct-tint);
}

.ct-tone-blue { --ct-accent: #2563eb; --ct-tint: #e3edff; --ct-card: #f1f6ff; --ct-edge: #dceaff; }
.ct-tone-green { --ct-accent: #16a34a; --ct-tint: #d7f5e3; --ct-card: #effbf4; --ct-edge: #d9f4e8; }
.ct-tone-red { --ct-accent: #dc2626; --ct-tint: #fde0e3; --ct-card: #fff2f3; --ct-edge: #ffe0e6; }
.ct-tone-purple { --ct-accent: #7c3aed; --ct-tint: #ebe3ff; --ct-card: #f6f2ff; --ct-edge: #e8e0ff; }

.ct-stat {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.1rem 1.25rem;
    border: 1px solid var(--ct-edge);
    border-radius: 0.75rem;
    background: var(--ct-card);
}

.ct-stat-value {
    font-size: clamp(1.15rem, 1.6vw, 1.5rem);
    font-weight: 800;
    letter-spacing: -0.01em;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}

.ct-label { font-size: 0.875rem; font-weight: 600; }
.ct-chip { border-radius: 0.6rem; font-size: 0.875rem; }

.ct-table { border-collapse: collapse; font-size: 0.8125rem; }
.ct-table th {
    padding: 0.75rem;
    background: var(--ct-heading);
    font-weight: 600;
    text-align: left;
    white-space: nowrap;
}
.ct-table th.text-right { text-align: right; }
.ct-table td { padding: 0.6rem 0.75rem; border-top: 1px solid var(--ct-border); vertical-align: middle; }
.ct-table .ct-group td { padding: 0.65rem 0.75rem; background: var(--ct-group); }
.ct-table tbody tr:not(.ct-group):hover { background: var(--ct-heading); }
.ct-deleted td { color: #94a3b8; text-decoration: line-through; }
.ct-deleted td:last-child, .ct-deleted td:first-child { text-decoration: none; }
.ct-note { max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ct-page-button { min-width: 2.25rem; justify-content: center; }
.ct-details dt { color: #64748b; }
.ct-page button:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }

/* `.dark` sits on <html>, so a plain ancestor selector keeps the scoped attribute on the element itself. */
.dark .ct-page { --ct-border: #334155; --ct-heading: #202d42; --ct-group: #1c2c47; }
.dark .ct-panel { background: #182235; }
.dark .ct-tone-blue { --ct-accent: #70aaff; --ct-tint: #1e3a5f; --ct-card: #172a45; --ct-edge: #1e3a5f; }
.dark .ct-tone-green { --ct-accent: #65df93; --ct-tint: #173c2a; --ct-card: #142c22; --ct-edge: #1d4a33; }
.dark .ct-tone-red { --ct-accent: #ff8794; --ct-tint: #4a1d24; --ct-card: #2f1a20; --ct-edge: #4a1d24; }
.dark .ct-tone-purple { --ct-accent: #bb94ff; --ct-tint: #33255a; --ct-card: #241d3d; --ct-edge: #33255a; }
.dark .ct-details dt { color: #94a3b8; }
</style>
