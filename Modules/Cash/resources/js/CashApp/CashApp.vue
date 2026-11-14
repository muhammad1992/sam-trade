<script setup>
import {computed, onMounted, ref, watch} from 'vue';
import DatePicker from 'primevue/datepicker';
import Select from 'primevue/select';
import Dialog from 'primevue/dialog';
import Toast from 'primevue/toast';
import moment from 'moment';
import IncomesTable from './incomes/IncomesTable.vue';
import ExpensesTable from './expenses/ExpensesTable.vue';
import IncomeCreateForm from './incomes/IncomeCreateForm.vue';
import ExpenseCreateForm from './expenses/ExpenseCreateForm.vue';

const props = defineProps({
    wireId: String,
    mingleData: {type: Object, default: () => ({})},
    wire: Object,
});

const {currencies = [], cashboxes = [], categories = [], cashbox_id = -1, attachment_rules: attachmentRules} = props.mingleData;
const cashboxCategory = ref(props.mingleData.cashbox_category_id ?? -1);
const cashboxCategoryOptions = [{id: -1, name: 'Все'}, ...(props.mingleData.cashbox_categories ?? [])];
const changingCategory = ref(false);
const changeCashboxCategory = async value => {
    const previousCategory = cashboxCategory.value;
    cashboxCategory.value = value;
    changingCategory.value = true;
    try {
        await props.wire.$parent.$set('cashbox_category_id', value);
    } catch (error) {
        cashboxCategory.value = previousCategory;
        loadError.value = 'Не удалось изменить категорию касс. Попробуйте ещё раз.';
        console.error('Unable to change cashbox category:', error);
    } finally {
        changingCategory.value = false;
    }
};
const form = ref({
    year: String(moment().year()),
    month: String(moment().month() + 1),
    date: [moment().startOf('month').toDate(), moment().endOf('month').toDate()],
});
const beginYear = props.mingleData.begin_year || moment().year();
const currentYear = props.mingleData.current_year || moment().year();
const years = Array.from({length: currentYear - beginYear + 1}, (_, index) => ({id: String(beginYear + index), name: String(beginYear + index)}));
const months = ['Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь']
    .map((name, index) => ({id: String(index + 1), name}));
const sortBy = ref('balance_uzs');
const sortOptions = [
    {value: 'balance_uzs', label: 'Баланс в сумах: по убыванию'},
    {value: 'balance_usd', label: 'Баланс в долларах: по убыванию'},
    {value: 'name', label: 'Название кассы: А–Я'},
    {value: 'sort_order', label: 'Порядок сортировки: по возрастанию'},
];
const summaries = ref([]);
const totalExpenses = ref({});
const incomes = ref([]);
const expenses = ref([]);
const loading = ref(true);
const loadError = ref('');
const appliedDates = ref([...form.value.date]);
const transactionDialog = ref(null);
const createDialog = ref(null);
const selectedCashbox = ref(cashbox_id > 0 ? cashbox_id : null);
const activeCashbox = ref(cashbox_id > 0 ? Number(cashbox_id) : null);
const activeCashboxName = computed(() => cashboxes.find(cashbox => Number(cashbox.id) === activeCashbox.value)?.name);
const selectCashbox = id => {
    if (cashbox_id > 0) {
        return;
    }
    activeCashbox.value = activeCashbox.value === id ? null : id;
};
const filteredIncomes = computed(() => activeCashbox.value === null ? incomes.value : incomes.value.filter(row => Number(row.cashbox_id) === activeCashbox.value));
const filteredExpenses = computed(() => activeCashbox.value === null ? expenses.value : expenses.value.filter(row => Number(row.cashbox_id) === activeCashbox.value));
const summaryFields = ['balance_begin', 'income', 'expense', 'balance_end'];
const totals = computed(() => summaries.value.reduce((result, row) => {
    for (const field of summaryFields) {
        for (const currency of [1, 2]) {
            result[field][currency] += Number(row[field]?.[currency] ?? 0);
        }
    }
    return result;
}, Object.fromEntries(summaryFields.map(field => [field, {1: 0, 2: 0}]))));
const selectedTotals = computed(() => activeCashbox.value === null ? totals.value : summaries.value.find(row => Number(row.cashbox_id) === activeCashbox.value));
const formatDate = value => moment(value).format('DD.MM.YYYY');
const formatCurrency = value => new Intl.NumberFormat('ru-RU', {maximumFractionDigits: 2}).format(value ?? 0);
const cards = computed(() => [
    {field: 'balance_begin', label: `Остаток на ${formatDate(appliedDates.value[0])}`, icon: 'pi-clone', tone: 'blue'},
    {field: 'income', label: 'Приход (поступления)', icon: 'pi-arrow-down', tone: 'green'},
    {field: 'expense', label: 'Расход (выдачи)', icon: 'pi-arrow-up', tone: 'red'},
    {field: 'balance_end', label: `Остаток на ${formatDate(appliedDates.value[1])}`, icon: 'pi-database', tone: 'purple'},
]);
const filteredExpenseTotals = computed(() => {
    if (activeCashbox.value === null) {
        return totalExpenses.value;
    }
    return filteredExpenses.value.filter(row => row.source === 'expenses').reduce((result, row) => {
        const categoryId = row.category_id ?? '';
        result[categoryId] ??= {};
        result[categoryId][row.currency_id] = (result[categoryId][row.currency_id] ?? 0) + Number(row.amount);
        return result;
    }, {});
});
const expenseRows = computed(() => Object.entries(filteredExpenseTotals.value).map(([id, amounts]) => ({
    id,
    name: categories.find(category => String(category.id) === id)?.name ?? 'Без категории',
    uzs: Number(amounts[1] ?? 0),
    usd: Number(amounts[2] ?? 0),
})));
const expenseGrandTotals = computed(() => expenseRows.value.reduce((result, row) => ({uzs: result.uzs + row.uzs, usd: result.usd + row.usd}), {uzs: 0, usd: 0}));
const recentSections = computed(() => [
    {type: 'income', title: 'Последние поступления (Приход)', rows: filteredIncomes.value.slice(0, 10), icon: 'pi-arrow-down', tone: 'green'},
    {type: 'expense', title: 'Последние расходы (Расход)', rows: filteredExpenses.value.slice(0, 10), icon: 'pi-arrow-up', tone: 'red'},
]);
const categoryColors = ['#2463eb', '#f59e0b', '#dc2626', '#159669', '#c4499e', '#fb715c', '#ffac7c'];
let refreshQueue = Promise.resolve();
let refreshVersion = 0;

const fetchBalances = () => {
    if (!form.value.date?.[0] || !form.value.date?.[1]) {
        return Promise.resolve();
    }
    const version = ++refreshVersion;
    const period = [...form.value.date];
    const {year, month} = form.value;
    const sort = sortBy.value;
    loading.value = true;
    loadError.value = '';
    refreshQueue = refreshQueue.then(async () => {
        if (version !== refreshVersion) {
            return;
        }
        try {
            await props.wire.setFilters(year, month, moment(period[0]).format('YYYY-MM-DD'), moment(period[1]).format('YYYY-MM-DD'));
            const [balances, categoryTotals, incomeData, expenseData] = await Promise.all([
                props.wire.getSummaries(sort), props.wire.getTotalExpenses(), props.wire.loadIncomes(), props.wire.loadExpenses(),
            ]);
            if (version !== refreshVersion) {
                return;
            }
            summaries.value = balances;
            totalExpenses.value = categoryTotals;
            incomes.value = incomeData.incomes;
            expenses.value = expenseData.expenses;
            appliedDates.value = period;
        } catch (error) {
            console.error('Unable to load cash dashboard:', error);
            if (version === refreshVersion) {
                loadError.value = 'Не удалось загрузить данные касс. Попробуйте ещё раз.';
            }
        } finally {
            if (version === refreshVersion) {
                loading.value = false;
            }
        }
    });
    return refreshQueue;
};

watch([() => form.value.year, () => form.value.month], ([year, month]) => {
    const date = moment(`${year}-${month}`, 'YYYY-M');
    form.value.date = [date.clone().startOf('month').toDate(), date.clone().endOf('month').toDate()];
});
watch([() => form.value.date, sortBy], fetchBalances);
onMounted(fetchBalances);

const openCreate = type => {
    selectedCashbox.value = activeCashbox.value;
    createDialog.value = type;
};
const transactionSaved = () => {
    createDialog.value = null;
    return fetchBalances();
};
const exportCsv = () => {
    const header = ['Касса', ...cards.value.flatMap(card => [`${card.label} (UZS)`, `${card.label} (USD)`])];
    const rows = summaries.value.map(row => [row.cashbox_name, ...summaryFields.flatMap(field => [row[field]?.[1] ?? 0, row[field]?.[2] ?? 0])]);
    rows.push(['Итого', ...summaryFields.flatMap(field => [totals.value[field][1], totals.value[field][2]])]);
    const escapeCell = value => `"${String(value).replace(/^[=+@\-\t\r]/, "'$&").replaceAll('"', '""')}"`;
    const csv = '\uFEFF' + [header, ...rows].map(row => row.map(escapeCell).join(';')).join('\r\n');
    const url = URL.createObjectURL(new Blob([csv], {type: 'text/csv;charset=utf-8;'}));
    const link = document.createElement('a');
    link.href = url;
    link.download = `cash-${moment(appliedDates.value[0]).format('YYYY-MM-DD')}-${moment(appliedDates.value[1]).format('YYYY-MM-DD')}.csv`;
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
};
</script>

<template>
    <div class="cash-dashboard flex min-w-0 flex-col gap-4 text-slate-900 dark:text-slate-100" :aria-busy="loading">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm dark:bg-blue-500">
                    <svg class="size-8" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M2.273 5.625A4.483 4.483 0 0 1 5.25 4.5h13.5c1.141 0 2.183.425 2.977 1.125A3 3 0 0 0 18.75 3H5.25a3 3 0 0 0-2.977 2.625ZM2.273 8.625A4.483 4.483 0 0 1 5.25 7.5h13.5c1.141 0 2.183.425 2.977 1.125A3 3 0 0 0 18.75 6H5.25a3 3 0 0 0-2.977 2.625ZM5.25 9a3 3 0 0 0-3 3v6a3 3 0 0 0 3 3h13.5a3 3 0 0 0 3-3v-6a3 3 0 0 0-3-3H15a.75.75 0 0 0-.75.75 2.25 2.25 0 0 1-4.5 0A.75.75 0 0 0 9 9H5.25Z"/>
                    </svg>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Касса</h1>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Движение денежных средств по кассам</p>
                </div>
            </div>
            <div class="cash-filters flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <label for="cash-category" class="text-sm font-semibold">Категория:</label>
                    <Select :model-value="cashboxCategory" :options="cashboxCategoryOptions" option-label="name" option-value="id"
                            input-id="cash-category" size="small" :disabled="changingCategory"
                            @update:model-value="changeCashboxCategory"/>
                </div>
                <div class="flex items-center gap-2">
                    <label for="cash-year" class="text-sm font-semibold">Год:</label>
                    <Select v-model="form.year" :options="years" option-label="name" option-value="id" input-id="cash-year" size="small"/>
                </div>
                <div class="flex items-center gap-2">
                    <label for="cash-month" class="text-sm font-semibold">Месяц:</label>
                    <Select v-model="form.month" :options="months" option-label="name" option-value="id" input-id="cash-month" size="small"/>
                </div>
                <div class="flex min-w-0 items-center gap-2">
                    <label for="cash-period" class="text-sm font-semibold">Период:</label>
                    <DatePicker v-model="form.date" input-id="cash-period" selection-mode="range" date-format="dd.mm.yy" show-icon icon-display="input" size="small" :manual-input="false"/>
                </div>
            </div>
        </header>

        <div v-if="loadError" role="alert" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-200">
            {{ loadError }}
            <button type="button" class="font-semibold underline" @click="fetchBalances">Повторить</button>
        </div>
        <p v-if="loading" role="status" class="text-sm text-slate-500">Обновление данных…</p>
        <div class="flex flex-wrap items-center gap-3 text-sm">
            <span role="status" class="font-semibold">{{ activeCashboxName ? `Касса: ${activeCashboxName}` : 'Все кассы' }}</span>
            <button v-if="activeCashbox !== null && !(cashbox_id > 0)" type="button" class="text-blue-600 hover:underline dark:text-blue-400" @click="selectCashbox(null)">Все кассы</button>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article v-for="card in cards" :key="card.field" class="cash-stat flex items-center gap-4 rounded-xl border p-4" :class="`cash-tone-${card.tone}`">
                <span class="cash-icon"><i :class="['pi', card.icon]" aria-hidden="true"/></span>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-600 dark:text-slate-300">{{ card.label }}</p>
                    <p class="cash-stat-amount font-bold tracking-tight text-slate-950 dark:text-white">{{ formatCurrency(selectedTotals?.[card.field]?.[1]) }} <span class="text-base">sum</span></p>
                    <p class="text-sm text-slate-600 dark:text-slate-300">{{ formatCurrency(selectedTotals?.[card.field]?.[2]) }} USD</p>
                </div>
            </article>
        </div>

        <div class="cash-main-grid grid items-start gap-4">
            <section class="cash-panel min-w-0 p-3" aria-label="Движение денежных средств по кассам">
                <div class="flex flex-wrap items-center justify-end gap-3 pb-3">
                    <p class="mr-auto text-xs text-slate-500 dark:text-slate-400">Нажмите на строку, чтобы выбрать кассу</p>
                    <Select v-model="sortBy" :options="sortOptions" option-label="label" option-value="value" aria-label="Сортировка касс" size="small" class="max-w-full"/>
                    <button type="button" class="cash-export flex items-center gap-2 rounded-md border px-3 py-2 text-xs font-semibold" :disabled="loading || !!loadError || !summaries.length" @click="exportCsv">
                        <i class="pi pi-file-excel text-base text-green-700" aria-hidden="true"/> Экспорт в Excel (CSV)
                    </button>
                </div>
                <div class="overflow-x-auto rounded-lg">
                    <table class="cash-table cash-summary w-full">
                        <thead>
                            <tr>
                                <th rowspan="2" scope="col" class="cash-name">Касса</th>
                                <th v-for="card in cards" :key="card.field" colspan="2" scope="colgroup">{{ card.field === 'income' ? 'Приход' : card.field === 'expense' ? 'Расход' : card.label }}</th>
                            </tr>
                            <tr>
                                <template v-for="field in summaryFields" :key="field">
                                    <th scope="col">Сум (UZS)</th><th scope="col">USD</th>
                                </template>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in summaries" :key="row.cashbox_id" class="cash-selectable" tabindex="0"
                                :aria-selected="activeCashbox === Number(row.cashbox_id)"
                                @click="selectCashbox(Number(row.cashbox_id))"
                                @keydown.enter.prevent="selectCashbox(Number(row.cashbox_id))"
                                @keydown.space.prevent="selectCashbox(Number(row.cashbox_id))">
                                <th scope="row" class="cash-name font-medium"><span class="inline-flex items-center gap-2"><i class="pi pi-wallet text-slate-500" aria-hidden="true"/>{{ row.cashbox_name }}</span></th>
                                <template v-for="field in summaryFields" :key="field">
                                    <td>{{ formatCurrency(row[field]?.[1]) }}</td><td>{{ formatCurrency(row[field]?.[2]) }}</td>
                                </template>
                            </tr>
                            <tr v-if="!summaries.length"><td colspan="9" class="cash-empty">{{ loading ? 'Загрузка касс…' : 'Нет движений за выбранный период' }}</td></tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th scope="row" class="cash-name">Итого</th>
                                <template v-for="field in summaryFields" :key="field">
                                    <td>{{ formatCurrency(totals[field][1]) }}</td><td>{{ formatCurrency(totals[field][2]) }}</td>
                                </template>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <aside class="flex min-w-0 flex-col gap-4">
                <section class="cash-panel p-3">
                    <h3 class="flex items-center gap-2 pb-3 text-sm font-bold"><span class="cash-small-icon cash-tone-blue"><i class="pi pi-chart-pie" aria-hidden="true"/></span>Расходы по категориям</h3>
                    <ul class="flex flex-col">
                        <li v-for="(row, index) in expenseRows" :key="row.id" class="cash-category flex items-center justify-between gap-3 py-2 text-xs">
                            <span class="flex min-w-0 items-center gap-3"><span class="size-2.5 shrink-0 rounded-full" :style="{backgroundColor: categoryColors[index % categoryColors.length]}"/>{{ row.name }}</span>
                            <span class="shrink-0 text-right font-semibold tabular-nums">{{ formatCurrency(row.uzs) }} sum<span v-if="row.usd" class="block text-slate-500 dark:text-slate-400">{{ formatCurrency(row.usd) }} USD</span></span>
                        </li>
                        <li v-if="!expenseRows.length" class="py-5 text-center text-sm text-slate-500">Нет расходов за выбранный период</li>
                    </ul>
                    <div class="cash-total flex items-center justify-between gap-3 rounded-md p-2 text-xs font-bold">
                        <span>Итого</span><span class="text-right tabular-nums">{{ formatCurrency(expenseGrandTotals.uzs) }} sum<span v-if="expenseGrandTotals.usd" class="block">{{ formatCurrency(expenseGrandTotals.usd) }} USD</span></span>
                    </div>
                </section>
                <section class="cash-panel flex flex-col gap-3 p-3">
                    <h3 class="flex items-center gap-2 text-sm font-bold"><span class="cash-small-icon cash-tone-blue"><i class="pi pi-bolt" aria-hidden="true"/></span>Быстрые действия</h3>
                    <button type="button" class="cash-quick cash-tone-green flex items-center gap-3 rounded-lg border p-3 text-left text-sm font-bold" :disabled="!cashboxes.length" @click="openCreate('income')"><i class="pi pi-arrow-down" aria-hidden="true"/>Приход в кассу</button>
                    <button type="button" class="cash-quick cash-tone-red flex items-center gap-3 rounded-lg border p-3 text-left text-sm font-bold" :disabled="!cashboxes.length" @click="openCreate('expense')"><i class="pi pi-arrow-up" aria-hidden="true"/>Расход из кассы</button>
                </section>
            </aside>
        </div>

        <div class="grid min-w-0 grid-cols-1 gap-4 xl:grid-cols-2">
            <section v-for="section in recentSections" :key="section.type" class="cash-panel min-w-0 p-3">
                <div class="flex items-center justify-between gap-3 pb-3">
                    <h3 class="flex items-center gap-2 text-sm font-bold"><span class="cash-small-icon" :class="`cash-tone-${section.tone}`"><i :class="['pi', section.icon]" aria-hidden="true"/></span>{{ section.title }}</h3>
                    <button type="button" class="shrink-0 text-xs font-medium text-blue-600 hover:underline dark:text-blue-400" @click="transactionDialog = section.type">Смотреть все <i class="pi pi-arrow-right text-xs" aria-hidden="true"/></button>
                </div>
                <div class="overflow-x-auto rounded-lg">
                    <table class="cash-table cash-recent w-full">
                        <thead><tr><th scope="col">Дата</th><th v-if="section.type === 'expense'" scope="col">Категория</th><th scope="col" class="text-right">Сумма</th><th scope="col">Валюта</th><th scope="col">Примечание</th><th scope="col">Касса</th></tr></thead>
                        <tbody>
                            <tr v-for="row in section.rows" :key="`${row.source}-${row.id}`">
                                <td class="whitespace-nowrap">{{ formatDate(row.date) }}</td>
                                <td v-if="section.type === 'expense'">{{ row.category?.name ?? '—' }}</td>
                                <td class="whitespace-nowrap text-right font-medium">{{ formatCurrency(row.amount) }}</td>
                                <td>{{ row.currency?.name ?? '—' }}</td>
                                <td class="cash-note" :title="row.note">{{ row.note || '—' }}</td>
                                <td>{{ row.cashbox?.name ?? '—' }}</td>
                            </tr>
                            <tr v-if="!section.rows.length"><td :colspan="section.type === 'expense' ? 6 : 5" class="cash-empty">{{ loading ? 'Загрузка операций…' : 'Нет операций за выбранный период' }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <Dialog :visible="!!transactionDialog" @update:visible="value => { if (!value) transactionDialog = null }" :header="transactionDialog === 'income' ? 'Все поступления' : 'Все расходы'" modal class="w-[96vw] max-w-7xl">
            <IncomesTable v-if="transactionDialog === 'income'" :incomes="filteredIncomes" :currencies="currencies" :cashboxes="cashboxes" :cashbox_id="activeCashbox ?? -1" :wire="wire" @loadIncomes="fetchBalances"/>
            <ExpensesTable v-if="transactionDialog === 'expense'" :expenses="filteredExpenses" :currencies="currencies" :cashboxes="cashboxes" :categories="categories" :cashbox_id="activeCashbox ?? -1" :attachmentRules="attachmentRules" :wire="wire" @loadExpenses="fetchBalances"/>
        </Dialog>
        <Dialog :visible="!!createDialog" @update:visible="value => { if (!value) createDialog = null }" :header="createDialog === 'income' ? 'Приход в кассу' : 'Расход из кассы'" modal class="w-[95vw] max-w-2xl">
            <div class="flex flex-col gap-5">
                <div class="flex flex-col gap-2">
                    <label for="transaction-cashbox" class="text-sm font-semibold">Касса</label>
                    <Select v-model="selectedCashbox" :options="cashboxes" option-label="name" option-value="id" input-id="transaction-cashbox" placeholder="Выберите кассу" :disabled="cashbox_id > 0"/>
                </div>
                <IncomeCreateForm v-if="createDialog === 'income' && selectedCashbox" :key="`income-${selectedCashbox}`" :cashbox_id="selectedCashbox" :currencies="currencies" :wire="wire" @loadIncomes="transactionSaved"/>
                <ExpenseCreateForm v-if="createDialog === 'expense' && selectedCashbox" :key="`expense-${selectedCashbox}`" :cashbox_id="selectedCashbox" :currencies="currencies" :categories="categories" :attachmentRules="attachmentRules" :wire="wire" @loadExpenses="transactionSaved"/>
            </div>
        </Dialog>
        <Toast/>
    </div>
</template>

<style scoped>
.cash-dashboard { --cash-border: #e5ecf6; --cash-heading: #f3f6fc; --cash-total: #e7f0fe; }
.cash-panel { border: 1px solid var(--cash-border); border-radius: 12px; background: #fff; box-shadow: 0 2px 5px #16356c03; }
.cash-tone-blue { --cash-accent: #0866ff; --cash-tint: #e9f2ff; --cash-edge: #dceaff; }
.cash-tone-green { --cash-accent: #008c2b; --cash-tint: #ecfbf4; --cash-edge: #d9f4e8; }
.cash-tone-red { --cash-accent: #d90919; --cash-tint: #fff0f2; --cash-edge: #ffe0e6; }
.cash-tone-purple { --cash-accent: #7c16ed; --cash-tint: #f3efff; --cash-edge: #e8e0ff; }
.cash-stat, .cash-quick { background: linear-gradient(115deg, white, var(--cash-tint)); border-color: var(--cash-edge); color: var(--cash-accent); }
.cash-stat-amount { font-size: clamp(1rem, 1.4vw, 1.35rem); overflow-wrap: anywhere; }
.cash-icon, .cash-small-icon { display: inline-flex; flex-shrink: 0; align-items: center; justify-content: center; color: var(--cash-accent); background: var(--cash-tint); border-radius: 12px; }
.cash-icon { width: 48px; height: 48px; font-size: 24px; }
.cash-stat .cash-icon { background: color-mix(in srgb, var(--cash-accent) 13%, transparent); }
.cash-small-icon { width: 26px; height: 26px; border-radius: 8px; }
.cash-table { border-collapse: collapse; font-size: 12px; font-variant-numeric: tabular-nums; }
.cash-table thead { background: var(--cash-heading); }
.cash-table th, .cash-table td { padding: 9px 10px; border-bottom: 1px solid var(--cash-border); }
.cash-summary { min-width: 900px; }
.cash-summary thead th { text-align: center; white-space: nowrap; }
.cash-summary thead tr:first-child th { border-bottom: 0; }
.cash-summary thead tr:nth-child(2) th { font-weight: 500; color: #536583; padding-top: 4px; }
.cash-summary td { text-align: right; white-space: nowrap; }
.cash-summary .cash-name { text-align: left; min-width: 170px; }
.cash-table tfoot, .cash-total { background: var(--cash-total); font-weight: 700; }
.cash-table tbody tr:last-child > * { border-bottom: 0; }
.cash-table tbody tr:hover { background: var(--cash-heading); }
.cash-selectable { cursor: pointer; }
.cash-table tbody .cash-selectable[aria-selected="true"] { background: var(--cash-total); box-shadow: inset 3px 0 #2563eb; }
.cash-selectable:focus-visible { outline: 2px solid #2563eb; outline-offset: -2px; }
.cash-recent th { text-align: left; white-space: nowrap; }
.cash-recent .text-right { text-align: right; }
.cash-note { max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.cash-table .cash-empty { padding: 32px 12px; text-align: center; color: #64748b; }
.cash-category + .cash-category { border-top: 1px solid var(--cash-border); }
.cash-export { border-color: var(--cash-border); }
.cash-dashboard button { cursor: pointer; transition: filter .15s; }
.cash-dashboard button:hover { filter: brightness(.97); }
.cash-dashboard button:focus-visible { outline: 2px solid #2563eb; outline-offset: 3px; }
.cash-dashboard button:disabled { cursor: not-allowed; opacity: .5; }
.cash-filters :deep(.p-datepicker-input) { width: 230px; }
.dark .cash-dashboard { --cash-border: #334155; --cash-heading: #202d42; --cash-total: #203655; }
.dark .cash-panel { background: #182235; }
.dark .cash-stat, .dark .cash-quick { background: color-mix(in srgb, var(--cash-accent) 12%, #182235); border-color: color-mix(in srgb, var(--cash-accent) 24%, #334155); }
.dark .cash-icon, .dark .cash-small-icon { background: color-mix(in srgb, var(--cash-accent) 18%, #182235); }
.dark .cash-tone-blue { --cash-accent: #70aaff; }
.dark .cash-tone-green { --cash-accent: #65df93; }
.dark .cash-tone-red { --cash-accent: #ff8794; }
.dark .cash-tone-purple { --cash-accent: #bb94ff; }
.dark .cash-summary thead tr:nth-child(2) th { color: #a7b8d3; }
@media (min-width: 1280px) { .cash-main-grid { grid-template-columns: minmax(0, 1fr) 310px; } }
@media (max-width: 640px) { .cash-filters { width: 100%; } .cash-filters :deep(.p-datepicker-input) { width: 205px; } }
</style>
