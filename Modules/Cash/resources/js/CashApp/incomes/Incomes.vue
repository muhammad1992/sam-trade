<script setup>
import InputNumber from 'primevue/inputnumber';
import Select from 'primevue/select';
import DatePicker from 'primevue/datepicker';
import Textarea from 'primevue/textarea';
import Button from 'primevue/button';
import IncomesTable from "./IncomesTable.vue";
import {computed, onMounted, reactive, ref} from 'vue';

const props = defineProps({
    currencies: {
        type: Array,
        default: [],
    },
    cashbox_id: Number | String,
    wire: Object
});

const incomes = ref([]);

onMounted(() => {
    setTimeout(() => {
        props.wire.loadIncomes()
            .then(data => {
                console.log(data) // 4
                incomes.value = data.incomes
            })
    }, 1000)
})

const form = reactive({
    amount: null,
    currency_id: null,
    cashbox_id: props.cashbox_id,
    date: null,
    note: null,
});

const errors = reactive({
    amount: null,
    currency_id: null,
    cashbox_id: null,
    date: null,
    note: null,
});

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

    props.wire.addIncome(form)
        .then(data => {
            console.log(data)
        })
}

</script>

<template>
    <div class="incomes flex-1">
        <div class="text-3xl mb-4">Приход</div>


        <div class="card bg-white p-3" v-if="cashbox_id > 0">

            <form @submit.prevent="submitForm" class="income-form grid grid-cols-3 gap-4">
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
                    <DatePicker v-model="form.date" showIcon fluid iconDisplay="input" size="small"/>
                    <div v-if="errors.date" class="text-red-600 text-sm mt-1">{{ errors.date }}</div>
                </div>

                <!-- Примечание -->
                <div class="col-span-2 grid gap-y-1">
                    <label for="note" class="font-bold block text-sm"> Примечание</label>
                    <Textarea v-model="form.note" id="note" rows="3" class="w-full" size="small"/>
                    <div v-if="errors.note" class="text-red-600 text-sm mt-1">{{ errors.note }}</div>
                </div>

                <!-- От куда -->
                <div class="grid gap-y-1">
                    <label class="font-bold block text-sm"> Источник</label>
                    <div>
                        <i class="pi pi-link" style="font-size: 2.5rem"></i>
                    </div>
                    Ремонт / Перевод
                </div>
            </form>

            <div class="text-right pt-4">
                <Button type="button" @click="submitForm" label="Сохранить / Добавить" icon="pi pi-save" size="small"
                        severity="info"/>
            </div>

        </div>

        <div class="mt-8">
            <IncomesTable :incomes="incomes"/>
        </div>
    </div>
</template>

<style scoped>

</style>
