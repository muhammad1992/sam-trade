<script setup>
import {computed, ref, watch} from 'vue'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import {formatDate, formatMoneyTotals, formatNumber, plural, totalsByCurrency} from '@/js/shared/listPage/format.js'

/**
 * Касса приход / расход table grouped by date. `rows` is the current page, `groupSource` all filtered rows
 * (group totals cover the whole date, not just the visible page). `badge(row)` returns the category badge.
 */
const props = defineProps({
    rows: {type: Array, required: true},
    groupSource: {type: Array, required: true},
    currencies: {type: Array, required: true},
    baseCurrencyId: {type: Number, required: true},
    badge: {type: Function, required: true},
    nouns: {type: Array, required: true},
    showTime: {type: Boolean, default: false},
    cashboxFirst: {type: Boolean, default: false},
    showAttachments: {type: Boolean, default: false},
    loading: {type: Boolean, default: false},
    emptyMessage: {type: String, default: 'Записи не найдены'},
})
defineEmits(['view', 'attachments'])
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
        money: formatMoneyTotals(totalsByCurrency(rows, 'amount'), props.currencies, props.baseCurrencyId),
    }]))
})
watch(groups, value => {
    expandedGroups.value = [...value.keys()]
}, {immediate: true})

const groupLabel = date => {
    const count = groups.value.get(date)?.count ?? 0
    return `${count} ${plural(count, ...props.nouns)}`
}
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
        class="lp-table"
        :table-style="{minWidth: '1080px'}"
    >
        <Column selection-mode="multiple" style="width: 2.75rem" />
        <Column header="№" style="width: 6.5rem">
            <template #body="{data}">
                <button type="button" class="lp-link whitespace-nowrap" @click="$emit('view', data)">{{ data.number }}</button>
            </template>
        </Column>
        <Column :style="{width: showTime ? '9rem' : '6.5rem'}">
            <template #header>
                <button type="button" class="lp-sort-button" :aria-label="dateOrder < 0 ? 'Сначала старые' : 'Сначала новые'" @click="dateOrder = -dateOrder">
                    Дата <i :class="['pi', dateOrder < 0 ? 'pi-sort-amount-down' : 'pi-sort-amount-up-alt', 'text-xs']" aria-hidden="true" />
                </button>
            </template>
            <template #body="{data}">
                <span class="whitespace-nowrap">{{ formatDate(data.date) }}{{ showTime && data.time ? ` ${data.time}` : '' }}</span>
            </template>
        </Column>
        <Column v-if="cashboxFirst" field="cashbox_name" header="Касса" />
        <Column header="Категория">
            <template #body="{data}">
                <span v-if="badge(data)" class="lp-badge" :class="badge(data).tone">
                    <i :class="['pi', badge(data).icon, 'text-xs']" aria-hidden="true" />{{ badge(data).label }}
                </span>
                <span v-else class="text-slate-400">—</span>
            </template>
        </Column>
        <Column header="Описание" style="min-width: 14rem">
            <template #body="{data}">
                <span class="lp-note lp-note-wide" :title="data.note || undefined">{{ data.note || '—' }}</span>
            </template>
        </Column>
        <Column v-if="!cashboxFirst" field="cashbox_name" header="Касса" />
        <Column header="Сумма" header-class="lp-num" body-class="lp-num">
            <template #body="{data}"><b>{{ formatNumber(data.amount) }}</b></template>
        </Column>
        <Column field="currency" header="Валюта" />
        <Column v-if="showAttachments" header="Файлы" header-class="lp-center" body-class="lp-center">
            <template #body="{data}">
                <button v-if="data.attachments_count" type="button" class="lp-file-button" :aria-label="`Файлы ${data.number}: ${data.attachments_count}`" @click="$emit('attachments', data)">
                    <i class="pi pi-paperclip text-xs" aria-hidden="true" />{{ data.attachments_count }}
                </button>
                <span v-else class="text-slate-400">—</span>
            </template>
        </Column>
        <Column header="Действия" header-class="lp-actions" style="width: 7.5rem">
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
                    <span class="font-medium text-slate-600 dark:text-slate-300">({{ groupLabel(data.date) }})</span>
                </span>
                <span class="font-semibold" style="color: var(--lp-group-text)">Итого: {{ groups.get(data.date)?.money }}</span>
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
