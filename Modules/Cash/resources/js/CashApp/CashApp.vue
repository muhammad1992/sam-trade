<script setup>
import Expenses from "./expenses/Expenses.vue";
import Incomes from "./incomes/Incomes.vue";
import {onMounted, ref} from "vue";
import DatePicker from "primevue/datepicker";
import Select from "primevue/select";
import Divider from 'primevue/divider';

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

const incomes = ref([]);
const expenses = ref([]);
// const cashboxes = props.mingleData.cashboxes;
const currencies = props.mingleData.currencies;
const categories = props.mingleData.categories;
const cashbox_id = props.mingleData.cashbox_id;

//
// wire.doubleIt(4)
//     .then(data => {
//         console.log(data) // 4
//     })

const form = ref({
    cashbox_id: cashbox_id,
    date: new Date(),
    year: '2025',
    month: 1,
})
console.log(form.value)

onMounted(() => {
    wire.setFilters(form.value.year, form.value.month)
        .then(data => {
            console.log(data) // 4
            incomes.value = data.incomes
            expenses.value = data.expenses
        })
})

// wire.filterByYear(form.value.year)
//     .then(data => {
//         console.log(data) // 4
//     })

const years = ref([
    {id: 2021, name: '2021'},
    {id: 2022, name: '2022'},
    {id: 2023, name: '2023'},
    {id: 2024, name: '2024'},
    {id: 2025, name: '2025'},
])

const months = ref([
    {id: 1, name: 'Январь'},
    {id: 2, name: 'Февраль'},
    {id: 3, name: 'Март'},
    {id: 4, name: 'Апрель'},
    {id: 5, name: 'Май'},
    {id: 6, name: 'Июнь'},
    {id: 7, name: 'Июль'},
    {id: 8, name: 'Август'},
    {id: 9, name: 'Сентябрь'},
    {id: 10, name: 'Октябрь'},
    {id: 11, name: 'Ноябрь'},
    {id: 12, name: 'Декабрь'},
])

</script>

<template>

    <div v-bind="$attrs">

        <div class="summary-container grid grid-cols-3 gap-4 justify-items-stretch">

            <div class="shrink summary  overflow-x-auto">

                <div class="grid gap-y-1">
                    <div class="font-bold block">
                        Баланс на 31.12.2024
                    </div>

                    <table class="p-datatable-table">
                        <tbody class="p-datatable-tbody">
                        <tr class="p-row-even">
                            <td>Naqd</td>
                            <td class="whitespace-nowrap">85 000 000 sum</td>
                            <td>3000$</td>
                        </tr>
                        <tr class="p-row-odd">
                            <td>Karta</td>
                            <td colspan="2" class="whitespace-nowrap">65 000 000 sum</td>
                        </tr>
                        <tr class="p-row-even">
                            <td>Bank</td>
                            <td colspan="2" class="whitespace-nowrap">150 000 000 sum</td>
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
                        <Select v-model="form.year" :options="years" option-label="id" option-value="name"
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
                    <div class="font-bold block">
                        Баланс на 31.12.2024
                    </div>

                    <table class="p-datatable-table">
                        <tbody class="p-datatable-tbody">
                        <tr class="p-row-even">
                            <td>Naqd</td>
                            <td class="whitespace-nowrap">85 000 000 sum</td>
                            <td>3000$</td>
                        </tr>
                        <tr class="p-row-odd">
                            <td>Karta</td>
                            <td colspan="2" class="whitespace-nowrap">65 000 000 sum</td>
                        </tr>
                        <tr class="p-row-even">
                            <td>Bank</td>
                            <td colspan="2" class="whitespace-nowrap">150 000 000 sum</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tables flex mt-10">

            <Incomes :incomes="incomes" :currencies="currencies" :cashbox_id="cashbox_id"/>

            <Divider layout="vertical"/>

            <Expenses :expenses="expenses" :categories="categories" :cashbox_id="cashbox_id"/>
        </div>
    </div>

</template>


<style>
.outline {
    outline: 1px dotted gray;
}

.summary-container {
    min-height: 200px;
}

</style>
