<script setup>
import {computed, reactive, ref, watch} from 'vue'
import Button from 'primevue/button'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import Dialog from 'primevue/dialog'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Toast from 'primevue/toast'
import ToggleSwitch from 'primevue/toggleswitch'
import {useToast} from 'primevue/usetoast'
import PageHeader from '@/js/shared/listPage/PageHeader.vue'
import StatCard from '@/js/shared/listPage/StatCard.vue'
import TableFooter from '@/js/shared/listPage/TableFooter.vue'
import {mountPageAction, onRecordsChanged, usePagination} from '@/js/shared/listPage/composables.js'
import {formatNumber, plural} from '@/js/shared/listPage/format.js'

const NO_CATEGORY = 0

const props = defineProps({wire: Object, mingleData: {type: Object, default: () => ({})}})
const toast = useToast()
const {categories = [], currencies = [], urls = {}, can = {}} = props.mingleData

const rows = ref(props.mingleData.rows ?? [])
const loading = ref(false)
const filters = reactive({category_id: null, currency_id: null, status: 'all', availability: 'all'})
const search = ref('')
const sortField = ref(null)
const sortOrder = ref(1)
const selection = ref([])
const exporting = ref(false)
const viewed = ref(null)
const toggling = ref(new Set())

const availabilities = {
    in_stock: {label: 'В наличии', badge: 'lp-badge-success'},
    low: {label: 'Заканчивается', badge: 'lp-badge-warn'},
    out: {label: 'Нет в наличии', badge: 'lp-badge-danger'},
}
const statusOptions = [
    {value: 'all', label: 'Все'},
    {value: 'active', label: 'Активные'},
    {value: 'inactive', label: 'Неактивные'},
]
const availabilityOptions = [
    {value: 'all', label: 'Все'},
    ...Object.entries(availabilities).map(([value, {label}]) => ({value, label})),
]
const categoryOptions = computed(() => rows.value.some(row => row.category_id == null)
    ? [...categories, {id: NO_CATEGORY, name: 'Без категории'}]
    : categories)

const inCategory = (row, categoryId) => categoryId == null
    || (categoryId === NO_CATEGORY ? row.category_id == null : row.category_id === categoryId)
const searchText = computed(() => search.value.trim().toLocaleLowerCase('ru'))
const matchesSearch = row => !searchText.value
    || String(row.id) === searchText.value
    || `${row.name} ${row.description ?? ''}`.toLocaleLowerCase('ru').includes(searchText.value)
const matchesFilters = row => (filters.currency_id == null || row.currency_id === filters.currency_id)
    && (filters.status === 'all' || row.status === (filters.status === 'active'))
    && (filters.availability === 'all' || row.availability === filters.availability)
    && matchesSearch(row)

/** Rows matching everything except the category, so the tabs can show how many goods each category has. */
const baseRows = computed(() => rows.value.filter(matchesFilters))
const tabs = computed(() => [
    {value: null, label: 'Все товары', count: baseRows.value.length},
    ...categoryOptions.value.map(category => ({
        value: category.id,
        label: category.name,
        count: baseRows.value.filter(row => inCategory(row, category.id)).length,
    })),
].filter(tab => tab.value === null || tab.count > 0 || tab.value === filters.category_id))
const filteredRows = computed(() => {
    const result = baseRows.value.filter(row => inCategory(row, filters.category_id))
    if (!sortField.value) {
        return result
    }
    return [...result].sort((a, b) => {
        const left = a[sortField.value]
        const right = b[sortField.value]
        const compared = typeof left === 'number' && typeof right === 'number'
            ? left - right
            : String(left ?? '').localeCompare(String(right ?? ''), 'ru')
        return compared * sortOrder.value
    })
})
const {first, pageSize, pagedRows} = usePagination(filteredRows)

const totals = computed(() => ({
    goods: filteredRows.value.length,
    stock: filteredRows.value.reduce((total, row) => total + Math.max(0, row.stock), 0),
    low: filteredRows.value.filter(row => row.availability === 'low').length,
    out: filteredRows.value.filter(row => row.availability === 'out').length,
}))
const goodsUnit = count => plural(count, 'товар', 'товара', 'товаров')
const cards = computed(() => [
    {label: 'Всего товаров', value: formatNumber(totals.value.goods), icon: 'pi-th-large', tone: 'blue'},
    {label: 'В наличии', value: formatNumber(totals.value.stock), unit: 'шт', icon: 'pi-box', tone: 'green'},
    {label: 'Заканчиваются', value: formatNumber(totals.value.low), unit: goodsUnit(totals.value.low), icon: 'pi-exclamation-triangle', tone: 'amber'},
    {label: 'Нет в наличии', value: formatNumber(totals.value.out), unit: goodsUnit(totals.value.out), icon: 'pi-ban', tone: 'red'},
])
const canReset = computed(() => filters.category_id != null || filters.currency_id != null
    || filters.status !== 'all' || filters.availability !== 'all' || searchText.value !== '')
const deletableIds = computed(() => selection.value.filter(row => row.can_delete).map(row => row.id))

const movementUrl = (base, row) => base ? `${base}?${new URLSearchParams({item: row.id})}` : null
const money = value => value == null ? '—' : formatNumber(value)

async function loadRows() {
    loading.value = true
    try {
        rows.value = await props.wire.loadRows() ?? []
        selection.value = []
        if (viewed.value) {
            viewed.value = rows.value.find(row => row.id === viewed.value.id) ?? null
        }
    } catch (error) {
        console.error('Unable to load goods:', error)
        toast.add({severity: 'error', summary: 'Не удалось обновить товары', detail: 'Попробуйте ещё раз.', life: 5000})
    } finally {
        loading.value = false
    }
}

function resetFilters() {
    Object.assign(filters, {category_id: null, currency_id: null, status: 'all', availability: 'all'})
    search.value = ''
}

function onSort(event) {
    sortField.value = event.sortField
    sortOrder.value = event.sortOrder || 1
}

async function toggleStatus(row, status) {
    const previous = row.status
    row.status = status
    toggling.value = new Set([...toggling.value, row.id])
    try {
        row.status = await props.wire.toggleStatus(row.id, status)
    } catch (error) {
        console.error('Unable to change the good status:', error)
        row.status = previous
        toast.add({severity: 'error', summary: 'Не удалось изменить активность', detail: row.name, life: 5000})
    } finally {
        toggling.value = new Set([...toggling.value].filter(id => id !== row.id))
    }
}

async function exportRows(ids) {
    exporting.value = true
    try {
        await props.wire.exportGoods(ids)
    } catch (error) {
        console.error('Unable to export goods:', error)
        toast.add({severity: 'error', summary: 'Не удалось выгрузить Excel', detail: 'Попробуйте ещё раз.', life: 5000})
    } finally {
        exporting.value = false
    }
}

watch([() => ({...filters}), searchText], () => {
    selection.value = []
}, {deep: true})
onRecordsChanged(loadRows)
</script>

<template>
    <div class="lp-page flex min-w-0 flex-col gap-4" :aria-busy="loading">
        <Toast />
        <PageHeader title="Товары" subtitle="Справочник товаров, цен и остатков" icon="pi-box">
            <template #actions>
                <Button label="Экспорт" icon="pi pi-file-excel" severity="secondary" :loading="exporting" :disabled="!filteredRows.length" @click="exportRows(filteredRows.map(row => row.id))" />
                <Button v-if="can.create" label="Создать товар" icon="pi pi-plus" @click="mountPageAction(wire, 'create')" />
            </template>
        </PageHeader>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Сводка товаров">
            <StatCard v-for="card in cards" :key="card.label" v-bind="card" />
        </section>

        <section class="lp-card lp-filters" aria-label="Фильтры">
            <div class="lp-field">
                <label for="lp-filter-category">Категория</label>
                <Select v-model="filters.category_id" :options="categoryOptions" option-label="name" option-value="id" input-id="lp-filter-category" placeholder="Все категории" show-clear fluid />
            </div>
            <div class="lp-field">
                <label for="lp-filter-currency">Валюта</label>
                <Select v-model="filters.currency_id" :options="currencies" option-label="name" option-value="id" input-id="lp-filter-currency" placeholder="Все валюты" show-clear fluid />
            </div>
            <div class="lp-field">
                <label for="lp-filter-status">Активность</label>
                <Select v-model="filters.status" :options="statusOptions" option-label="label" option-value="value" input-id="lp-filter-status" fluid />
            </div>
            <div class="lp-field">
                <label for="lp-filter-availability">Наличие</label>
                <Select v-model="filters.availability" :options="availabilityOptions" option-label="label" option-value="value" input-id="lp-filter-availability" fluid />
            </div>
            <Button label="Сбросить" icon="pi pi-refresh" severity="danger" text class="lp-reset" :disabled="!canReset" @click="resetFilters" />
        </section>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <nav class="lp-tabs" aria-label="Категории товаров">
                <button v-for="tab in tabs" :key="tab.value ?? 'all'" type="button" class="lp-tab" :aria-pressed="filters.category_id === tab.value" @click="filters.category_id = tab.value">
                    <i :class="['pi', tab.value === null ? 'pi-th-large' : 'pi-tag', 'text-xs']" aria-hidden="true" />{{ tab.label }} ({{ formatNumber(tab.count) }})
                </button>
            </nav>
            <IconField class="w-full sm:w-72">
                <InputIcon class="pi pi-search" />
                <InputText v-model="search" placeholder="Поиск по названию или ID" aria-label="Поиск товара" fluid />
            </IconField>
        </div>

        <section class="lp-card lp-table-card" aria-label="Список товаров">
            <div v-if="selection.length" class="lp-bulk">
                <span class="font-semibold">Выбрано: {{ selection.length }}</span>
                <Button label="Экспорт" icon="pi pi-file-excel" size="small" severity="secondary" :loading="exporting" @click="exportRows(selection.map(row => row.id))" />
                <Button v-if="can.delete_any && deletableIds.length" :label="`Удалить (${deletableIds.length})`" icon="pi pi-trash" size="small" severity="danger" outlined @click="mountPageAction(wire, 'deleteSelected', {ids: deletableIds})" />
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
                :table-style="{minWidth: '1180px'}"
                @sort="onSort"
            >
                <Column selection-mode="multiple" style="width: 2.75rem" />
                <Column field="id" header="ID" sortable style="width: 4.5rem">
                    <template #body="{data}"><span class="text-slate-500">{{ data.id }}</span></template>
                </Column>
                <Column field="category_name" header="Категория" sortable>
                    <template #body="{data}">
                        <span v-if="data.category_name" class="lp-badge lp-badge-info">{{ data.category_name }}</span>
                        <span v-else class="text-slate-400">—</span>
                    </template>
                </Column>
                <Column field="name" header="Название" sortable style="min-width: 14rem">
                    <template #body="{data}">
                        <button type="button" class="font-semibold hover:text-blue-600 hover:underline dark:hover:text-blue-300" @click="viewed = data">{{ data.name }}</button>
                    </template>
                </Column>
                <Column field="currency" header="Валюта" />
                <Column field="cost" header="Себестоимость" sortable header-class="lp-num" body-class="lp-num">
                    <template #body="{data}">{{ money(data.cost) }}</template>
                </Column>
                <Column field="price" header="Цена" sortable header-class="lp-num" body-class="lp-num">
                    <template #body="{data}"><b>{{ money(data.price) }}</b></template>
                </Column>
                <Column field="stock" header="Остаток" sortable header-class="lp-center" body-class="lp-center">
                    <template #body="{data}">
                        <span class="lp-badge lp-stock" :class="availabilities[data.availability].badge" :title="availabilities[data.availability].label">{{ formatNumber(data.stock) }}</span>
                    </template>
                </Column>
                <Column header="В коробках" header-class="lp-center" body-class="lp-center">
                    <template #body="{data}">
                        <span :title="data.package_breakdown ?? undefined">{{ data.boxes ?? '—' }}</span>
                    </template>
                </Column>
                <Column header="Описание">
                    <template #body="{data}">
                        <span class="lp-note" :title="data.description || undefined">{{ data.description || '—' }}</span>
                    </template>
                </Column>
                <Column field="status" header="Активен" header-class="lp-center" body-class="lp-center" style="width: 6rem">
                    <template #body="{data}">
                        <ToggleSwitch :model-value="data.status" :disabled="!data.can_update || toggling.has(data.id)" :aria-label="`Активность: ${data.name}`" @update:model-value="value => toggleStatus(data, value)" />
                    </template>
                </Column>
                <Column header="Действия" header-class="lp-actions" style="width: 7.5rem">
                    <template #body="{data}">
                        <div class="flex items-center justify-end gap-0.5">
                            <button type="button" class="lp-icon-button" :aria-label="`Просмотр: ${data.name}`" v-tooltip.top="'Просмотр'" @click="viewed = data"><i class="pi pi-eye" aria-hidden="true" /></button>
                            <button v-if="data.can_update" type="button" class="lp-icon-button" :aria-label="`Изменить: ${data.name}`" v-tooltip.top="'Изменить'" @click="mountPageAction(wire, 'edit', {record: data.id})"><i class="pi pi-pencil" aria-hidden="true" /></button>
                            <button v-if="data.can_delete" type="button" class="lp-icon-button lp-icon-button-danger" :aria-label="`Удалить: ${data.name}`" v-tooltip.top="'Удалить'" @click="mountPageAction(wire, 'delete', {record: data.id})"><i class="pi pi-trash" aria-hidden="true" /></button>
                        </div>
                    </template>
                </Column>
                <template #empty>
                    <div class="flex flex-col items-center gap-2 py-14 text-slate-500">
                        <i class="pi pi-box text-3xl text-slate-300" aria-hidden="true" />
                        <p class="font-medium">Товары не найдены</p>
                        <Button v-if="canReset" label="Сбросить фильтры" text @click="resetFilters" />
                    </div>
                </template>
            </DataTable>
            <TableFooter v-model:first="first" v-model:rows="pageSize" :total="filteredRows.length" noun="товаров" />
        </section>

        <Dialog :visible="!!viewed" modal :header="viewed?.name" class="w-[95vw] max-w-xl" @update:visible="value => { if (!value) viewed = null }">
            <div v-if="viewed" class="flex flex-col gap-4 text-sm">
                <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2">
                    <dt class="text-slate-500">ID</dt><dd>{{ viewed.id }}</dd>
                    <dt class="text-slate-500">Категория</dt><dd>{{ viewed.category_name ?? '—' }}</dd>
                    <dt class="text-slate-500">Себестоимость</dt><dd>{{ viewed.cost == null ? '—' : `${formatNumber(viewed.cost)} ${viewed.currency ?? ''}` }}</dd>
                    <dt class="text-slate-500">Цена</dt><dd class="font-semibold">{{ viewed.price == null ? '—' : `${formatNumber(viewed.price)} ${viewed.currency ?? ''}` }}</dd>
                    <dt class="text-slate-500">В коробке</dt><dd>{{ viewed.units_per_package ? `${viewed.units_per_package} шт` : '—' }}</dd>
                    <dt class="text-slate-500">Мин. остаток</dt><dd>{{ viewed.min_stock != null ? `${formatNumber(viewed.min_stock)} шт` : 'не задан' }}</dd>
                    <dt class="text-slate-500">Наличие</dt><dd><span class="lp-badge" :class="availabilities[viewed.availability].badge">{{ availabilities[viewed.availability].label }}</span></dd>
                    <dt class="text-slate-500">Активен</dt><dd>{{ viewed.status ? 'Да' : 'Нет' }}</dd>
                    <dt class="text-slate-500">Описание</dt><dd class="whitespace-pre-line">{{ viewed.description || '—' }}</dd>
                </dl>
                <table v-if="viewed.warehouses.length" class="w-full overflow-hidden rounded-lg text-left">
                    <thead class="bg-slate-100 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr><th class="px-3 py-2">Склад</th><th class="px-3 py-2 text-right">Остаток</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="warehouse in viewed.warehouses" :key="warehouse.id" class="border-b border-slate-100 last:border-0 dark:border-slate-800">
                            <td class="px-3 py-2">{{ warehouse.name }}</td>
                            <td class="px-3 py-2 text-right font-semibold tabular-nums">{{ formatNumber(warehouse.amount) }}</td>
                        </tr>
                    </tbody>
                    <tfoot class="font-bold">
                        <tr><td class="px-3 py-2">Итого</td><td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(viewed.stock) }}{{ viewed.package_breakdown ? ` (${viewed.package_breakdown})` : '' }}</td></tr>
                    </tfoot>
                </table>
                <p v-else class="text-slate-500">Товара нет ни на одном складе.</p>
            </div>
            <template #footer>
                <Button v-if="viewed && urls.receipts" as="a" :href="movementUrl(urls.receipts, viewed)" label="Приходы" icon="pi pi-inbox" severity="secondary" />
                <Button v-if="viewed && urls.outflows" as="a" :href="movementUrl(urls.outflows, viewed)" label="Расходы" icon="pi pi-shopping-bag" severity="secondary" />
                <Button v-if="viewed?.can_update" label="Изменить" icon="pi pi-pencil" severity="secondary" @click="mountPageAction(wire, 'edit', {record: viewed.id}); viewed = null" />
                <Button label="Закрыть" @click="viewed = null" />
            </template>
        </Dialog>
    </div>
</template>
