<script setup>
import Expenses from "./expenses/Expenses.vue";
import Incomes from "./incomes/Incomes.vue";
import {computed, onBeforeMount, onMounted, reactive, ref, watch} from "vue";
import DatePicker from "primevue/datepicker";
import Select from "primevue/select";
import Divider from 'primevue/divider';
import Toast from 'primevue/toast';
import moment from "moment";

// const {wire, mingleData} = props

const props = defineProps({
    wireId: String,
    mingleData: {
        type: Object,
        default: () => ({}),
    },
    wire: Object
})

const wire = props.wire;

const currencies = props.mingleData.currencies;
const cashboxes = props.mingleData.cashboxes;
const categories = props.mingleData.categories;
const cashbox_id = props.mingleData.cashbox_id;
const attachmentRules = props.mingleData.attachment_rules;

const form = ref({
    cashbox_id: cashbox_id,
    date: [
        moment().startOf('month').toDate(),
        moment().endOf('month').toDate()
    ],
    year: moment().format('YYYY'),
    month: moment().format('M'),
});

const dates = reactive({
    date_from: moment(form.value.date[0]).format('YYYY-MM-DD'),
    date_to: moment(form.value.date[1]).format('YYYY-MM-DD'),
});

onBeforeMount(() => {
    // console.log('cashapp mounted')
    dates.date_from = form.value.date ? form.value.date[0] : null;
    dates.date_to = form.value.date ? form.value.date[1] : null;
    wire.setFilters(
        form.value.year, form.value.month,
        moment(dates.date_from).format('YYYY-MM-DD'),
        moment(dates.date_to).format('YYYY-MM-DD')
    )
        .then(data => {
            // console.log(data)
        })
})

const summaries = ref([]);
const totalExpenses = ref([]);
const expenseGrandTotals = computed(() => Object.values(totalExpenses.value).reduce((totals, amounts) => {
    totals[1] += Number(amounts[1] ?? 0);
    totals[2] += Number(amounts[2] ?? 0);

    return totals;
}, {1: 0, 2: 0}));
const sortBy = ref('balance_uzs');
const sortOptions = [
    {value: 'balance_uzs', label: 'Баланс в сумах: по убыванию'},
    {value: 'balance_usd', label: 'Баланс в долларах: по убыванию'},
    {value: 'name', label: 'Название кассы: А–Я'},
    {value: 'sort_order', label: 'Порядок сортировки: по возрастанию'},
];

const fetchBalances = async () => {
    try {
        await wire.setFilters(
            form.value.year, form.value.month,
            moment(dates.date_from).format('YYYY-MM-DD'),
            moment(dates.date_to).format('YYYY-MM-DD')
        );

        summaries.value = await wire.getSummaries(sortBy.value);
        totalExpenses.value = await wire.getTotalExpenses();

        // console.log(summaries.value);

    } catch (error) {
        console.error('Error fetching balances:', error);
    }
};

watch(sortBy, fetchBalances);

const formatDate = (value) => {
    return moment(value).format('DD.MM.YYYY');
};
const formatCurrency = (value, maximumFractionDigits = 2) => {
    return new Intl.NumberFormat('ru-RU', {
        style: 'decimal', // Use 'currency' for currency formatting
        minimumFractionDigits: 0,
        maximumFractionDigits: maximumFractionDigits,
    }).format(value);
};

watch([() => form.value.month, () => form.value.year], ([newMonth, newYear]) => {
    const startOfMonth = moment(`${newYear}-${newMonth}`, "YYYY-M").startOf('month').toDate();
    const endOfMonth = moment(`${newYear}-${newMonth}`, "YYYY-M").endOf('month').toDate();

    form.value.date = [startOfMonth, endOfMonth];

    dates.date_from = moment(startOfMonth).format('YYYY-MM-DD');
    dates.date_to = moment(endOfMonth).format('YYYY-MM-DD');

    wire.setFilters(
        form.value.year,
        form.value.month,
        dates.date_from,
        dates.date_to
    ).then(fetchBalances);
});

watch([() => form.value.year, () => form.value.month, () => form.value.date], () => {
    // console.log(form.value.date, 'form.value.date')
    dates.date_from = form.value.date ? form.value.date[0] : null;
    dates.date_to = form.value.date ? form.value.date[1] : null;
    if (dates.date_to == null) {
        dates.date_to = dates.date_from
    }

    wire.setFilters(
        form.value.year, form.value.month,
        moment(dates.date_from).format('YYYY-MM-DD'),
        moment(dates.date_to).format('YYYY-MM-DD')
    ).then(() => {
        fetchBalances();
    });
});

onMounted(() => {
    // console.log('Component mounted');
    fetchBalances();
});

onBeforeMount(() => {
    // console.log('Component mounted');
    fetchBalances();
});
// wire.filterByYear(form.value.year)
//     .then(data => {
//         console.log(data) // 4
//     })


// Yillar ro'yxatini dinamik generatsiya qilish (begin_year dan current_year gacha)
const beginYear = props.mingleData.begin_year || moment().year();
const currentYear = props.mingleData.current_year || moment().year();
const years = ref(
    Array.from(
        {length: currentYear - beginYear + 1},
        (_, i) => {
            const year = String(beginYear + i);
            return {id: year, name: year};
        }
    )
)

const months = ref([
    {id: '1', name: 'Январь'},
    {id: '2', name: 'Февраль'},
    {id: '3', name: 'Март'},
    {id: '4', name: 'Апрель'},
    {id: '5', name: 'Май'},
    {id: '6', name: 'Июнь'},
    {id: '7', name: 'Июль'},
    {id: '8', name: 'Август'},
    {id: '9', name: 'Сентябрь'},
    {id: '10', name: 'Октябрь'},
    {id: '11', name: 'Ноябрь'},
    {id: '12', name: 'Декабрь'},
])

</script>

<template>

    <div v-bind="$attrs">

        <div>
            <div class="justify-self-center summary-controls">

                <!--                <div class="font-bold">Выбор периода</div>-->

                <!--                <div class="flex gap-1">-->

                <!--                    &lt;!&ndash;                    <div class="flex-1 grid gap-y-1">&ndash;&gt;-->
                <!--                    &lt;!&ndash;                        <label for="integeronly" class="font-bold block text-sm"> Касса</label>&ndash;&gt;-->
                <!--                    &lt;!&ndash;                        <Select v-model="form.cashbox_id" :options="cashboxes" optionLabel="name" optionValue="id"&ndash;&gt;-->
                <!--                    &lt;!&ndash;                                size="small"&ndash;&gt;-->
                <!--                    &lt;!&ndash;                                input-class="w-full"/>&ndash;&gt;-->
                <!--                    &lt;!&ndash;                    </div>&ndash;&gt;-->

                <!--                    <div class="flex-1 grid">-->
                <!--                        <label for="integeronly" class="font-bold block text-sm">По датам</label>-->
                <!--                        <DatePicker v-model="form.date" selectionMode="range" showIcon  fluid iconDisplay="input" size="small"/>-->
                <!--                    </div>-->
                <!--                    &lt;!&ndash;                    <div class="flex-1 grid gap-y-1">&ndash;&gt;-->
                <!--                    &lt;!&ndash;                        <label for="integeronly" class="font-bold block text-sm">До</label>&ndash;&gt;-->
                <!--                    &lt;!&ndash;                        <DatePicker v-model="form.date" showIcon inline fluid iconDisplay="input" size="small"/>&ndash;&gt;-->
                <!--                    &lt;!&ndash;                    </div>&ndash;&gt;-->

                <!--                </div>-->

                <!--                <Divider align="center" type="dotted">-->
                <!--                    или-->
                <!--                </Divider>-->

                <div class="flex gap-1">

                    <!--                    <div class="flex-1 grid gap-y-1">-->
                    <!--                        <label for="integeronly" class="font-bold block text-sm"> Касса</label>-->
                    <!--                        <Select v-model="form.cashbox_id" :options="cashboxes" optionLabel="name" optionValue="id"-->
                    <!--                                size="small"-->
                    <!--                                input-class="w-full"/>-->
                    <!--                    </div>-->

                    <div class="flex-1 grid gap-y-1">
                        <label for="integeronly" class="font-bold block">Год</label>
                        <Select v-model="form.year" :options="years" option-label="name" option-value="id"
                                size="small"
                                input-class="w-full"/>
                    </div>
                    <div class="flex-1 grid gap-y-1">
                        <label for="integeronly" class="font-bold block">Месяц</label>
                        <Select v-model="form.month" :options="months" option-label="name" option-value="id"
                                size="small"
                                input-class="w-full"/>
                    </div>

                    <div class="shrink grid">
                        <label for="integeronly" class="font-bold block">По датам</label>
                        <DatePicker v-model="form.date" selectionMode="range" showIcon fluid iconDisplay="input"
                                    size="small"/>
                    </div>

                </div>
            </div>
        </div>

        <div class="summary-container mt-10 flex justify-between gap-4">

            <div class="shrink summary  overflow-x-auto">

                <div class="grid gap-y-1">

                    <div v-if="cashbox_id < 1" class="grid gap-1 justify-self-start">
                        <label for="cashbox-sort" class="font-bold">Сортировка касс</label>
                        <Select v-model="sortBy" :options="sortOptions" option-label="label" option-value="value"
                                input-id="cashbox-sort" size="small"/>
                    </div>

                    <div class="p-datatable p-component p-datatable-gridlines">
                        <div class="p-datatable-table-container">

                            <table class="p-datatable-table">
                                <thead class="p-datatable-thead">
                                <tr>
                                    <th v-if="cashbox_id < 1" class="p-datatable-header-cell">
                                        <div class="p-datatable-column-header-content">
                                            <span class="p-datatable-column-title">Кассы</span>
                                        </div>
                                    </th>
                                    <th class="p-datatable-header-cell" colspan="2">
                                        <!--                                        <div class="p-datatable-column-header-content">-->
                                        <div class="p-datatable-column-title text-center">
                                            {{ formatDate(dates.date_from) }}
                                        </div>
                                        <div class="text-center">(в начале дня)</div>
                                        <!--                                        </div>-->
                                    </th>
                                    <th class="p-datatable-header-cell" colspan="2">
                                        <!--                                        <div class="p-datatable-column-header-content">-->
                                        <div class="p-datatable-column-title text-center">Приход</div>
                                        <div class="text-center">(общий)</div>
                                        <!--                                        </div>-->
                                    </th>
                                    <th class="p-datatable-header-cell" colspan="2">
                                        <!--                                        <div class="p-datatable-column-header-content">-->
                                        <div class="p-datatable-column-title text-center">Расход</div>
                                        <div class="text-center">(общий)</div>
                                        <!--                                        </div>-->

                                    </th>
                                    <th class="p-datatable-header-cell" colspan="2">
                                        <!--                                        <div class="p-datatable-column-header-content">-->
                                        <div class="p-datatable-column-title text-center">
                                            {{ formatDate(dates.date_to) }}
                                        </div>
                                        <div class="text-center">(в конце дня)</div>
                                        <!--                                        </div>-->

                                    </th>
                                </tr>

                                </thead>
                                <tbody class="p-datatable-tbody">
                                <tr v-for="row in summaries" :key="row.cashbox_id">
                                    <td v-if="cashbox_id < 1">
                                        {{ row.cashbox_name }}
                                    </td>
                                    <td class="whitespace-nowrap !text-right">
                                        {{ formatCurrency(row.balance_begin?.[1] ?? 0, 0) }} sum
                                    </td>
                                    <td class="whitespace-nowrap !text-right">
                                        {{ formatCurrency(row.balance_begin?.[2] ?? 0, 0) }}$
                                    </td>
                                    <td class="whitespace-nowrap !text-right">
                                        {{ formatCurrency(row.income?.[1] ?? 0, 0) }} sum
                                    </td>
                                    <td class="whitespace-nowrap !text-right">
                                        {{ formatCurrency(row.income?.[2] ?? 0, 0) }}$
                                    </td>
                                    <td class="whitespace-nowrap !text-right">
                                        {{ formatCurrency(row.expense?.[1] ?? 0, 0) }} sum
                                    </td>
                                    <td class="whitespace-nowrap !text-right">
                                        {{ formatCurrency(row.expense?.[2] ?? 0, 0) }}$
                                    </td>
                                    <td class="whitespace-nowrap !text-right">
                                        {{ formatCurrency(row.balance_end?.[1] ?? 0, 0) }} sum
                                    </td>
                                    <td class="whitespace-nowrap !text-right">
                                        {{ formatCurrency(row.balance_end?.[2] ?? 0, 0) }}$
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>

            <div class="shrink summary  overflow-x-auto">

                <div class="grid gap-y-1">
                    <div class="p-datatable p-component p-datatable-gridlines">
                        <div class="p-datatable-table-container">
                            <table class="p-datatable-table">
                                <thead class="p-datatable-thead">
                                <tr class="p-datatable-head">
                                    <th class="p-datatable-header-cell">
                                        <div class="p-datatable-column-header-content">
                                            <span class="p-datatable-column-title">Категория</span>
                                        </div>
                                    </th>

                                    <th class="p-datatable-header-cell" colspan="2">
                                        <!--                                        <div class="p-datatable-column-header-content">-->
                                        <div class="p-datatable-column-title text-center">Расход</div>
                                        <!--                                        </div>-->
                                    </th>
                                </tr>
                                </thead>
                                <tbody class="p-datatable-tbody">
                                <tr v-for="(category, index) in categories" :key="index">
                                    <template v-if="totalExpenses[category.id]">
                                        <td>
                                            {{ category.name }}
                                        </td>
                                        <td class="whitespace-nowrap !text-right">
                                            {{ formatCurrency(totalExpenses[category.id]?.[1] ?? 0, 0) }} sum
                                        </td>
                                        <td class="whitespace-nowrap !text-right">
                                            {{ formatCurrency(totalExpenses[category.id]?.[2] ?? 0, 0) }}$
                                        </td>
                                    </template>
                                </tr>
                                <tr v-if="totalExpenses['']">
                                    <td>Без категории</td>
                                    <td class="whitespace-nowrap !text-right">
                                        {{ formatCurrency(totalExpenses['']?.[1] ?? 0, 0) }} sum
                                    </td>
                                    <td class="whitespace-nowrap !text-right">
                                        {{ formatCurrency(totalExpenses['']?.[2] ?? 0, 0) }}$
                                    </td>
                                </tr>

                                </tbody>
                                <tfoot class="p-datatable-tfoot">
                                <tr>
                                    <td class="font-bold">Итого</td>
                                    <td class="whitespace-nowrap !text-right font-bold">
                                        {{ formatCurrency(expenseGrandTotals[1], 0) }} sum
                                    </td>
                                    <td class="whitespace-nowrap !text-right font-bold">
                                        {{ formatCurrency(expenseGrandTotals[2], 0) }}$
                                    </td>
                                </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tables flex mt-10">

            <Incomes :cashbox_id="cashbox_id" :date="form.date" :wire="wire" @loadBalances="fetchBalances()"
                     :currencies="currencies" :cashboxes="cashboxes"/>

            <Divider layout="vertical"/>

            <Expenses :cashbox_id="cashbox_id" :date="form.date" :wire="wire" @loadBalances="fetchBalances()"
                      :currencies="currencies" :cashboxes="cashboxes" :categories="categories"
                      :attachmentRules="attachmentRules"/>
        </div>
    </div>

    <Toast/>

</template>


<style>

.summary-container {
    min-height: 200px;
}

</style>
