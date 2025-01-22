<script setup>
import InputNumber from 'primevue/inputnumber';
import Select from 'primevue/select';
import DatePicker from 'primevue/datepicker';
import Textarea from 'primevue/textarea';
import Button from 'primevue/button';
import IncomesTable from "./IncomesTable.vue";
import {ref} from "vue";
import Divider from 'primevue/divider';

const form = ref({
    amount: null,
    currency_id: null,
    date: null,
    note: null,
})

const props = defineProps({
    incomes: {
        type: Array,
        default: [],
    }
})

const currencies = ref([
    {
        id: 1,
        name: 'UZS'
    },
    {
        id: 2,
        name: 'USD'
    },
    {
        id: 3,
        name: 'RUB'
    }
])

</script>

<template>

    <div class="incomes flex-1">
        <div class="text-3xl mb-4">Приход</div>

        <div class="income-form grid grid-cols-3 gap-4">

            <div class="grid gap-y-1">
                <label for="integeronly" class="font-bold block text-sm"> Сумма</label>
                <InputNumber v-model="form.amount" inputId="integeronly" fluid size="small"/>
            </div>

            <div class="grid gap-y-1">
                <label for="integeronly" class="font-bold block text-sm"> Валюта</label>
                <Select v-model="form.currency_id" :options="currencies" optionLabel="name" size="small"
                        input-class="w-full"/>
            </div>

            <div class="grid gap-y-1">
                <label for="integeronly" class="font-bold block text-sm"> Дата</label>
                <DatePicker v-model="form.date" showIcon fluid iconDisplay="input" size="small"/>
            </div>

            <div class="col-span-2 grid gap-y-1">
                <label for="integeronly" class="font-bold block text-sm"> Примечание</label>
                <Textarea v-model="form.note" rows="3" class="w-full" size="small"/>
            </div>

            <div class="grid gap-y-1">
                <label for="integeronly" class="font-bold block text-sm"> От куда</label>

                <div>
                    <i class="pi pi-link" style="font-size: 2.5rem"></i>
                </div>
                Zakaz / Klient
            </div>

        </div>

        <div class="text-right pt-4">
            <Button label="Сохранить / Добавить" icon="pi pi-save" size="small" severity="info"/>
        </div>


        <div class="mt-8">
            <IncomesTable :incomes="props.incomes"/>
        </div>
    </div>

</template>

<style scoped>

</style>
