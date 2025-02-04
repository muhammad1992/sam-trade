<script setup>
import DataTable from 'primevue/datatable';
import Select from "primevue/select";
import DatePicker from "primevue/datepicker";
import Column from 'primevue/column';
import InputNumber from "primevue/inputnumber";
import Textarea from "primevue/textarea";
import Button from 'primevue/button';
import moment from "moment";
import {ref} from "vue";
import {useToast} from "primevue/usetoast";
import Dialog from "primevue/dialog";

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
const formatCurrency = (value, maximumFractionDigits = 2) => {
    return new Intl.NumberFormat('ru-RU', {
        style: 'decimal', // Use 'currency' for currency formatting
        minimumFractionDigits: 0,
        maximumFractionDigits: maximumFractionDigits,
    }).format(value);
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
const toast = useToast();
const deleteDialog = ref(false);
const cashFlow = ref({});
const deleteRow = () => {
    props.wire.deleteExpense(cashFlow.value.id)
        .then(data => {
            if (data === 'success') {

                deleteDialog.value = false;
                cashFlow.value = {};
                toast.add({severity: 'success', summary: 'Успешно', detail: 'Запись удалена', life: 3000});

                emit('loadExpenses');
            } else {
                toast.add({severity: 'error', summary: 'Запись не удалена', detail: data, life: 3000});
            }
        })
        .catch(error => {
            console.log(error);
        });

};
const confirmDeleteRow = (prod) => {
    cashFlow.value = prod;
    deleteDialog.value = true;
};
</script>

<template>
    <div class="card">

        <DataTable
            v-model:editingRows="editingRows" editMode="row" dataKey="id" @row-edit-save="onRowEditSave"
            :pt="{
                // table: { class: '' },
                column: {
                    bodycell: ({ state }) => ({
                        style:  state['d_editing']&&'padding-top: 0.75rem; padding-bottom: 0.75rem'
                    })
                }
            }"
            :value="props.expenses"
            tableStyle="" size="small" scrollable scrollHeight="700px"
        >
            <Column field="date" header="Дата">
                <template #body="{ data }">
                    {{ formatDate(data.date) }}
                </template>
                <template #editor="{ data, field }">
                    <DatePicker v-model="data[field]" size="small" dateFormat="dd.mm.yy"/>
                </template>
            </Column>
            <Column field="category_id" header="Категория" dataType="numeric">
                <template #body="{ data }">
                    {{ data.category ? data.category.name : ''}}
                </template>
                <template #editor="{ data, field }">
                    <Select v-model="data[field]" :options="props.categories" optionLabel="name" optionValue="id"
                            placeholder="Select a category" size="small" fluid>
                    </Select>
                </template>
            </Column>
            <Column field="amount" header="Сумма" dataType="numeric" bodyStyle="text-align:right" frozen>
                <template #body="{ data }">
                    <span class="whitespace-nowrap">{{ formatCurrency(data.amount, 0) }}</span>
                </template>
                <template #editor="{ data, field }">
                    <InputNumber v-model="data[field]" size="small" mode="decimal" maxFractionDigits="2"
                                 locale="ru-RU"/>
                </template>
            </Column>
            <Column field="currency_id" header="Валюта" frozen>
                <template #body="{ data }">
                    {{ data.currency.name }}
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
            <column field="link" header="Источник">
                <template #body="{ data }">

                    <Button
                        label="Обмен валюты"
                        v-if="data.source==='currency_exchanges'"
                        as="a" :href="`/repair/currency-exchanges/${data.id}`"
                        target="_blank"
                        severity="info"
                        variant="text"
                        size="small"
                    />

                    <Button label="Оплата за ремонт"
                            v-if="data.source==='repair_payments'"
                            as="a" :href="`/repair/repair-payments`"
                            target="_blank"
                            severity="info"
                            variant="text"
                            size="small"/>

                    <Button label="Переводы между кассами"
                            v-if="data.source==='cashbox_transfers'"
                            as="a" :href="`/repair/cashbox-transfers`"
                            target="_blank"
                            severity="info"
                            variant="text"
                            size="small"/>

                </template>
            </Column>
            <Column :rowEditor="true" style="" bodyStyle="text-align:center"></Column>
            <Column field="actions" body-style="white-space:nowrap">
                <template #body="slotProps">
                    <Button v-if="slotProps.data.source==='expenses'" icon="pi pi-trash" variant="text" rounded severity="danger"
                            @click="confirmDeleteRow(slotProps.data)"/>
                </template>
            </Column>
        </DataTable>
    </div>

    <Dialog v-model:visible="deleteDialog" :style="{ width: '450px' }" header="Подтвердить" :modal="true">
        <div class="flex items-center gap-2">
            <i class="pi pi-exclamation-triangle !text-3xl"/>
            <span v-if="cashFlow">
                Вы уверены, что хотите удалить <b>{{ cashFlow.amount }} {{cashFlow.currency.name}}</b>?
            </span>
        </div>
        <template #footer>
            <Button label="Нет" icon="pi pi-times" severity="contrast" @click="deleteDialog = false" class="mr-2" />
            <Button label="Да" icon="pi pi-check" severity="danger" @click="deleteRow" />
        </template>
    </Dialog>
</template>

<style scoped>

</style>
