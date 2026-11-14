<script setup>
import {computed, reactive, ref, watch} from 'vue'
import Button from 'primevue/button'
import Checkbox from 'primevue/checkbox'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Menu from 'primevue/menu'
import Popover from 'primevue/popover'
import Select from 'primevue/select'
import Toast from 'primevue/toast'
import ToggleSwitch from 'primevue/toggleswitch'
import {useToast} from 'primevue/usetoast'
import PageHeader from '@/js/shared/listPage/PageHeader.vue'
import StatCard from '@/js/shared/listPage/StatCard.vue'
import TableFooter from '@/js/shared/listPage/TableFooter.vue'
import {mountPageAction, onRecordsChanged, usePagination} from '@/js/shared/listPage/composables.js'
import {formatNumber, toDateKey} from '@/js/shared/listPage/format.js'
import {printableTableHtml, printHtml} from '../shared/printTable.js'
import PaymentFormDialog from '../PaymentsApp/PaymentFormDialog.vue'
import CustomerFormDialog from './CustomerFormDialog.vue'
import {
    customerCounts, CUSTOMER_GROUPS, formatPhone, matchesCustomerFilters, matchesSearch, OPTIONAL_COLUMNS, phoneHref, STATUS_OPTIONS,
} from './customers.js'

const COLUMNS_STORAGE_KEY = 'trade.customers.columns'

const props = defineProps({wire: Object, mingleData: {type: Object, default: () => ({})}})
const toast = useToast()
const {
    cashboxes = [], cashbox_categories: cashboxCategories = [], currencies = [], base_currency_id: baseCurrencyId = 1, can = {},
} = props.mingleData
const today = props.mingleData.today ?? toDateKey(new Date())
const monthStart = props.mingleData.month_start ?? `${today.slice(0, 7)}-01`

const rows = ref(props.mingleData.rows ?? [])
const loading = ref(false)
const filters = reactive({group: 'all', status: 'all'})
const search = ref('')
const sortField = ref(null)
const sortOrder = ref(1)
const selection = ref([])
const exporting = ref(false)
const toggling = ref(new Set())
const formVisible = ref(false)
const editedCustomer = ref(null)
const paymentVisible = ref(false)
const paymentCustomerId = ref(null)
const columnsPopover = ref()
const moreMenu = ref()
const visibleColumns = ref(loadVisibleColumns())

const counts = computed(() => customerCounts(rows.value, monthStart))
const groupOptions = computed(() => CUSTOMER_GROUPS.map(group => ({
    ...group,
    count: {all: counts.value.total, debtors: counts.value.debtors, new: counts.value.new}[group.value],
})))
const filteredRows = computed(() => {
    const result = rows.value.filter(row => matchesCustomerFilters(row, filters, monthStart) && matchesSearch(row, search.value))
    if (!sortField.value) {
        return result
    }

    return [...result].sort((a, b) => {
        const compared = sortField.value === 'status'
            ? Number(a.status) - Number(b.status)
            : String(a[sortField.value] ?? '').localeCompare(String(b[sortField.value] ?? ''), 'ru')

        return compared * sortOrder.value || a.name.localeCompare(b.name, 'ru')
    })
})
const {first, pageSize, pagedRows} = usePagination(filteredRows, 10)
const customerOptions = computed(() => rows.value.map(({id, name}) => ({id, name})))

const cards = computed(() => [
    {
        label: 'Всего клиентов', value: formatNumber(counts.value.total), icon: 'pi-users', tone: 'blue',
        trend: counts.value.new || null, trendUnit: '', trendTitle: 'Новых клиентов в этом месяце',
    },
    {label: 'Активные', value: formatNumber(counts.value.active), icon: 'pi-check-circle', tone: 'green'},
    {label: 'Архив', value: formatNumber(counts.value.archived), icon: 'pi-inbox', tone: 'amber'},
    {label: 'С долгом', value: formatNumber(counts.value.debtors), icon: 'pi-exclamation-circle', tone: 'red'},
])
const canReset = computed(() => filters.group !== 'all' || filters.status !== 'all' || search.value.trim() !== '' || sortField.value !== null)
const deletableIds = computed(() => selection.value.filter(row => row.can_delete).map(row => row.id))
const tableMinWidth = computed(() => `${760 + visibleColumns.value.length * 130}px`)
const moreItems = computed(() => [
    {label: 'Печать', icon: 'pi pi-print', disabled: !filteredRows.value.length, command: printRows},
    {label: 'Обновить', icon: 'pi pi-refresh', command: loadRows},
    {label: 'Сбросить фильтры', icon: 'pi pi-filter-slash', disabled: !canReset.value, command: resetFilters},
])

const isVisible = key => visibleColumns.value.includes(key)
const groupOf = value => CUSTOMER_GROUPS.find(group => group.value === value)
const statusLabel = value => STATUS_OPTIONS.find(option => option.value === value)?.label

function loadVisibleColumns() {
    const defaults = OPTIONAL_COLUMNS.filter(column => column.visible).map(column => column.key)
    try {
        const stored = JSON.parse(window.localStorage.getItem(COLUMNS_STORAGE_KEY) ?? 'null')
        return Array.isArray(stored) ? stored.filter(key => OPTIONAL_COLUMNS.some(column => column.key === key)) : defaults
    } catch {
        return defaults
    }
}

function setColumnVisible(key, visible) {
    visibleColumns.value = OPTIONAL_COLUMNS.map(column => column.key)
        .filter(columnKey => columnKey === key ? visible : visibleColumns.value.includes(columnKey))
    try {
        window.localStorage.setItem(COLUMNS_STORAGE_KEY, JSON.stringify(visibleColumns.value))
    } catch {
        // The choice then lasts until the page is reloaded.
    }
}

async function loadRows() {
    loading.value = true
    try {
        rows.value = await props.wire.loadRows() ?? []
        selection.value = []
    } catch (error) {
        console.error('Unable to load customers:', error)
        toast.add({severity: 'error', summary: 'Не удалось обновить клиентов', detail: 'Попробуйте ещё раз.', life: 5000})
    } finally {
        loading.value = false
    }
}

function resetFilters() {
    Object.assign(filters, {group: 'all', status: 'all'})
    search.value = ''
    sortField.value = null
    sortOrder.value = 1
}

function onSort(event) {
    sortField.value = event.sortField
    sortOrder.value = event.sortOrder || 1
}

function openCreate() {
    editedCustomer.value = null
    formVisible.value = true
}

function openEdit(row) {
    editedCustomer.value = row
    formVisible.value = true
}

function openPayment(row) {
    paymentCustomerId.value = row.id
    paymentVisible.value = true
}

function onSaved(message) {
    toast.add({severity: 'success', summary: message, life: 3000})

    return loadRows()
}

async function toggleStatus(row, status) {
    const previous = row.status
    row.status = status
    toggling.value = new Set([...toggling.value, row.id])
    try {
        row.status = await props.wire.toggleStatus(row.id, status)
    } catch (error) {
        console.error('Unable to change the customer status:', error)
        row.status = previous
        toast.add({severity: 'error', summary: 'Не удалось изменить статус', detail: row.name, life: 5000})
    } finally {
        toggling.value = new Set([...toggling.value].filter(id => id !== row.id))
    }
}

async function exportRows(ids) {
    exporting.value = true
    try {
        await props.wire.exportCustomers(ids)
    } catch (error) {
        console.error('Unable to export customers:', error)
        toast.add({severity: 'error', summary: 'Не удалось выгрузить Excel', detail: 'Попробуйте ещё раз.', life: 5000})
    } finally {
        exporting.value = false
    }
}

function printRows() {
    const printed = printHtml(printableTableHtml({
        title: 'Клиенты',
        subtitle: `${groupOf(filters.group).label} · Статус: ${statusLabel(filters.status)} · ${formatNumber(filteredRows.value.length)} клиентов`,
        headings: ['№', 'Наименование / Имя', 'Телефон', 'ИНН', 'Адрес', 'Заметка', 'Статус'],
        rows: filteredRows.value.map((row, index) => [
            index + 1, row.name, formatPhone(row.phone), row.inn.join(', ') || null, row.address, row.note, row.status ? 'Активный' : 'В архиве',
        ]),
    }))
    if (!printed) {
        toast.add({severity: 'warn', summary: 'Разрешите всплывающие окна для печати', life: 4000})
    }
}

watch([() => ({...filters}), search], () => {
    selection.value = []
}, {deep: true})
onRecordsChanged(loadRows)
</script>

<template>
    <div class="lp-page flex min-w-0 flex-col gap-4" :aria-busy="loading">
        <Toast />
        <PageHeader title="Клиенты" subtitle="Управление клиентами, их данными и условиями работы" icon="pi-users">
            <template #actions>
                <Button v-if="can.create" label="Создать клиента" icon="pi pi-plus" @click="openCreate" />
            </template>
        </PageHeader>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Сводка клиентов">
            <StatCard v-for="card in cards" :key="card.label" v-bind="card" />
        </section>

        <section class="lp-card lp-table-card" aria-label="Список клиентов">
            <div class="cl-toolbar">
                <Select v-model="filters.group" :options="groupOptions" option-label="label" option-value="value" aria-label="Группа клиентов" class="cl-select">
                    <template #value="{value}">
                        <span class="inline-flex items-center gap-2"><i :class="['pi', groupOf(value).icon, 'cl-muted']" aria-hidden="true" />{{ groupOf(value).label }}</span>
                    </template>
                    <template #option="{option}">
                        <span class="flex w-full items-center justify-between gap-3">
                            <span class="inline-flex items-center gap-2"><i :class="['pi', option.icon, 'cl-muted']" aria-hidden="true" />{{ option.label }}</span>
                            <span class="lp-badge lp-badge-neutral">{{ formatNumber(option.count) }}</span>
                        </span>
                    </template>
                </Select>
                <Select v-model="filters.status" :options="STATUS_OPTIONS" option-label="label" option-value="value" aria-label="Статус клиента" class="cl-select">
                    <template #value="{value}">
                        <span><span class="cl-muted">Статус:</span> {{ statusLabel(value) }}</span>
                    </template>
                </Select>
                <div class="ml-auto flex flex-wrap items-center gap-2">
                    <IconField class="w-full sm:w-80">
                        <InputIcon class="pi pi-search" />
                        <InputText v-model="search" placeholder="Поиск по имени, телефону, ИНН..." aria-label="Поиск клиента" fluid />
                    </IconField>
                    <button type="button" class="lp-icon-button lp-icon-button-boxed cl-tool" aria-label="Колонки" aria-haspopup="true" v-tooltip.top="'Колонки'" @click="event => columnsPopover.toggle(event)">
                        <i class="pi pi-list" aria-hidden="true" />
                    </button>
                    <button type="button" class="lp-icon-button lp-icon-button-boxed cl-tool cl-tool-excel" aria-label="Экспорт в Excel" v-tooltip.top="'Экспорт в Excel'"
                            :disabled="exporting || !filteredRows.length" @click="exportRows(filteredRows.map(row => row.id))">
                        <i :class="['pi', exporting ? 'pi-spin pi-spinner' : 'pi-file-excel']" aria-hidden="true" />
                    </button>
                    <button type="button" class="lp-icon-button lp-icon-button-boxed cl-tool" aria-label="Ещё" aria-haspopup="true" v-tooltip.top="'Ещё'" @click="event => moreMenu.toggle(event)">
                        <i class="pi pi-ellipsis-h" aria-hidden="true" />
                    </button>
                </div>
            </div>

            <Popover ref="columnsPopover">
                <fieldset class="flex flex-col gap-2.5">
                    <legend class="mb-2 text-sm font-semibold">Показывать колонки</legend>
                    <label v-for="column in OPTIONAL_COLUMNS" :key="column.key" class="inline-flex cursor-pointer items-center gap-2 text-sm">
                        <Checkbox :model-value="isVisible(column.key)" binary @update:model-value="value => setColumnVisible(column.key, value)" />
                        {{ column.label }}
                    </label>
                </fieldset>
            </Popover>
            <Menu ref="moreMenu" :model="moreItems" popup />

            <div v-if="selection.length" class="lp-bulk">
                <span class="font-semibold">Выбрано: {{ selection.length }}</span>
                <Button label="Экспорт" icon="pi pi-file-excel" size="small" severity="secondary" :loading="exporting" @click="exportRows(selection.map(row => row.id))" />
                <Button v-if="can.delete_any && deletableIds.length" :label="`Удалить (${deletableIds.length})`" icon="pi pi-trash" size="small" severity="danger" outlined
                        @click="mountPageAction(wire, 'deleteSelected', {ids: deletableIds})" />
                <Button label="Снять выбор" size="small" text @click="selection = []" />
            </div>

            <DataTable
                v-model:selection="selection"
                :value="pagedRows"
                data-key="id"
                lazy
                :sort-field="sortField"
                :sort-order="sortOrder"
                removable-sort
                :loading="loading"
                size="small"
                class="lp-table"
                :table-style="{minWidth: tableMinWidth}"
                @sort="onSort"
            >
                <Column selection-mode="multiple" style="width: 2.75rem" />
                <Column header="№" style="width: 3.5rem">
                    <template #body="{index}"><span class="font-semibold">{{ first + index + 1 }}</span></template>
                </Column>
                <Column field="name" header="Наименование / Имя" sortable style="min-width: 14rem">
                    <template #body="{data}">
                        <span class="inline-flex items-center gap-2.5">
                            <i class="pi pi-user text-blue-600 dark:text-blue-300" aria-hidden="true" />
                            <a v-if="data.view_url" :href="data.view_url" class="font-semibold hover:text-blue-600 dark:hover:text-blue-300">{{ data.name }}</a>
                            <span v-else class="font-semibold">{{ data.name }}</span>
                        </span>
                    </template>
                </Column>
                <Column v-if="isVisible('phone')" header="Телефон" style="min-width: 10rem">
                    <template #body="{data}">
                        <a v-if="data.phone" :href="phoneHref(data.phone)" class="inline-flex items-center gap-2 whitespace-nowrap hover:text-blue-600 dark:hover:text-blue-300">
                            <i class="pi pi-phone cl-muted" aria-hidden="true" />{{ formatPhone(data.phone) }}
                        </a>
                        <span v-else class="cl-muted">—</span>
                    </template>
                </Column>
                <Column v-if="isVisible('email')" header="Email">
                    <template #body="{data}">
                        <a v-if="data.email" :href="`mailto:${data.email}`" class="lp-note hover:text-blue-600">{{ data.email }}</a>
                        <span v-else class="cl-muted">—</span>
                    </template>
                </Column>
                <Column v-if="isVisible('inn')" header="ИНН">
                    <template #body="{data}">
                        <span v-if="data.inn.length" class="inline-flex items-center gap-1.5 whitespace-nowrap" :title="data.inn.join(', ')">
                            {{ data.inn[0] }}<span v-if="data.inn.length > 1" class="lp-badge lp-badge-neutral">+{{ data.inn.length - 1 }}</span>
                        </span>
                        <span v-else class="cl-muted">—</span>
                    </template>
                </Column>
                <Column v-if="isVisible('address')" header="Адрес">
                    <template #body="{data}">
                        <span v-if="data.address" class="inline-flex max-w-56 items-center gap-1.5" :title="data.address">
                            <i class="pi pi-map-marker cl-muted" aria-hidden="true" /><span class="lp-note">{{ data.address }}</span>
                        </span>
                        <span v-else class="cl-muted">—</span>
                    </template>
                </Column>
                <Column v-if="isVisible('note')" header="Заметка">
                    <template #body="{data}"><span class="lp-note" :title="data.note || undefined">{{ data.note || '—' }}</span></template>
                </Column>
                <Column field="status" header="Статус" sortable style="width: 11rem">
                    <template #body="{data}">
                        <span class="inline-flex items-center gap-3">
                            <ToggleSwitch :model-value="data.status" :disabled="!data.can_update || toggling.has(data.id)" :aria-label="`Активен: ${data.name}`"
                                          @update:model-value="value => toggleStatus(data, value)" />
                            <span class="lp-badge" :class="data.status ? 'lp-badge-success' : 'lp-badge-neutral'">{{ data.status ? 'Активный' : 'В архиве' }}</span>
                        </span>
                    </template>
                </Column>
                <Column header="Действия" header-class="lp-actions" style="width: 19rem">
                    <template #body="{data}">
                        <div class="flex items-center justify-end gap-1.5">
                            <button v-if="data.can_pay" type="button" class="cl-action cl-action-pay" :aria-label="`Оплата от клиента ${data.name}`" @click="openPayment(data)">
                                <i class="pi pi-wallet" aria-hidden="true" />Оплата
                            </button>
                            <a v-if="data.view_url" :href="data.view_url" class="cl-action cl-action-view" :aria-label="`Просмотр клиента ${data.name}`">
                                <i class="pi pi-eye" aria-hidden="true" />Просмотр
                            </a>
                            <button v-if="data.can_update" type="button" class="cl-action cl-action-edit" :aria-label="`Изменить клиента ${data.name}`" @click="openEdit(data)">
                                <i class="pi pi-pencil" aria-hidden="true" />Изменить
                            </button>
                            <button v-if="data.can_delete" type="button" class="lp-icon-button lp-icon-button-danger" :aria-label="`Удалить клиента ${data.name}`" v-tooltip.top="'Удалить'"
                                    @click="mountPageAction(wire, 'delete', {record: data.id})">
                                <i class="pi pi-trash" aria-hidden="true" />
                            </button>
                        </div>
                    </template>
                </Column>
                <template #empty>
                    <div class="flex flex-col items-center gap-2 py-14 text-slate-500">
                        <i class="pi pi-users text-3xl text-slate-300" aria-hidden="true" />
                        <p class="font-medium">Клиенты не найдены</p>
                        <Button v-if="canReset" label="Сбросить фильтры" text @click="resetFilters" />
                    </div>
                </template>
            </DataTable>
            <TableFooter v-model:first="first" v-model:rows="pageSize" :total="filteredRows.length" noun="клиентов" />
        </section>

        <CustomerFormDialog v-model:visible="formVisible" :customer="editedCustomer" :wire="wire" @saved="onSaved" />
        <PaymentFormDialog v-model:visible="paymentVisible" :customer-id="paymentCustomerId" :customers="customerOptions" :cashboxes="cashboxes"
                           :cashbox-categories="cashboxCategories" :currencies="currencies" :base-currency-id="baseCurrencyId" :today="today" :wire="wire" @saved="onSaved" />
    </div>
</template>

<style scoped>
.cl-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: .75rem;
    padding: .85rem 1rem;
    border-bottom: 1px solid var(--lp-border);
}

.cl-select { min-width: 12rem; }
.cl-muted { color: var(--lp-muted); }
.cl-tool { width: 2.5rem; height: 2.5rem; }
.cl-tool:disabled { cursor: not-allowed; opacity: .5; }
.cl-tool-excel { color: #16a34a; }
.dark .cl-tool-excel { color: #5fd58f; }

.cl-action {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    padding: .25rem .55rem;
    border-radius: .45rem;
    font-size: .75rem;
    font-weight: 600;
    white-space: nowrap;
    cursor: pointer;
    transition: background-color .15s, color .15s;
}
.cl-action:focus-visible { outline: 2px solid #2563eb; outline-offset: 1px; }
.cl-action .pi { font-size: .75rem; }
.cl-action-pay { color: #15803d; background: #e3f8eb; }
.cl-action-pay:hover { background: #c9f0d8; }
.cl-action-view { color: #334155; background: #eef2f6; }
.cl-action-view:hover { background: #e2e8f0; }
.cl-action-edit { color: #2563eb; }
.cl-action-edit:hover { background: #edf4ff; }

.dark .cl-action-pay { color: #86efac; background: rgb(34 197 94 / 15%); }
.dark .cl-action-pay:hover { background: rgb(34 197 94 / 25%); }
.dark .cl-action-view { color: #cbd5e1; background: #2a3850; }
.dark .cl-action-view:hover { background: #33435e; }
.dark .cl-action-edit { color: #7aa7ff; }
.dark .cl-action-edit:hover { background: rgb(59 130 246 / 15%); }
</style>
