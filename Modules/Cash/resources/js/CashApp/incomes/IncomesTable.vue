<script setup>
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import moment from "moment";
import {ref} from "vue";
import DatePicker from "primevue/datepicker";
import InputNumber from "primevue/inputnumber";
import Textarea from "primevue/textarea";
import Select from "primevue/select";
import Dialog from 'primevue/dialog';
import {useToast} from 'primevue/usetoast';

const props = defineProps({
    incomes: {
        type: Array,
        default: [],
    },
    currencies: {
        type: Array,
        default: [],
    },
    cashbox_id: Number | String,
    wire: Object
});

const emit = defineEmits(['loadIncomes']);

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

    props.wire.updateIncome(newData)
        .then(data => {
            if (data === 'success') {
                emit('loadIncomes');
            }
        })
        .catch(error => {
            console.log(error);
        });
};

const toast = useToast();
const deleteDialog = ref(false);
const editDialog = ref(false);
const cashFlow = ref({});
const deleteRow = () => {
    props.wire.deleteIncome(cashFlow.value.id)
        .then(data => {
            if (data === 'success') {

                deleteDialog.value = false;
                cashFlow.value = {};
                emit('loadIncomes');

                toast.add({severity: 'success', summary: 'Успешно', detail: 'Запись удалена', life: 3000});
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

const editIncome = (prod) => {
    cashFlow.value = { ...prod };
    editDialog.value = true;
};

const saveEditedIncome = () => {
    if (cashFlow.value.date) {
        cashFlow.value.date = moment(cashFlow.value.date).format('YYYY-MM-DD');
    }

    props.wire.updateIncome(cashFlow.value)
        .then(data => {
            if (data === 'success') {
                emit('loadIncome');
                editDialog.value = false;
                toast.add({severity: 'success', summary: 'Muvaffaqiyatli', detail: 'Ma\'lumotlar saqlandi', life: 3000});
            }
        })
        .catch(error => {
            console.log(error);
            toast.add({severity: 'error', summary: 'Xatolik', detail: 'Ma\'lumotlar saqlanmadi', life: 3000});
        });
};

</script>

<template>
    <div class="card">

        <DataTable
            ref="dt"
            v-model:editingRows="editingRows" editMode="row" dataKey="id" @row-edit-save="onRowEditSave"
            :pt="{
                column: {
                    // table: { class: '' },
                    bodycell: ({ state }) => ({
                        style:  state['d_editing']&&'padding-top: 0.75rem; padding-bottom: 0.75rem'
                    })
                }
            }"
            :value="props.incomes" tableStyle="" size="small" scrollable
        >
            <Column field="date" header="Дата">
                <template #body="{ data }">
                    {{ formatDate(data.date) }}
                </template>
                <template #editor="{ data, field }">
                    <DatePicker v-model="data[field]" size="small" dateFormat="dd.mm.yy"/>
                </template>
            </Column>
            <Column field="amount" header="Сумма" dataType="numeric" bodyStyle="text-align:right;" frozen>
                <template #body="{ data }">
                    <span class="whitespace-nowrap">{{ formatCurrency(data.amount, 0) }}</span>
                </template>
                <template #editor="{ data, field }">
                    <InputNumber v-model="data[field]" size="small" mode="decimal" :maxFractionDigits="2"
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
            <Column field="link">
                <template #body="{ data }">

                    <Button
                        label="Обмен валюты"
                        icon="pi pi-arrow-up-right"
                        v-if="data.source==='currency_exchanges'"
                        as="a" :href="`/repair/currency-exchanges/${data.id}`"
                        target="_blank"
                        severity="info"
                        variant="text"
                        size="small"
                    />

                    <Button label="Оплата за ремонт"
                            icon="pi pi-arrow-up-right"
                            v-if="data.source==='repair_payments'"
                            as="a" :href="`/repair/repair-payments`"
                            target="_blank"
                            severity="info"
                            variant="text"
                            size="small"/>

                    <Button label="Переводы между кассами"
                            icon="pi pi-arrow-up-right"
                            v-if="data.source==='cashbox_transfers'"
                            as="a" :href="`/repair/cashbox-transfers`"
                            target="_blank"
                            severity="info"
                            variant="text"
                            size="small"/>

                    <Button v-if="data.source==='incomes'" icon="pi pi-pencil" outlined rounded class="mr-2" @click="editIncome(data)" />
                    <Button v-if="data.source==='incomes'" outlined icon="pi pi-trash" variant="text" rounded severity="danger"
                            @click="confirmDeleteRow(data)"/>

                </template>
            </Column>
        </DataTable>
    </div>

    <Dialog v-model:visible="deleteDialog" :style="{ width: '450px' }" header="Подтвердить" :modal="true">
        <div class="flex items-center gap-4">
            <i class="pi pi-exclamation-triangle !text-3xl"/>
            <span v-if="cashFlow">
                Вы уверены, что хотите удалить <b>{{ cashFlow.amount }} {{ cashFlow.currency.name }}</b>?
            </span>
        </div>
        <template #footer>
            <Button label="Нет" icon="pi pi-times" severity="contrast" @click="deleteDialog = false"/>
            <Button label="Да" icon="pi pi-check" severity="danger" @click="deleteRow"/>
        </template>
    </Dialog>

</template>

<style scoped>
</style>
