<script setup>
import Button from "primevue/button";
import Select from "primevue/select";
import DatePicker from "primevue/datepicker";
import Textarea from "primevue/textarea";
import InputNumber from "primevue/inputnumber";
import moment from "moment";

import {computed, reactive} from "vue";

const props = defineProps({
    currencies: {
        type: Array,
        default: [],
    },
    cashbox_id: Number | String,
    wire: Object
});

const emit = defineEmits(['loadIncomes']);

const form = reactive({
    amount: null,
    currency_id: 1,
    cashbox_id: props.cashbox_id,
    date: new Date(),
    note: null,
});

const clearForm = (values) => {
    form.amount = values.amount ?? null;
    form.currency_id = values.currency_id ?? 1;
    form.cashbox_id = values.cashbox_id ?? props.cashbox_id;
    form.date = values.date ?? new Date();
    form.note = values.note ?? null;
};

const errors = reactive({
    amount: null,
    currency_id: null,
    cashbox_id: null,
    date: null,
    note: null,
});

const clearErrors = () => {
    errors.amount = null;
    errors.currency_id = null;
    errors.cashbox_id = null;
    errors.date = null;
    errors.note = null;
};

const currencyOptions = computed(() =>
    props.currencies.map(currency => ({
        id: currency.id,
        name: currency.name
    }))
);

async function submitForm() {
    errors.amount = form.amount ? null : 'Сумма обязательна';
    errors.currency_id = form.currency_id ? null : 'Валюта обязательна';
    errors.cashbox_id = form.cashbox_id ? null : 'Валюта обязательна';
    errors.date = form.date ? null : 'Дата обязательна';

    const dataToSend = {...form};
    //convert to yyyy-mm-dd format
    if (dataToSend.date) {
        dataToSend.date = moment(dataToSend.date).format('YYYY-MM-DD');
    }

    props.wire.addIncome(dataToSend)
        .then(data => {
            console.log(data)

            if (data === 'success') {
                clearForm({date: form.date, currency_id: form.currency_id})
                clearErrors()
                emit('loadIncomes')
            }
        })
}
</script>

<template>

    <form @submit.prevent="submitForm" class="income-form">

        <div class="grid grid-cols-3 gap-4">
            <!-- Сумма -->
            <div class="grid gap-y-1">
                <label for="integeronly" class="font-bold block text-sm"> Сумма</label>
                <InputNumber v-model="form.amount" inputId="integeronly" fluid size="small"/>
                <div v-if="errors.amount" class="text-red-600 text-sm mt-1">{{ errors.amount }}</div>
            </div>

            <!-- Валюта -->
            <div class="grid gap-y-1">
                <label for="currency" class="font-bold block text-sm"> Валюта</label>
                <Select
                    v-model="form.currency_id"
                    :options="currencyOptions"
                    optionLabel="name"
                    optionValue="id"
                    size="small"
                    input-class="w-full"
                />
                <div v-if="errors.currency_id" class="text-red-600 text-sm mt-1">{{ errors.currency_id }}</div>
            </div>

            <!-- Дата -->
            <div class="grid gap-y-1">
                <label for="date" class="font-bold block text-sm"> Дата</label>
                <DatePicker v-model="form.date" showIcon fluid iconDisplay="input" size="small" dateFormat="dd.mm.yy"/>
                <div v-if="errors.date" class="text-red-600 text-sm mt-1">{{ errors.date }}</div>
            </div>

            <!-- Примечание -->
            <div class="col-span-2 grid gap-y-1">
                <label for="note" class="font-bold block text-sm"> Примечание</label>
                <Textarea v-model="form.note" id="note" rows="1" class="w-full" size="small"/>
                <div v-if="errors.note" class="text-red-600 text-sm mt-1">{{ errors.note }}</div>
            </div>

            <!-- От куда -->
            <!--            <div class="grid gap-y-1">-->
            <!--                <label class="font-bold block text-sm"> Источник</label>-->
            <!--                <div>-->
            <!--                    <i class="pi pi-link" style="font-size: 2.5rem"></i>-->
            <!--                </div>-->
            <!--                Ремонт / Перевод-->
            <!--            </div>-->
        </div>

        <div class="text-right block mt-4">
            <Button type="button" @click="submitForm" label="Добавить" icon="pi pi-plus" size="small"
                    severity="info"/>
        </div>
    </form>
</template>

<style scoped>

</style>
