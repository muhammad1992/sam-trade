<script setup>
import Expenses from "./expenses/Expenses.vue";
import Incomes from "./incomes/Incomes.vue";
import Select from "primevue/select";
import {ref} from "vue";
import DatePicker from "primevue/datepicker";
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

// const message = mingleData.message
//
// console.log(message) // 'Message in a bottle 🍾'
//
// wire.doubleIt(4)
//     .then(data => {
//         console.log(data) // 4
//     })


const form = ref({
    cashbox_id: -1,
    date: new Date(),
})

const cashboxes = ref([
    {
        id: -1,
        name: 'Vse'
    },
    {
        id: 1,
        name: 'Naqd'
    },
    {
        id: 2,
        name: 'Karta'
    },
    {
        id: 3,
        name: 'Bank'
    }
])

</script>

<template>

    <div v-bind="$attrs">

        <div class="summary-container grid grid-cols-3 gap-4 justify-items-stretch">

            <div class="shrink summary  overflow-x-auto">

                <div class="grid gap-y-1">
                    <div class="font-bold block text-center">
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
                <div class="flex gap-1">

                    <div class="flex-1 grid gap-y-1">
                        <label for="integeronly" class="font-bold block text-sm"> Касса</label>
                        <Select v-model="form.cashbox_id" :options="cashboxes" optionLabel="name" optionValue="id"
                                size="small"
                                input-class="w-full"/>
                    </div>

                    <div class="flex-1 grid gap-y-1">
                        <label for="integeronly" class="font-bold block text-sm">Дата от</label>
                        <DatePicker v-model="form.date" showIcon fluid iconDisplay="input" size="small"/>
                    </div>
                    <div class="flex-1 grid gap-y-1">
                        <label for="integeronly" class="font-bold block text-sm">Дата до</label>
                        <DatePicker v-model="form.date" showIcon fluid iconDisplay="input" size="small"/>
                    </div>

                </div>
            </div>

            <div class="shrink summary  overflow-x-auto">

                <div class="grid gap-y-1">
                    <div class="font-bold block text-center">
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

        <div class="tables flex mt-6">

            <Incomes/>

            <Divider layout="vertical"/>

            <Expenses/>
        </div>
    </div>

</template>


<style>
.outline {
    outline: 1px dotted gray;
}

.summary-container {
    height: 200px;
}

</style>
