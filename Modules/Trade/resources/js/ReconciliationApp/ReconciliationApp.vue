<script setup>
import {computed, ref, watch} from 'vue'
import Button from 'primevue/button'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import DatePicker from 'primevue/datepicker'
import Select from 'primevue/select'
import Tag from 'primevue/tag'
import Toast from 'primevue/toast'
import {useToast} from 'primevue/usetoast'

const props = defineProps({wire: Object, mingleData: {type: Object, default: () => ({})}})
const toast = useToast()
const customers = props.mingleData.customers || []
const customerId = ref(null)
const parseDate = value => value ? new Date(`${value}T00:00:00`) : null
const period = ref([parseDate(props.mingleData.start), parseDate(props.mingleData.end)])
const report = ref(null)
const activeTab = ref('all')
const busy = ref(null)
const error = ref('')
const dateKey = value => value instanceof Date && !Number.isNaN(value.getTime()) ? `${value.getFullYear()}-${String(value.getMonth() + 1).padStart(2, '0')}-${String(value.getDate()).padStart(2, '0')}` : null
const number = value => new Intl.NumberFormat('ru-RU', {maximumFractionDigits: 2}).format(value ?? 0)
const date = value => value?.split('-').reverse().join('.') || '—'
const currencyLabel = code => code?.toUpperCase() === 'USD' ? '$' : code?.toUpperCase() || ''
const customerInns = computed(() => (report.value?.customer.inn || []).map(value => value.trim()).filter(Boolean))
const filters = computed(() => ({customer_id: customerId.value, start: dateKey(period.value?.[0]), end: dateKey(period.value?.[1])}))
const canGenerate = computed(() => filters.value.customer_id && filters.value.start && filters.value.end && filters.value.start <= filters.value.end)
const tabs = computed(() => [
    {value: 'all', label: 'Сверка (все операции)'},
    {value: 'order', label: `Продажи (${report.value?.rows.filter(row => row.kind === 'order').length || 0})`},
    {value: 'payment', label: `Оплаты (${report.value?.rows.filter(row => row.kind === 'payment').length || 0})`},
])
const filteredRows = computed(() => (report.value?.rows || []).filter(row => activeTab.value === 'all' || row.kind === activeTab.value))
const totals = computed(() => (report.value?.summaries || []).map(summary => {
    const amounts = filteredRows.value.filter(row => row.currency_id === summary.currency.id).reduce((total, row) => {
        const cents = Math.round((row.amount || 0) * 100)
        if (row.kind === 'order') total.sales += cents
        if (row.kind === 'payment') total.payments -= cents
        return total
    }, {sales: 0, payments: 0})
    return {currency: summary.currency, ...amounts}
}))
const severity = kind => ({order: 'success', payment: 'info', opening: 'secondary', change: 'warn'}[kind] || 'secondary')
const icon = kind => ({order: 'pi pi-shopping-cart', payment: 'pi pi-credit-card', opening: 'pi pi-database', change: 'pi pi-replay'}[kind] || 'pi pi-pencil')
watch([customerId, period], () => {
    report.value = null
    error.value = ''
    activeTab.value = 'all'
}, {deep: true})

async function generate() {
    if (!canGenerate.value || busy.value) return
    busy.value = 'generate'
    error.value = ''
    report.value = null
    try {
        report.value = await props.wire.generate({...filters.value})
        activeTab.value = 'all'
    } catch {
        error.value = 'Не удалось сформировать акт сверки. Проверьте параметры и повторите попытку.'
    } finally {
        busy.value = null
    }
}

async function exportReport(format) {
    if (!report.value || busy.value) return
    busy.value = format
    let printWindow
    try {
        if (format === 'print') {
            printWindow = window.open('', '_blank')
            if (!printWindow) throw new Error('Разрешите всплывающие окна для печати.')
            printWindow.opener = null
        }
        const applied = {customer_id: report.value.customer.id, start: report.value.start, end: report.value.end}
        if (format === 'print') {
            const html = await props.wire.printReport(applied)
            printWindow.document.write(html)
            printWindow.document.close()
            printWindow.focus()
            printWindow.print()
        } else {
            await props.wire.exportExcel(applied)
        }
    } catch (exception) {
        printWindow?.close()
        toast.add({severity: 'error', summary: 'Не удалось подготовить документ', detail: exception?.message || 'Попробуйте ещё раз.', life: 5000})
    } finally {
        busy.value = null
    }
}
</script>

<template>
    <div class="reconciliation-page flex flex-col gap-6" :aria-busy="!!busy">
        <Toast />
        <header class="flex flex-col gap-2">
            <p class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400"><span>Финансы</span><i class="pi pi-angle-right text-xs" aria-hidden="true" /><span>Акт сверки</span></p>
            <h1 class="flex items-center gap-3 text-2xl font-bold tracking-tight text-slate-900 dark:text-white"><i class="pi pi-file text-2xl text-blue-500" aria-hidden="true" />Акт сверки взаиморасчётов</h1>
        </header>

        <div class="flex flex-wrap items-end justify-between gap-4">
            <form class="flex flex-wrap items-end gap-3" @submit.prevent="generate">
                <div class="flex flex-col gap-2">
                    <label for="reconciliation-customer" class="filter-label">Клиент</label>
                    <Select v-model="customerId" input-id="reconciliation-customer" :options="customers" option-label="name" option-value="id" filter reset-filter-on-hide placeholder="Выберите клиента" empty-message="Клиенты не найдены" empty-filter-message="Клиенты не найдены" :disabled="!!busy" class="w-64 max-w-full" />
                </div>
                <div class="flex flex-col gap-2">
                    <label for="reconciliation-period" class="filter-label">Период</label>
                    <DatePicker v-model="period" input-id="reconciliation-period" selection-mode="range" date-format="dd.mm.yy" :manual-input="false" show-icon :disabled="!!busy" class="w-64 max-w-full" />
                </div>
                <Button type="submit" label="Сформировать" :loading="busy === 'generate'" :disabled="!canGenerate || !!busy" />
            </form>
            <div class="flex flex-wrap gap-2" aria-label="Экспорт акта сверки">
                <Button label="Печать" icon="pi pi-print" severity="secondary" :disabled="!report || !!busy" :loading="busy === 'print'" @click="exportReport('print')" />
                <Button label="Excel" icon="pi pi-file-excel" severity="secondary" :disabled="!report || !!busy" :loading="busy === 'excel'" @click="exportReport('excel')" />
            </div>
        </div>

        <p v-if="error" role="alert" class="rounded-lg bg-red-50 p-4 text-sm text-red-700 dark:bg-red-950/40 dark:text-red-300">{{ error }}</p>

        <template v-if="report">
            <section class="overview-grid rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800/60" aria-label="Сводка взаиморасчётов">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="metric-icon bg-blue-50 text-blue-500 dark:bg-blue-500/10"><i class="pi pi-building" aria-hidden="true" /></span>
                    <div class="flex min-w-0 flex-col gap-1">
                        <h2 class="font-semibold text-slate-900 dark:text-white">{{ report.customer.name }}</h2>
                        <p v-if="customerInns.length" class="text-xs break-words text-slate-500 dark:text-slate-400">ИНН: {{ customerInns.join(', ') }}</p>
                        <p v-if="report.customer.address?.trim()" class="text-xs break-words text-slate-500 dark:text-slate-400">Адрес: {{ report.customer.address }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ date(report.start) }} — {{ date(report.end) }}</p>
                    </div>
                </div>
                <div class="metric">
                    <span class="metric-icon bg-emerald-50 text-emerald-500 dark:bg-emerald-500/10"><i class="pi pi-shopping-cart" aria-hidden="true" /></span>
                    <div><p class="metric-label">Продажи</p><p v-for="summary in report.summaries" :key="summary.currency.id" class="metric-value">{{ number(summary.sales) }} <small>{{ currencyLabel(summary.currency.code) }}</small></p><p v-if="!report.summaries.length" class="metric-value">—</p></div>
                </div>
                <div class="metric">
                    <span class="metric-icon bg-blue-50 text-blue-500 dark:bg-blue-500/10"><i class="pi pi-credit-card" aria-hidden="true" /></span>
                    <div><p class="metric-label">Оплаты</p><p v-for="summary in report.summaries" :key="summary.currency.id" class="metric-value">{{ number(summary.payments) }} <small>{{ currencyLabel(summary.currency.code) }}</small></p><p v-if="!report.summaries.length" class="metric-value">—</p></div>
                </div>
                <div class="metric rounded-lg bg-blue-50 p-3 dark:bg-blue-500/10">
                    <span class="metric-icon text-blue-500"><i class="pi pi-database" aria-hidden="true" /></span>
                    <div><p class="metric-label">Сальдо</p><p v-for="summary in report.summaries" :key="summary.currency.id" class="metric-value">{{ number(summary.closing) }} <small>{{ currencyLabel(summary.currency.code) }}</small></p><p v-if="!report.summaries.length" class="metric-value">—</p></div>
                </div>
            </section>

            <div class="flex flex-wrap gap-2" aria-label="Операции">
                <Button v-for="tab in tabs" :key="tab.value" :label="tab.label" :severity="activeTab === tab.value ? 'primary' : 'secondary'" :aria-pressed="activeTab === tab.value" @click="activeTab = tab.value" />
            </div>

            <section class="reconciliation-table overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900" aria-label="История взаиморасчётов">
                <DataTable :value="filteredRows" data-key="id" size="small" striped-rows :table-style="{minWidth: '900px'}">
                    <Column header="№" style="width: 3rem"><template #body="{index}">{{ index + 1 }}</template></Column>
                    <Column field="date" header="Дата"><template #body="{data}"><span class="whitespace-nowrap">{{ date(data.date) }}</span></template></Column>
                    <Column field="label" header="Тип операции"><template #body="{data}"><Tag :value="data.label" :severity="severity(data.kind)" :icon="icon(data.kind)" class="whitespace-nowrap" /></template></Column>
                    <Column field="document" header="Документ" />
                    <Column field="description" header="Описание" body-class="whitespace-pre-line" />
                    <Column header="Валюта"><template #body="{data}">{{ currencyLabel(data.currency_code) }}</template></Column>
                    <Column header="Сумма" header-class="amount" body-class="amount">
                        <template #body="{data}"><span :class="{'text-red-500': data.amount < 0, 'font-semibold': data.amount !== null}">{{ data.amount === null ? '—' : number(data.amount) }}</span></template>
                    </Column>
                    <Column header="Баланс" header-class="amount" body-class="amount"><template #body="{data}"><strong>{{ number(data.balance) }}</strong></template></Column>
                    <template #empty><div class="py-10 text-center text-slate-500">За выбранный период операций нет.</div></template>
                </DataTable>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4 text-sm dark:border-slate-700 dark:bg-slate-800/60">
                    <strong>{{ activeTab === 'all' ? 'Итого за период:' : 'Итого по выбранным операциям:' }}</strong>
                    <dl class="grid grid-cols-[auto_1fr] items-baseline gap-x-4 gap-y-2 text-xs" aria-label="Итоги по операциям">
                        <dt>Сумма продаж:</dt>
                        <dd class="flex flex-wrap gap-x-5 gap-y-1 font-semibold text-emerald-600 tabular-nums dark:text-emerald-400">
                            <span v-for="total in totals" :key="total.currency.id" class="whitespace-nowrap">{{ number(total.sales / 100) }} {{ currencyLabel(total.currency.code) }}</span>
                        </dd>
                        <dt>Сумма оплат:</dt>
                        <dd class="flex flex-wrap gap-x-5 gap-y-1 font-semibold text-red-500 tabular-nums">
                            <span v-for="total in totals" :key="total.currency.id" class="whitespace-nowrap">{{ number(total.payments / 100) }} {{ currencyLabel(total.currency.code) }}</span>
                        </dd>
                    </dl>
                </div>
            </section>

            <section v-if="report.summaries.length" class="grid gap-6 rounded-xl border border-blue-200 bg-blue-50/60 p-5 dark:border-blue-900 dark:bg-slate-800/80 lg:grid-cols-2" aria-label="Сальдо на конец периода">
                <div class="flex items-center gap-4">
                    <span class="metric-icon bg-blue-100 text-blue-500 dark:bg-blue-500/10"><i class="pi pi-database" aria-hidden="true" /></span>
                    <div class="flex flex-col gap-2"><p class="text-sm">Сальдо на {{ date(report.end) }}:</p><p v-for="summary in report.summaries" :key="summary.currency.id" class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ number(summary.closing) }} <small class="text-base">{{ currencyLabel(summary.currency.code) }}</small></p></div>
                </div>
                <dl class="flex flex-col divide-y divide-slate-200 text-sm dark:divide-slate-600">
                    <div class="balance-line"><dt>Задолженность клиента перед нами:</dt><dd class="flex flex-col gap-1 text-right"><span v-for="summary in report.summaries" :key="summary.currency.id">{{ number(summary.customer_debt) }} {{ currencyLabel(summary.currency.code) }}</span></dd></div>
                    <div class="balance-line"><dt>Наша задолженность перед клиентом:</dt><dd class="flex flex-col gap-1 text-right"><span v-for="summary in report.summaries" :key="summary.currency.id">{{ number(summary.our_debt) }} {{ currencyLabel(summary.currency.code) }}</span></dd></div>
                    <div class="balance-line font-bold"><dt>Итого к оплате:</dt><dd class="flex flex-col gap-1 text-right"><span v-for="summary in report.summaries" :key="summary.currency.id">{{ number(summary.customer_debt) }} {{ currencyLabel(summary.currency.code) }}</span></dd></div>
                </dl>
            </section>
        </template>
        <section v-else-if="!error" class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-slate-300 px-5 py-20 text-center dark:border-slate-700" aria-live="polite">
            <span class="metric-icon bg-blue-50 text-blue-500 dark:bg-blue-500/10"><i :class="busy === 'generate' ? 'pi pi-spin pi-spinner' : 'pi pi-file'" aria-hidden="true" /></span>
            <h2 class="font-semibold text-slate-800 dark:text-slate-200">{{ busy === 'generate' ? 'Формируем акт сверки…' : 'Сверка взаиморасчётов с клиентом' }}</h2>
            <p class="max-w-md text-sm text-slate-500 dark:text-slate-400">Выберите клиента и период, затем нажмите «Сформировать».</p>
        </section>
    </div>
</template>

<style scoped>
.reconciliation-page { --p-button-border-radius: .5rem; --p-inputtext-border-radius: .5rem; --p-select-border-radius: .5rem; }
.filter-label, .metric-label { font-size: .75rem; color: #64748b; }
.overview-grid { display: grid; grid-template-columns: minmax(0, 1.6fr) repeat(3, minmax(0, 1fr)); align-items: center; gap: 1.5rem; }
.metric { display: flex; align-items: center; gap: .75rem; min-width: 0; }
.metric-icon { display: grid; place-items: center; width: 2.75rem; height: 2.75rem; flex-shrink: 0; border-radius: .6rem; font-size: 1.5rem; }
.overview-grid .metric-icon { width: 4rem; height: 4rem; }
.overview-grid .metric-icon > .pi { font-size: 2.5rem; }
.metric-value { padding-top: .35rem; font-weight: 700; font-size: 1rem; font-variant-numeric: tabular-nums; }
.metric-value small { font-size: .7rem; font-weight: 500; }
.balance-line { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .5rem 1rem; padding: .45rem 0; }
.balance-line dd { font-weight: 700; font-variant-numeric: tabular-nums; }
.reconciliation-table :deep(.p-datatable-thead > tr > th) { background: #f1f5f9; color: #475569; padding: .85rem 1rem; border: 0; font-size: .75rem; white-space: nowrap; }
.reconciliation-table :deep(.p-datatable-tbody > tr > td) { padding: .8rem 1rem; border-color: #eef1f6; font-size: .8rem; }
.reconciliation-table :deep(.amount) { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
.reconciliation-table :deep(.amount .p-datatable-column-header-content) { justify-content: flex-end; }
.dark .filter-label, .dark .metric-label { color: #94a3b8; }
.dark .reconciliation-table :deep(.p-datatable-thead > tr > th) { background: #1e293b; color: #cbd5e1; }
.dark .reconciliation-table :deep(.p-datatable-tbody > tr > td) { border-color: #283548; }
@media (max-width: 1280px) { .overview-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 640px) { .overview-grid { grid-template-columns: minmax(0, 1fr); gap: 1rem; } }
</style>
