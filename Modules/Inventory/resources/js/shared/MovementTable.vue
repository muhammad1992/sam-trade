<script setup>
import {computed, ref, watch} from 'vue'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import {formatDate, formatMoneyTotals, formatNumber, plural, sumBy, totalsByCurrency} from './format.js'

/**
 * Приход / Расход table grouped by date. `rows` is the current page, `groupSource` all filtered rows
 * (group totals cover the whole date, not just the visible page).
 */
const props = defineProps({
    rows: {type: Array, required: true},
    groupSource: {type: Array, required: true},
    currencies: {type: Array, required: true},
    baseCurrencyId: {type: Number, required: true},
    showBoxes: {type: Boolean, default: false},
    showType: {type: Boolean, default: false},
    loading: {type: Boolean, default: false},
    emptyMessage: {type: String, default: 'Записи не найдены'},
})
defineEmits(['view'])
const selection = defineModel('selection', {type: Array, default: () => []})
const dateOrder = defineModel('dateOrder', {type: Number, default: -1})

const expandedGroups = ref([])
const groups = computed(() => {
    const byDate = new Map()
    for (const row of props.groupSource) {
        if (!byDate.has(row.date)) {
            byDate.set(row.date, [])
        }
        byDate.get(row.date).push(row)
    }
    return new Map([...byDate].map(([date, rows]) => [date, {
        count: rows.length,
        amount: sumBy(rows, 'amount'),
        boxes: sumBy(rows, 'boxes'),
        money: formatMoneyTotals(totalsByCurrency(rows), props.currencies, props.baseCurrencyId),
    }]))
})
watch(groups, value => {
    expandedGroups.value = [...value.keys()]
}, {immediate: true})

const price = (value, currencyId, currency) => value == null
    ? '—'
    : `${formatNumber(value)}${currencyId === props.baseCurrencyId || !currency ? '' : ` ${currency}`}`
</script>

<template>
    <DataTable
        v-model:selection="selection"
        v-model:expanded-row-groups="expandedGroups"
        :value="rows"
        data-key="key"
        row-group-mode="subheader"
        group-rows-by="date"
        expandable-row-groups
        :loading="loading"
        size="small"
        class="inv-table"
        :table-style="{minWidth: showType ? '1180px' : '1120px'}"
    >
        <Column selection-mode="multiple" header-class="inv-no-print" body-class="inv-no-print" style="width: 2.75rem" />
        <Column header="№" style="width: 6.5rem">
            <template #body="{data}">
                <button type="button" class="inv-link whitespace-nowrap" @click="$emit('view', data)">{{ data.number }}</button>
            </template>
        </Column>
        <Column style="width: 6.5rem">
            <template #header>
                <button type="button" class="inv-sort-button" :aria-label="dateOrder < 0 ? 'Сначала старые' : 'Сначала новые'" @click="dateOrder = -dateOrder">
                    Дата <i :class="['pi', dateOrder < 0 ? 'pi-sort-amount-down' : 'pi-sort-amount-up-alt', 'text-xs']" aria-hidden="true" />
                </button>
            </template>
            <template #body="{data}"><span class="whitespace-nowrap">{{ formatDate(data.date) }}</span></template>
        </Column>
        <Column field="warehouse_name" header="Склад" />
        <Column header="Категория">
            <template #body="{data}">
                <span v-if="data.category_name" class="inv-badge inv-badge-category">{{ data.category_name }}</span>
                <span v-else class="text-slate-400">—</span>
            </template>
        </Column>
        <Column header="Товар" style="min-width: 12rem">
            <template #body="{data}"><span class="font-medium">{{ data.item_name ?? '—' }}</span></template>
        </Column>
        <Column header="Количество" header-class="inv-center" body-class="inv-center">
            <template #body="{data}">{{ formatNumber(data.amount) }}{{ showType ? ' шт' : '' }}</template>
        </Column>
        <Column v-if="showBoxes" header="В коробках" header-class="inv-center" body-class="inv-center">
            <template #body="{data}">{{ data.package_breakdown ?? '—' }}</template>
        </Column>
        <Column header="Цена" header-class="inv-num" body-class="inv-num">
            <template #body="{data}">{{ price(data.price, data.currency_id, data.currency) }}</template>
        </Column>
        <Column header="Сумма" header-class="inv-num" body-class="inv-num">
            <template #body="{data}"><b>{{ price(data.total, data.currency_id, data.currency) }}</b></template>
        </Column>
        <Column header="Примечание">
            <template #body="{data}">
                <span class="inv-note" :title="data.note || undefined">{{ data.note || '—' }}</span>
            </template>
        </Column>
        <Column v-if="showType" header="Тип">
            <template #body="{data}">
                <span v-if="data.type === 'sale'" class="inv-badge inv-badge-success"><i class="pi pi-shopping-cart text-xs" aria-hidden="true" />Продажа</span>
                <span v-else class="inv-badge inv-badge-info"><i class="pi pi-file text-xs" aria-hidden="true" />Списание</span>
            </template>
        </Column>
        <Column header="Действия" header-class="inv-actions inv-no-print" body-class="inv-no-print" style="width: 7.5rem">
            <template #body="{data}">
                <div class="flex items-center justify-end gap-0.5">
                    <slot name="actions" :row="data" />
                </div>
            </template>
        </Column>

        <template #groupheader="{data}">
            <span class="inline-flex flex-wrap items-center justify-between gap-x-6 gap-y-1" style="width: calc(100% - 2.5rem)">
                <span class="inline-flex items-center gap-2 font-semibold">
                    <i class="pi pi-calendar text-blue-600 dark:text-blue-300" aria-hidden="true" />
                    {{ formatDate(data.date) }}
                    <span class="font-medium text-slate-600 dark:text-slate-300">
                        ({{ groups.get(data.date)?.count }} {{ plural(groups.get(data.date)?.count ?? 0, 'позиция', 'позиции', 'позиций') }})
                    </span>
                </span>
                <span class="font-semibold" style="color: var(--inv-group-text)">
                    Итого: {{ formatNumber(groups.get(data.date)?.amount) }} шт
                    <template v-if="showBoxes"> | {{ formatNumber(groups.get(data.date)?.boxes) }} {{ plural(groups.get(data.date)?.boxes ?? 0, 'коробка', 'коробки', 'коробок') }}</template>
                    | {{ groups.get(data.date)?.money }}
                </span>
            </span>
        </template>

        <template #empty>
            <div class="flex flex-col items-center gap-2 py-14 text-slate-500">
                <i class="pi pi-inbox text-3xl text-slate-300" aria-hidden="true" />
                <p class="font-medium">{{ loading ? 'Загрузка…' : emptyMessage }}</p>
                <slot name="empty-hint" />
            </div>
        </template>
    </DataTable>
</template>
