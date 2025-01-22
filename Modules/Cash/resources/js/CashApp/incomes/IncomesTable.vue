<script setup>
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import moment from "moment";

const props = defineProps({
    incomes: {
        type: Array,
        default: [],
    }
});

const formatDate = (value) => {
    return moment(value).format('DD.MM.YYYY');
};
const formatCurrency = (value) => {
    return value.toLocaleString('ru-RU', {style: 'decimal', maxFractionDigits: 2});
};
</script>

<template>
    <div class="card">

        <DataTable :value="props.incomes" tableStyle="" size="small">
            <Column field="date" header="Дата" frozen>
                <template #body="{ data }">
                    {{ formatDate(data.date) }}
                </template>
            </Column>
            <Column field="amount" header="Сумма" dataType="numeric" bodyStyle="text-align:right" frozen>
                <template #body="{ data }">
                    {{ formatCurrency(data.amount) }}
                </template>
            </Column>
            <Column field="currency.name" header="Валюта"></Column>
            <Column field="note" header="Примечание"></Column>
            <column field="link" header="Источник"></Column>
            <Column field="actions" header="Действие" body-style="white-space:nowrap">
                <template #body="{ data }">
                    <Button icon="pi pi-pencil" rounded variant="text" severity="info"></Button>
                    <Button icon="pi pi-trash" rounded variant="text" severity="danger"></Button>
                </template>
            </Column>
        </DataTable>
    </div>
</template>

<style scoped>
</style>
