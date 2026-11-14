<script setup>
import {computed} from 'vue'
import Paginator from 'primevue/paginator'
import Select from 'primevue/select'
import {formatNumber} from './format.js'

const props = defineProps({
    total: {type: Number, required: true},
    noun: {type: String, default: 'записей'},
})
const first = defineModel('first', {type: Number, required: true})
const rows = defineModel('rows', {type: Number, required: true})
const pageSizes = [10, 25, 50, 100]
const shown = computed(() => props.total
    ? `${formatNumber(first.value + 1)}–${formatNumber(Math.min(first.value + rows.value, props.total))}`
    : '0')
</script>

<template>
    <footer class="inv-table-footer">
        <span class="text-sm text-slate-600 dark:text-slate-300">Показано {{ shown }} из <b>{{ formatNumber(total) }}</b> {{ noun }}</span>
        <div class="flex flex-wrap items-center gap-2">
            <slot name="totals" />
        </div>
        <div class="inv-no-print flex flex-wrap items-center gap-4">
            <Paginator v-if="total > rows" :first="first" :rows="rows" :total-records="total" template="PrevPageLink PageLinks NextPageLink" @page="event => first = event.first" />
            <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                На странице:
                <Select v-model="rows" :options="pageSizes" size="small" aria-label="Записей на странице" />
            </label>
        </div>
    </footer>
</template>
