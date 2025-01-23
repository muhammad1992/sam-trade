<script setup>
import DataTable from 'primevue/datatable';
import Select from "primevue/select";
import DatePicker from "primevue/datepicker";
import Column from 'primevue/column';
import InputNumber from "primevue/inputnumber";
import Textarea from "primevue/textarea";
import Button from 'primevue/button';
import moment from "moment";
import {defineEmits, ref} from "vue";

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
    cashbox_id: Number | String,
    wire: Object
});

const emit = defineEmits(['loadExpenses']);

const formatDate = (value) => {
    return moment(value).format('DD.MM.YYYY');
};
const formatCurrency = (value) => {
    return value.toLocaleString('ru-RU', {style: 'decimal', maxFractionDigits: 2});
};

const editingRows = ref([]);

const onRowEditSave = (event) => {
    let {newData, index} = event;
    //convert to yyyy-mm-dd format
    if (newData.date) {
        newData.date = moment(newData.date).format('YYYY-MM-DD');
    }

    // console.log(newData, index);

    props.wire.updateExpense(newData)
        .then(data => {
            if (data === 'success') {
                emit('loadExpenses');
            }
        })
        .catch(error => {
            console.log(error);
        });
};
</script>

<template>
    <div class="card">

        <DataTable
            v-model:editingRows="editingRows" editMode="row" dataKey="id" @row-edit-save="onRowEditSave"
            :pt="{
                table: { style: 'min-width: 50rem' },
                column: {
                    bodycell: ({ state }) => ({
                        style:  state['d_editing']&&'padding-top: 0.75rem; padding-bottom: 0.75rem'
                    })
                }
            }"
            :value="props.expenses"
            tableStyle="" size="small" scrollable
        >
            <Column field="date" header="Дата" frozen>
                <template #body="{ data }">
                    {{ formatDate(data.date) }}
                </template>
                <template #editor="{ data, field }">
                    <DatePicker v-model="data[field]" size="small" dateFormat="dd.mm.yy"/>
                </template>
            </Column>
            <Column field="category_id" header="Категория" dataType="numeric">
                <template #body="{ data }">
                    {{ formatCurrency(data.category.name) }}
                </template>
                <template #editor="{ data, field }">
                    <Select v-model="data[field]" :options="props.categories" optionLabel="name" optionValue="id"
                            placeholder="Select a category" size="small" fluid>
                    </Select>
                </template>
            </Column>
            <Column field="amount" header="Сумма" dataType="numeric" bodyStyle="text-align:right" frozen>
                <template #body="{ data }">
                    {{ formatCurrency(data.amount) }}
                </template>
                <template #editor="{ data, field }">
                    <InputNumber v-model="data[field]" size="small" mode="decimal" maxFractionDigits="2"
                                 locale="ru-RU"/>
                </template>
            </Column>
            <Column field="currency_id" header="Валюта" frozen>
                <template #body="{ data }">
                    {{ formatCurrency(data.currency.name) }}
                </template>
                <template #editor="{ data, field }">
                    <Select v-model="data[field]" :options="props.currencies" optionLabel="name" optionValue="id"
                            placeholder="Select a currency" size="small" fluid>
                    </Select>
                </template>
            </Column>
            <Column field="note" header="Примечание">
                <template #body="{ data }">
                    {{ data.note }}
                </template>
                <template #editor="{ data, field }">
                    <Textarea v-model="data[field]" size="small" fluid/>
                </template>
            </Column>
            <column field="link" header="Источник"></Column>
            <Column :rowEditor="true" style="" bodyStyle="text-align:center"></Column>
            <Column field="actions" body-style="white-space:nowrap">
                <template #body="{ data }">
                    <!--                    <Button icon="pi pi-pencil" rounded variant="text" severity="info"></Button>-->
                    <Button icon="pi pi-trash" rounded variant="text" severity="danger"></Button>
                </template>
            </Column>
        </DataTable>
    </div>
</template>

<style scoped>

</style>
