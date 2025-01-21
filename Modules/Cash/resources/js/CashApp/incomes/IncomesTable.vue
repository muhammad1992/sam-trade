<script setup>
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import {ref} from 'vue';
import moment from "moment";

const products = ref([
    {
        date: '2020-01-01',
        amount: 12000,
        currency: 'UZS',
        note: 'Salary',
        link: '',
    },
    {
        date: '2020-01-02',
        amount: 14000,
        currency: 'UZS',
        note: 'Salary',
        link: ''
    }
]);

const formatDate = (value) => {
    return moment(value).format('DD.MM.YYYY');
};
const formatCurrency = (value) => {
    return value.toLocaleString('ru-RU', { style: 'decimal', maxFractionDigits: 2 });
};
</script>

<template>

    <DataTable :value="products" tableStyle="" size="small">
        <Column field="date" header="Data">
            <template #body="{ data }">
                {{ formatDate(data.date) }}
            </template>
        </Column>
        <Column field="amount" header="Summa" dataType="numeric">
            <template #body="{ data }">
                {{ formatCurrency(data.amount) }}
            </template>
        </Column>
        <Column field="currency" header="Valyuta"></Column>
        <Column field="note" header="Premichanie"></Column>
        <Column field="link" header="Ssilka"></Column>
        <Column field="actions" header="Desytvie"></Column>
    </DataTable>

</template>

<style scoped>
</style>
