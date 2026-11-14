<script setup>
import {computed, ref, watch} from 'vue'
import Button from 'primevue/button'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import Dialog from 'primevue/dialog'
import Menu from 'primevue/menu'
import Select from 'primevue/select'
import Toast from 'primevue/toast'
import {useToast} from 'primevue/usetoast'
import FilterCard from '../shared/FilterCard.vue'
import InventoryHeader from '../shared/InventoryHeader.vue'
import StatCard from '../shared/StatCard.vue'
import TableFooter from '../shared/TableFooter.vue'
import {mountPageAction, onRecordsChanged, printPage, useProductFilters, usePagination} from '../shared/composables.js'
import {formatNumber, plural} from '../shared/format.js'

const props = defineProps({wire: Object, mingleData: {type: Object, default: () => ({})}})
const toast = useToast()
const {categories = [], warehouses = [], goods = [], urls = {}} = props.mingleData

const rows = ref(props.mingleData.rows ?? [])
const loading = ref(false)
const availability = ref('all')
const sortField = ref(null)
const sortOrder = ref(1)
const selection = ref([])
const exporting = ref(false)
const viewed = ref(null)
const rowMenu = ref()
const menuRow = ref(null)
const {filters, itemOptions, matches, hasFilters, reset: resetProductFilters} = useProductFilters(goods)

const statuses = {
    in_stock: {label: 'В наличии', badge: 'inv-badge-success', icon: 'pi-check-circle'},
    low: {label: 'Заканчивается', badge: 'inv-badge-warn', icon: 'pi-exclamation-triangle'},
    out: {label: 'Нет в наличии', badge: 'inv-badge-danger', icon: 'pi-times'},
}
const availabilityOptions = [
    {value: 'all', label: 'Все товары'},
    {value: 'in_stock', label: 'В наличии'},
    {value: 'low', label: 'Заканчиваются'},
    {value: 'out', label: 'Нет в наличии'},
]
const baseRows = computed(() => rows.value.filter(matches))
const countByStatus = status => baseRows.value.filter(row => row.status === status).length
const tabs = computed(() => [
    {...availabilityOptions[0], count: baseRows.value.length},
    {...availabilityOptions[1], count: countByStatus('in_stock')},
    {...availabilityOptions[2], count: countByStatus('low'), dot: 'bg-amber-500'},
    {...availabilityOptions[3], count: countByStatus('out'), dot: 'bg-red-600'},
])
const sortValue = (row, field) => field === 'status' ? Object.keys(statuses).indexOf(row.status) : row[field]
const filteredRows = computed(() => {
    const result = baseRows.value.filter(row => availability.value === 'all' || row.status === availability.value)
    if (!sortField.value) {
        return result
    }
    return [...result].sort((a, b) => {
        const left = sortValue(a, sortField.value)
        const right = sortValue(b, sortField.value)
        const compared = typeof left === 'number' && typeof right === 'number'
            ? left - right
            : String(left ?? '').localeCompare(String(right ?? ''), 'ru')
        return compared * sortOrder.value
    })
})
const {first, pageSize, pagedRows} = usePagination(filteredRows)

const totals = computed(() => ({
    positions: baseRows.value.length,
    amount: baseRows.value.reduce((total, row) => total + Math.max(0, row.amount), 0),
    warehouses: new Set(baseRows.value.map(row => row.warehouse_id)).size,
    shortage: baseRows.value.filter(row => row.status !== 'in_stock').length,
}))
const cards = computed(() => [
    {label: 'Всего позиций', value: formatNumber(totals.value.positions), icon: 'pi-box', tone: 'blue'},
    {label: 'Общее количество', value: formatNumber(totals.value.amount), unit: 'шт', icon: 'pi-objects-column', tone: 'purple'},
    {label: 'Складов', value: formatNumber(totals.value.warehouses), icon: 'pi-warehouse', tone: 'green'},
    {
        label: 'Нехватка (мин. остаток)',
        value: formatNumber(totals.value.shortage),
        unit: plural(totals.value.shortage, 'позиция', 'позиции', 'позиций'),
        icon: 'pi-exclamation-triangle',
        tone: 'red',
        emphasize: totals.value.shortage > 0,
    },
])
const canReset = computed(() => hasFilters.value || availability.value !== 'all')
const itemBalances = computed(() => viewed.value ? rows.value.filter(row => row.item_id === viewed.value.item_id) : [])

const movementUrl = (base, row, withWarehouse = true) => {
    if (!base) {
        return null
    }
    const params = new URLSearchParams({item: row.item_id})
    if (withWarehouse) {
        params.set('warehouse', row.warehouse_id)
    }
    return `${base}?${params}`
}
const menuItems = computed(() => menuRow.value ? [
    {label: 'Подробнее', icon: 'pi pi-eye', command: () => { viewed.value = menuRow.value }},
    {label: 'Приходы товара', icon: 'pi pi-inbox', url: movementUrl(urls.receipts, menuRow.value), visible: !!urls.receipts},
    {label: 'Расходы товара', icon: 'pi pi-shopping-bag', url: movementUrl(urls.outflows, menuRow.value), visible: !!urls.outflows},
] : [])

async function loadRows() {
    loading.value = true
    try {
        rows.value = await props.wire.loadRows() ?? []
        selection.value = []
    } catch (error) {
        console.error('Unable to load warehouse balances:', error)
        toast.add({severity: 'error', summary: 'Не удалось обновить остатки', detail: 'Попробуйте ещё раз.', life: 5000})
    } finally {
        loading.value = false
    }
}

function resetFilters() {
    resetProductFilters()
    availability.value = 'all'
}

function onSort(event) {
    sortField.value = event.sortField
    sortOrder.value = event.sortOrder || 1
}

async function exportRows(keys) {
    exporting.value = true
    try {
        await props.wire.exportBalances(keys)
    } catch (error) {
        console.error('Unable to export warehouse balances:', error)
        toast.add({severity: 'error', summary: 'Не удалось выгрузить Excel', detail: 'Попробуйте ещё раз.', life: 5000})
    } finally {
        exporting.value = false
    }
}

function openMenu(event, row) {
    menuRow.value = row
    rowMenu.value.toggle(event)
}

watch([() => ({...filters}), availability], () => {
    selection.value = []
}, {deep: true})
onRecordsChanged(loadRows)
</script>

<template>
    <div class="inv-page flex min-w-0 flex-col gap-4" :aria-busy="loading">
        <Toast />
        <InventoryHeader title="Остаток на складах" subtitle="Текущие остатки товаров по складам" icon="pi-box">
            <template #actions>
                <Button label="Экспорт в Excel" icon="pi pi-file-excel" severity="secondary" :loading="exporting" :disabled="!filteredRows.length" @click="exportRows(filteredRows.map(row => row.key))" />
                <Button label="Печать" icon="pi pi-print" severity="secondary" @click="printPage" />
                <Button label="Пересчитать остатки" icon="pi pi-refresh" :loading="loading" @click="mountPageAction(wire, 'recalculate')" />
            </template>
        </InventoryHeader>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Сводка остатков">
            <StatCard v-for="card in cards" :key="card.label" v-bind="card" />
        </section>

        <FilterCard :filters="filters" :categories="categories" :items="itemOptions" :warehouses="warehouses" :can-reset="canReset" @reset="resetFilters">
            <template #end>
                <div class="inv-field">
                    <label for="inv-filter-availability">Наличие</label>
                    <Select v-model="availability" :options="availabilityOptions" option-label="label" option-value="value" input-id="inv-filter-availability" fluid />
                </div>
            </template>
        </FilterCard>

        <nav class="inv-tabs inv-no-print" aria-label="Наличие">
            <button v-for="tab in tabs" :key="tab.value" type="button" class="inv-tab" :aria-pressed="availability === tab.value" @click="availability = tab.value">
                <span v-if="tab.dot" class="inv-dot" :class="tab.dot" aria-hidden="true" />{{ tab.label }} ({{ formatNumber(tab.count) }})
            </button>
        </nav>

        <section class="inv-card inv-table-card" aria-label="Остатки товаров">
            <div v-if="selection.length" class="inv-bulk inv-no-print">
                <span class="font-semibold">Выбрано: {{ selection.length }}</span>
                <Button label="Экспорт" icon="pi pi-file-excel" size="small" severity="secondary" :loading="exporting" @click="exportRows(selection.map(row => row.key))" />
                <Button label="Снять выбор" size="small" text @click="selection = []" />
            </div>
            <DataTable
                v-model:selection="selection"
                :value="pagedRows"
                data-key="key"
                lazy
                :sort-field="sortField"
                :sort-order="sortOrder"
                removable-sort
                :loading="loading"
                size="small"
                class="inv-table"
                :table-style="{minWidth: '960px'}"
                @sort="onSort"
            >
                <Column selection-mode="multiple" header-class="inv-no-print" body-class="inv-no-print" style="width: 2.75rem" />
                <Column header="№" style="width: 3.5rem">
                    <template #body="{index}"><span class="text-slate-500">{{ first + index + 1 }}</span></template>
                </Column>
                <Column field="category_name" header="Категория" sortable>
                    <template #body="{data}">
                        <span v-if="data.category_name" class="font-semibold">{{ data.category_name }}</span>
                        <span v-else class="text-slate-400">—</span>
                    </template>
                </Column>
                <Column field="item_name" header="Товар" sortable style="min-width: 14rem">
                    <template #body="{data}"><span class="font-medium">{{ data.item_name }}</span></template>
                </Column>
                <Column field="amount" header="Остаток" sortable header-class="inv-num" body-class="inv-num">
                    <template #body="{data}">
                        <b :class="{'text-red-600 dark:text-red-400': data.amount < 0}">{{ formatNumber(data.amount) }}</b>
                    </template>
                </Column>
                <Column header="В коробках">
                    <template #body="{data}">{{ data.package_breakdown ?? '—' }}</template>
                </Column>
                <Column field="warehouse_name" header="Склад" sortable />
                <Column field="status" header="Статус" sortable>
                    <template #body="{data}">
                        <span class="inv-badge" :class="statuses[data.status].badge">
                            <i :class="['pi', statuses[data.status].icon, 'text-xs']" aria-hidden="true" />{{ statuses[data.status].label }}
                        </span>
                        <span v-if="data.min_stock != null" class="ml-2 text-xs text-slate-400" :title="`Мин. остаток: ${data.min_stock}`">мин. {{ formatNumber(data.min_stock) }}</span>
                    </template>
                </Column>
                <Column header-class="inv-no-print" body-class="inv-no-print" style="width: 6rem">
                    <template #body="{data}">
                        <div class="flex items-center justify-end gap-1.5">
                            <button type="button" class="inv-icon-button inv-icon-button-boxed" :aria-label="`Подробнее: ${data.item_name}`" v-tooltip.top="'Подробнее'" @click="viewed = data"><i class="pi pi-eye" aria-hidden="true" /></button>
                            <button type="button" class="inv-icon-button inv-icon-button-boxed" :aria-label="`Действия: ${data.item_name}`" aria-haspopup="true" @click="openMenu($event, data)"><i class="pi pi-ellipsis-h" aria-hidden="true" /></button>
                        </div>
                    </template>
                </Column>
                <template #empty>
                    <div class="flex flex-col items-center gap-2 py-14 text-slate-500">
                        <i class="pi pi-box text-3xl text-slate-300" aria-hidden="true" />
                        <p class="font-medium">Остатки не найдены</p>
                        <Button v-if="canReset" label="Сбросить фильтры" text @click="resetFilters" />
                    </div>
                </template>
            </DataTable>
            <TableFooter v-model:first="first" v-model:rows="pageSize" :total="filteredRows.length" noun="позиций" />
        </section>

        <Menu ref="rowMenu" :model="menuItems" popup />

        <Dialog :visible="!!viewed" modal :header="viewed?.item_name" class="w-[95vw] max-w-xl" @update:visible="value => { if (!value) viewed = null }">
            <div v-if="viewed" class="flex flex-col gap-4 text-sm">
                <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2">
                    <dt class="text-slate-500">Категория</dt><dd>{{ viewed.category_name ?? '—' }}</dd>
                    <dt class="text-slate-500">В коробке</dt><dd>{{ viewed.units_per_package ? `${viewed.units_per_package} шт` : '—' }}</dd>
                    <dt class="text-slate-500">Мин. остаток</dt><dd>{{ viewed.min_stock != null ? `${formatNumber(viewed.min_stock)} шт` : 'не задан' }}</dd>
                </dl>
                <table class="w-full overflow-hidden rounded-lg text-left">
                    <thead class="bg-slate-100 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr><th class="px-3 py-2">Склад</th><th class="px-3 py-2 text-right">Остаток</th><th class="px-3 py-2">В коробках</th><th class="px-3 py-2">Статус</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="balance in itemBalances" :key="balance.key" class="border-b border-slate-100 last:border-0 dark:border-slate-800">
                            <td class="px-3 py-2">{{ balance.warehouse_name }}</td>
                            <td class="px-3 py-2 text-right font-semibold tabular-nums">{{ formatNumber(balance.amount) }}</td>
                            <td class="px-3 py-2">{{ balance.package_breakdown ?? '—' }}</td>
                            <td class="px-3 py-2"><span class="inv-badge" :class="statuses[balance.status].badge">{{ statuses[balance.status].label }}</span></td>
                        </tr>
                    </tbody>
                    <tfoot class="font-bold">
                        <tr><td class="px-3 py-2">Итого</td><td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(itemBalances.reduce((total, balance) => total + balance.amount, 0)) }}</td><td colspan="2" /></tr>
                    </tfoot>
                </table>
            </div>
            <template #footer>
                <Button v-if="viewed && urls.receipts" as="a" :href="movementUrl(urls.receipts, viewed, false)" label="Приходы" icon="pi pi-inbox" severity="secondary" />
                <Button v-if="viewed && urls.outflows" as="a" :href="movementUrl(urls.outflows, viewed, false)" label="Расходы" icon="pi pi-shopping-bag" severity="secondary" />
                <Button label="Закрыть" @click="viewed = null" />
            </template>
        </Dialog>
    </div>
</template>
