<script setup>
import Expenses from "./expenses/Expenses.vue";
import Incomes from "./incomes/Incomes.vue";
import {onBeforeMount, onMounted, reactive, ref, watch} from "vue";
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
const categories = props.mingleData.categories;
const cashbox_id = props.mingleData.cashbox_id;

const form = ref({
    cashbox_id: cashbox_id,
    date: [
        moment().startOf('month').toDate(),
        moment().endOf('month').toDate()
    ],
    year: moment().format('YYYY'),
    month: moment().format('M'),
});
console.log(form.value)

const dates = reactive({
    date_from: moment(form.value.date[0]).format('YYYY-MM-DD'),
    date_to: moment(form.value.date[1]).format('YYYY-MM-DD'),
});

onBeforeMount(() => {
    console.log('cashapp mounted')
    dates.date_from = form.value.date ? form.value.date[0] : null;
    dates.date_to = form.value.date ? form.value.date[1] : null;
    wire.setFilters(
        form.value.year, form.value.month,
        moment(dates.date_from).format('YYYY-MM-DD'),
        moment(dates.date_to).format('YYYY-MM-DD')
    )
        .then(data => {
            console.log(data)
        })
})

const balancesBegin = ref([]);
const balancesEnd = ref([]);
const totalIncome = ref([]);

const fetchBalances = async () => {
    try {
        await wire.setFilters(
            form.value.year, form.value.month,
            moment(dates.date_from).format('YYYY-MM-DD'),
            moment(dates.date_to).format('YYYY-MM-DD')
        );

        const {balances_begin, balances_end, total_income} = await wire.getAllBalances();
        balancesBegin.value = balances_begin;
        balancesEnd.value = balances_end;
        totalIncome.value = total_income;

        console.log(balances_begin.value);
        console.log(balances_end.value);
        console.log(total_income.value);

    } catch (error) {
        console.error('Error fetching balances:', error);
    }
};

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

watch([() => form.value.year, () => form.value.month, () => form.value.date], () => {
    console.log(form.value.date, 'form.value.date')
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
    console.log('Component mounted');
    fetchBalances();
});

onBeforeMount(() => {
    console.log('Component mounted');
    fetchBalances();
});
// wire.filterByYear(form.value.year)
//     .then(data => {
//         console.log(data) // 4
//     })

const years = ref([
    {id: '2021', name: '2021'},
    {id: '2022', name: '2022'},
    {id: '2023', name: '2023'},
    {id: '2024', name: '2024'},
    {id: '2025', name: '2025'},
])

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

        <div class="summary-container grid grid-cols-3 gap-4 justify-items-stretch">

            <div class="shrink summary  overflow-x-auto">

                <div class="grid gap-y-1">

                    <table class="p-datatable-table">
                        <thead>
                        <tr>
                            <th v-if="cashbox_id < 1">Касса</th>
                            <th>{{ formatDate(dates.date_from) }}</th>
                            <th></th>
                            <th>Приход</th>
                            <th></th>
                            <th>Расход</th>
                            <th></th>
                            <th>{{ formatDate(dates.date_from) }}</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody class="p-datatable-tbody">
                        <tr v-for="(balance, index) in balancesEnd" :key="index">
                            <td v-if="cashbox_id < 1">
                                {{ balance.cashbox_name }}
                            </td>
                            <td class="whitespace-nowrap">
                                {{ formatCurrency(balancesBegin[index]?.[1] ?? 0, 0) }} sum
                            </td>
                            <td class="whitespace-nowrap">
                                {{ formatCurrency(balancesBegin[index]?.[2] ?? 0, 0) }}$
                            </td>
                            <td class="whitespace-nowrap">
                                {{ formatCurrency(totalIncome[1] ?? 0, 0) }} sum
                            </td>
                            <td class="whitespace-nowrap">
                                {{ formatCurrency(totalIncome[2] ?? 0, 0) }}$
                            </td>
                            <td class="whitespace-nowrap">
                                {{ formatCurrency(balance[1] ?? 0, 0) }} sum
                            </td>
                            <td class="whitespace-nowrap">
                                {{ formatCurrency(balance[2] ?? 0, 0) }}$
                            </td>
                            <td class="whitespace-nowrap">
                                {{ formatCurrency(balance[1] ?? 0, 0) }} sum
                            </td>
                            <td class="whitespace-nowrap">
                                {{ formatCurrency(balance[2] ?? 0, 0) }}$
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>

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

            <div class="shrink summary  overflow-x-auto">

                <div class="grid gap-y-1">

                    <table class="p-datatable-table">
                        <thead>
                        <tr>
                            <th>Категория</th>
                            <th>Расход</th>
                        </tr>
                        </thead>
                        <tbody class="p-datatable-tbody">
                        <tr v-for="(balance, index) in balancesEnd" :key="index">
                            <td v-if="cashbox_id < 1">
                                {{ balance.cashbox_name }}
                            </td>
                            <td class="whitespace-nowrap">
                                {{ formatCurrency(balance[1] ?? 0, 0) }} sum
                            </td>
                            <td class="whitespace-nowrap">
                                {{ formatCurrency(balance[2] ?? 0, 0) }}$
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tables flex mt-10">

            <Incomes :currencies="currencies" :cashbox_id="cashbox_id" :wire="wire" @loadBalances="fetchBalances()" :date="form.date"/>

            <Divider layout="vertical"/>

            <Expenses :wire="wire" :currencies="currencies" :categories="categories" :cashbox_id="cashbox_id"
                      @loadBalances="fetchBalances()" :date="form.date"/>
        </div>
    </div>

    <Toast/>

</template>


<style>
.outline {
    outline: 1px dotted gray;
}

.summary-container {
    min-height: 200px;
}

</style>
