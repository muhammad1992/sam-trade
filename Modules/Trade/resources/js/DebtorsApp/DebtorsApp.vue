<script setup>
import {computed, ref, watch} from 'vue'
import Button from 'primevue/button'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import DatePicker from 'primevue/datepicker'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Toast from 'primevue/toast'
import {useToast} from 'primevue/usetoast'

const props = defineProps({wire: Object, mingleData: {type: Object, default: () => ({})}})
const toast = useToast()
const rows = props.mingleData.rows || []
const summary = props.mingleData.summary || {}
const search = ref('')
const currency = ref('all')
const group = ref('all')
const period = ref(null)
const sort = ref('uzs_balance')
const first = ref(0)
const exporting = ref(false)
const currencyOptions = [{label: 'Валюта: все', value: 'all'}, {label: 'UZS', value: 'uzs_balance'}, {label: 'USD', value: 'usd_balance'}]
const sortOptions = [{label: 'Сумма: UZS ↓', value: 'uzs_balance'}, {label: 'Сумма: USD ↓', value: 'usd_balance'}, {label: 'Клиент: А–Я', value: 'name'}]
const tabs = computed(() => [
    {value: 'all', label: 'Все', count: rows.length},
    {value: 'customers', label: 'Клиенты', count: summary.customers || 0},
    {value: 'orders', label: 'Без клиента', count: summary.orders || 0},
])
const number = value => new Intl.NumberFormat('ru-RU', {maximumFractionDigits: 2}).format(value || 0)
const date = value => value ? value.slice(0, 10).split('-').reverse().join('.') : '—'
const dateKey = value => value ? `${value.getFullYear()}-${String(value.getMonth() + 1).padStart(2, '0')}-${String(value.getDate()).padStart(2, '0')}` : null
const filteredRows = computed(() => {
    const query = search.value.trim().toLocaleLowerCase('ru')
    const start = dateKey(period.value?.[0])
    const end = dateKey(period.value?.[1])
    return rows.filter(row => {
        if (query && !row.name.toLocaleLowerCase('ru').includes(query)) return false
        if (currency.value !== 'all' && row[currency.value] <= 0) return false
        if (group.value === 'customers' && row.customer_id == null) return false
        if (group.value === 'orders' && row.customer_id != null) return false
        if (start && (!row.debt_date || row.debt_date < start)) return false
        if (end && (!row.debt_date || row.debt_date > end)) return false
        return true
    }).sort((a, b) => sort.value === 'name'
        ? a.name.localeCompare(b.name, 'ru')
        : b[sort.value] - a[sort.value] || a.name.localeCompare(b.name, 'ru'))
})
const totals = computed(() => filteredRows.value.reduce((total, row) => ({uzs: total.uzs + row.uzs_balance, usd: total.usd + row.usd_balance}), {uzs: 0, usd: 0}))
const hasFilters = computed(() => search.value || currency.value !== 'all' || group.value !== 'all' || period.value)
watch([search, currency, group, period, sort], () => { first.value = 0 })
function resetFilters() {
    search.value = ''
    currency.value = 'all'
    group.value = 'all'
    period.value = null
}
async function exportDebtors() {
    exporting.value = true
    try {
        await props.wire.exportDebtors(filteredRows.value.map(row => row.id))
    } catch {
        toast.add({severity: 'error', summary: 'Не удалось выгрузить Excel', detail: 'Попробуйте ещё раз.', life: 5000})
    } finally {
        exporting.value = false
    }
}
</script>

<template>
    <div class="debtors-page flex flex-col gap-6">
        <Toast />
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-col gap-1">
                <h1 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">Должники</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">Контроль и управление задолженностью клиентов</p>
            </div>
            <Button label="Экспорт в Excel" icon="pi pi-download" severity="success" size="small" :loading="exporting" :disabled="!filteredRows.length" @click="exportDebtors" />
        </header>

        <section aria-label="Сводка задолженности" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="summary-card summary-blue">
                <span class="summary-icon"><i class="pi pi-database" aria-hidden="true" /></span>
                <div class="flex min-w-0 flex-col gap-2">
                    <h2>Общая задолженность</h2>
                    <p class="summary-value">{{ number(summary.uzs) }} <span>UZS</span></p>
                    <p class="summary-value summary-usd"><span class="summary-conjunction">и</span> {{ number(summary.usd) }} <span class="summary-currency">USD</span></p>
                </div>
            </article>
            <article class="summary-card summary-purple">
                <span class="summary-icon"><i class="pi pi-users" aria-hidden="true" /></span>
                <div class="flex min-w-0 flex-col gap-2">
                    <h2>Количество должников</h2>
                    <p class="summary-value">{{ number(summary.customers) }} <span>клиентов</span></p>
                    <p class="summary-detail">С непогашенной задолженностью</p>
                </div>
            </article>
            <article class="summary-card summary-amber">
                <span class="summary-icon"><i class="pi pi-shopping-bag" aria-hidden="true" /></span>
                <div class="flex min-w-0 flex-col gap-2">
                    <h2>Заказы без клиента</h2>
                    <p class="summary-value">{{ number(summary.orders) }} <span>заказов</span></p>
                    <p class="summary-detail">С остатком к оплате</p>
                </div>
            </article>
            <article class="summary-card summary-green">
                <span class="summary-icon"><i class="pi pi-check-circle" aria-hidden="true" /></span>
                <div class="flex min-w-0 flex-col gap-2">
                    <h2>Получено за месяц</h2>
                    <p class="summary-value">{{ number(summary.paid_uzs) }} <span>UZS</span></p>
                    <p class="summary-value summary-usd"><span class="summary-conjunction">и</span> {{ number(summary.paid_usd) }} <span class="summary-currency">USD</span></p>
                </div>
            </article>
        </section>

        <div class="flex flex-wrap items-center gap-2" aria-label="Группы должников">
            <Button v-for="tab in tabs" :key="tab.value" :label="`${tab.label} (${tab.count})`" :severity="group === tab.value ? 'primary' : 'secondary'" :aria-pressed="group === tab.value" @click="group = tab.value" />
        </div>

        <section class="debtors-table overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900" aria-label="Список должников">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4 dark:border-slate-700">
                <IconField class="min-w-60 flex-1">
                    <InputIcon class="pi pi-search" />
                    <InputText v-model="search" placeholder="Поиск по клиенту..." aria-label="Поиск по клиенту" class="w-full" />
                </IconField>
                <Select v-model="currency" :options="currencyOptions" option-label="label" option-value="value" aria-label="Валюта" class="w-full sm:w-40" />
                <DatePicker v-model="period" selection-mode="range" date-format="dd.mm.yy" placeholder="Период долга" aria-label="Период долга" :manual-input="false" show-icon show-clear class="w-full sm:w-64" />
                <Select v-model="sort" :options="sortOptions" option-label="label" option-value="value" aria-label="Сортировка" class="w-full sm:w-48" />
                <Button v-if="hasFilters" icon="pi pi-filter-slash" severity="secondary" text aria-label="Сбросить фильтры" title="Сбросить фильтры" @click="resetFilters" />
            </div>

            <DataTable v-model:first="first" :value="filteredRows" data-key="id" paginator :rows="20" :rows-per-page-options="[10, 20, 50, 100]" size="small" striped-rows :table-style="{minWidth: '920px'}" paginator-template="CurrentPageReport PrevPageLink PageLinks NextPageLink RowsPerPageDropdown" current-page-report-template="Показано: {first}–{last} из {totalRecords}">
                <Column header="№" style="width: 3.5rem">
                    <template #body="{index}"><span class="text-slate-400">{{ first + index + 1 }}</span></template>
                    <template #footer>Итого:</template>
                </Column>
                <Column field="name" header="Клиент">
                    <template #body="{data}">
                        <div class="flex flex-col gap-1 py-1">
                            <a v-if="data.url" :href="data.url" class="font-medium text-slate-800 hover:text-blue-600 dark:text-slate-100">{{ data.name }}</a>
                            <span v-else class="font-medium">{{ data.name }}</span>
                            <span v-if="data.customer_id == null" class="text-xs text-amber-600 dark:text-amber-400">Заказ без клиента</span>
                        </div>
                    </template>
                </Column>
                <Column field="uzs_balance" header="Долг (UZS)" header-class="debt-amount" body-class="debt-amount" footer-class="debt-amount">
                    <template #body="{data}"><span :class="data.uzs_balance ? 'font-semibold' : 'text-slate-400'">{{ data.uzs_balance ? number(data.uzs_balance) : '—' }}</span></template>
                    <template #footer>{{ number(totals.uzs) }} UZS</template>
                </Column>
                <Column field="usd_balance" header="Долг (USD)" header-class="debt-amount" body-class="debt-amount" footer-class="debt-amount">
                    <template #body="{data}"><span :class="data.usd_balance ? 'font-semibold' : 'text-slate-400'">{{ data.usd_balance ? `${number(data.usd_balance)} $` : '—' }}</span></template>
                    <template #footer>{{ number(totals.usd) }} USD</template>
                </Column>
                <Column field="last_payment_date" header="Последняя оплата">
                    <template #body="{data}">{{ date(data.last_payment_date) }}</template>
                </Column>
                <Column field="debt_date" header="Дата долга">
                    <template #body="{data}"><span title="Дата последней записи о долге">{{ date(data.debt_date) }}</span></template>
                </Column>
                <Column header="Действия" style="width: 10rem">
                    <template #body="{data}">
                        <div class="flex items-center justify-end gap-1.5">
                            <Button v-if="data.url" as="a" :href="data.url" icon="pi pi-eye" severity="secondary" size="small" :aria-label="`Открыть: ${data.name}`" title="Просмотр" />
                            <Button v-if="data.payment_url" as="a" :href="data.payment_url" icon="pi pi-plus" label="Оплата" severity="secondary" size="small" />
                        </div>
                    </template>
                </Column>
                <template #empty>
                    <div class="flex flex-col items-center gap-3 py-14 text-slate-500">
                        <i class="pi pi-search text-3xl text-slate-300" aria-hidden="true" />
                        <p class="font-medium">Должники не найдены</p>
                        <p class="text-sm">{{ hasFilters ? 'Измените параметры поиска или сбросьте фильтры.' : 'Непогашенной задолженности пока нет.' }}</p>
                        <Button v-if="hasFilters" label="Сбросить фильтры" text @click="resetFilters" />
                    </div>
                </template>
            </DataTable>
        </section>
    </div>
</template>

<style scoped>
.debtors-page { --p-button-border-radius: .5rem; --p-inputtext-border-radius: .5rem; --p-select-border-radius: .5rem; }
.summary-card { display: flex; align-items: flex-start; gap: .9rem; padding: 1.15rem; background: #ffffff; border: 1px solid #cbd5e1; border-radius: .8rem; box-shadow: 0 1px 3px rgb(15 23 42 / 6%), 0 4px 12px rgb(15 23 42 / 4%); }
.summary-card h2 { font-size: .75rem; font-weight: 500; color: #475569; }
.summary-icon { display: grid; place-items: center; flex-shrink: 0; width: 3.25rem; height: 3.25rem; border-radius: .7rem; font-size: 1.8rem; }
.summary-value { color: #0f172a; font-size: 1.25rem; font-weight: 750; font-variant-numeric: tabular-nums; line-height: 1.3; }
.summary-value span { font-size: .75rem; font-weight: 600; }
.summary-usd { font-size: 1.125rem; font-weight: 650; color: #334155; }
.summary-value .summary-conjunction { font-size: 1rem; font-weight: 400; color: #94a3b8; }
.summary-usd .summary-currency { font-size: .8125rem; color: #64748b; }
.summary-detail { font-size: .75rem; color: #64748b; }
.summary-blue { background: linear-gradient(120deg, #f8fbff, #edf4ff); }
.summary-blue .summary-icon { color: #2563eb; background: #dbeafe; }
.summary-purple { background: linear-gradient(120deg, #fdfcff, #f5f1ff); }
.summary-purple .summary-icon { color: #7c3aed; background: #ede3ff; }
.summary-amber { background: linear-gradient(120deg, #fffdf8, #fffaed); }
.summary-amber .summary-icon { color: #d97706; background: #fef3c7; }
.summary-green { background: linear-gradient(120deg, #f6fdfa, #eafbf3); }
.summary-green .summary-icon { color: #16a34a; background: #d3f5e1; }
.debtors-table :deep(.p-datatable-thead > tr > th) { background: #f1f4f9; color: #475569; padding: .8rem .9rem; font-size: .75rem; font-weight: 600; border: 0; white-space: nowrap; }
.debtors-table :deep(.p-datatable-tbody > tr > td) { padding: .55rem .9rem; border-color: #eef1f6; font-size: .8rem; }
.debtors-table :deep(.p-datatable-tfoot > tr > td) { padding: 1rem .9rem; background: #f8faff; border-color: #e8edf5; font-size: .8rem; font-weight: 700; white-space: nowrap; }
.debtors-table :deep(.debt-amount) { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
.debtors-table :deep(.debt-amount .p-datatable-column-header-content) { justify-content: flex-end; }
.debtors-table :deep(.p-paginator) { justify-content: flex-end; padding: .7rem 1rem; gap: .35rem; font-size: .75rem; }
.debtors-table :deep(.p-paginator-page), .debtors-table :deep(.p-paginator-prev), .debtors-table :deep(.p-paginator-next) { border-radius: .45rem; min-width: 2rem; height: 2rem; }
.debtors-table :deep(.p-paginator-page-selected) { color: var(--p-primary-contrast-color); background: var(--p-primary-color); }
.debtors-table :deep(.p-button-sm) { font-size: .75rem; padding: .3rem .5rem; }
.dark .summary-card { background: #1e293b; border-color: #475569; box-shadow: 0 1px 3px rgb(0 0 0 / 18%), 0 4px 12px rgb(0 0 0 / 12%); }
.dark .summary-card h2, .dark .summary-detail { color: #94a3b8; }
.dark .summary-value { color: #f1f5f9; }
.dark .summary-usd { color: #cbd5e1; }
.dark .summary-usd .summary-currency { color: #94a3b8; }
.dark .debtors-table :deep(.p-datatable-thead > tr > th), .dark .debtors-table :deep(.p-datatable-tfoot > tr > td) { background: #1e293b; color: #cbd5e1; border-color: #334155; }
.dark .debtors-table :deep(.p-datatable-tbody > tr > td) { border-color: #283548; }
</style>
