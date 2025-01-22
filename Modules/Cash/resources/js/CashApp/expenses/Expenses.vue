<script setup>

import Button from "primevue/button";
import IncomesTable from "../incomes/IncomesTable.vue";
import Select from "primevue/select";
import DatePicker from "primevue/datepicker";
import Textarea from "primevue/textarea";
import InputNumber from "primevue/inputnumber";
import {reactive} from "vue";
import axios from "axios";

const props = defineProps({
    expenses: {
        type: Array,
        default: [],
    },
    currencies: {
        type: Array,
        default: [],
    },
    categories: {
        type: Array,
        default: [],
    },
    cashbox_id: Number
});

const form = reactive({
    amount: null,
    currency_id: null,
    category_id: null,
    cashbox_id: props.cashbox_id,
    date: null,
    note: null,
});

const errors = reactive({
    amount: null,
    currency_id: null,
    category_id: null,
    cashbox_id: null,
    date: null,
    note: null,
});

async function submitForm() {
    errors.amount = form.amount ? null : 'Сумма обязательна';
    errors.currency_id = form.currency_id ? null : 'Валюта обязательна';
    errors.category_id = form.category_id ? null : 'Валюта обязательна';
    errors.cashbox_id = form.cashbox_id ? null : 'Валюта обязательна';
    errors.date = form.date ? null : 'Дата обязательна';

    if (!errors.amount && !errors.currency_id && !errors.date) {
        try {
            const response = await axios.post('/expense', {
                ...form,
            });

            console.log('Form successfully submitted:', response.data);

            if (response.data.success) {
                props.incomes.push(response.data.data);
            }

            resetForm();
        } catch (error) {
            console.error('Error submitting form:', error.response?.data || error.message);
        }
    }
}

function resetForm() {
    form.amount = null;
    form.currency_id = null;
    form.category_id = null;
    form.date = null;
    form.note = null;

    Object.keys(errors).forEach(key => {
        errors[key] = null;
    });
}
</script>

<template>

    <div class="expenses flex-1">
        <div class="text-3xl mb-4">Расход</div>


        <form @submit.prevent="submitForm" class="income-form grid grid-cols-3 gap-4">

            <div class="grid gap-y-1">
                <label for="integeronly" class="font-bold block text-sm"> Сумма</label>
                <InputNumber v-model="form.amount" inputId="integeronly" fluid size="small"/>
                <div v-if="errors.amount" class="text-red-600 text-sm mt-1">{{ errors.amount }}</div>
            </div>

            <div class="grid gap-y-1">
                <label for="currency" class="font-bold block text-sm"> Валюта</label>
                <Select v-model="form.currency_id" :options="currencies" optionLabel="name" size="small"
                        input-class="w-full"/>
                <div v-if="errors.currency_id" class="text-red-600 text-sm mt-1">{{ errors.currency_id }}</div>
            </div>

            <div class="grid gap-y-1">
                <label for="currency" class="font-bold block text-sm"> Категория</label>
                <Select v-model="form.category_id" :options="categories" optionLabel="name" size="small"
                        input-class="w-full"/>
                <div v-if="errors.category_id" class="text-red-600 text-sm mt-1">{{ errors.category_id }}</div>
            </div>

            <div class="grid gap-y-1">
                <label for="date" class="font-bold block text-sm"> Дата</label>
                <DatePicker v-model="form.date" showIcon fluid iconDisplay="input" size="small"/>
                <div v-if="errors.date" class="text-red-600 text-sm mt-1">{{ errors.date }}</div>
            </div>

            <div class="col-span-2 grid gap-y-1">
                <label for="note" class="font-bold block text-sm"> Примечание</label>
                <Textarea v-model="form.note" id="note" rows="3" class="w-full" size="small"/>
                <div v-if="errors.note" class="text-red-600 text-sm mt-1">{{ errors.note }}</div>
            </div>

            <div class="grid gap-y-1">
                <label class="font-bold block text-sm"> От куда</label>
                <div>
                    <i class="pi pi-link" style="font-size: 2.5rem"></i>
                </div>
                Zakaz / Klient
            </div>

        </form>

        <div class="text-right pt-4">
            <Button type="button" @click="submitForm" label="Сохранить / Добавить" icon="pi pi-save" size="small" severity="info" />
        </div>


        <div class="mt-8">
            <IncomesTable :incomes="expenses"/>
        </div>
    </div>

</template>

<style scoped>

</style>
