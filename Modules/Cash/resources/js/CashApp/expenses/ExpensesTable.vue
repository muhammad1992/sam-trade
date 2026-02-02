<script setup>
import DataTable from 'primevue/datatable';
import Select from "primevue/select";
import DatePicker from "primevue/datepicker";
import Column from 'primevue/column';
import InputNumber from "primevue/inputnumber";
import Textarea from "primevue/textarea";
import Button from 'primevue/button';
import moment from "moment";
import {ref, watch, computed, toRaw} from "vue";
import {useToast} from "primevue/usetoast";
import Dialog from "primevue/dialog";

const props = defineProps({
    expenses: {
        type: Array,
        default: [],
    },
    cashboxes: {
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
        style: 'decimal',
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
const editDialog = ref(false);
const cashFlow = ref({});
const errors = ref({});

const isValidForm = computed(() => {
    return (
        !errors.value.date &&
        !errors.value.category_id &&
        !errors.value.amount &&
        !errors.value.currency_id
    );
});

const validateField = (field) => {
    if (field === "date") {
        errors.value.date = !cashFlow.value.date ? "Дата обязательна" : "";
    } else if (field === "category_id") {
        errors.value.category_id = !cashFlow.value.category_id ? "Категория обязательна" : "";
    } else if (field === "amount") {
        errors.value.amount = !cashFlow.value.amount || cashFlow.value.amount <= 0 ? "Сумма должна быть больше 0" : "";
    } else if (field === "currency_id") {
        errors.value.currency_id = !cashFlow.value.currency_id ? "Валюта обязательна" : "";
    }
};

const validateForm = () => {
    validateField("date");
    validateField("category_id");
    validateField("amount");
    validateField("currency_id");
};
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

const editExpense = (prod) => {
    const data = JSON.parse(JSON.stringify(toRaw(prod)));
    // Convert date string to Date object for DatePicker
    if (data.date) {
        data.date = new Date(data.date);
    }
    cashFlow.value = data;
    editDialog.value = true;
};

watch(cashFlow, () => {
    validateForm();
}, {deep: true});

const saveEditedExpense = () => {
    validateForm();

    if (!isValidForm.value) {
        toast.add({severity: "error", summary: "Ошибка", detail: "Пожалуйста, заполните все поля", life: 3000});
        return;
    }

    const dataToSend = {...cashFlow.value};
    if (dataToSend.date) {
        dataToSend.date = moment(dataToSend.date).format('YYYY-MM-DD');
    }

    props.wire.updateExpense(dataToSend)
        .then(data => {
            if (data === 'success') {
                emit('loadExpenses');
                editDialog.value = false;
                toast.add({severity: 'success', summary: 'Успешный', detail: 'Данные сохранены', life: 3000});
            }
        })
        .catch(error => {
            console.log(error);
            toast.add({severity: 'error', summary: 'Ошибка', detail: 'Данные не сохранены', life: 3000});
        });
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
                    {{ data.category ? data.category.name : '' }}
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
            <Column field="note" header="Касса">
                <template #body="{ data }">
                    {{ data.cashbox.name }}
                </template>
                <template #editor="{ data, field }">
                    <Select v-model="data[field]" :options="props.cashboxes" optionLabel="name" optionValue="id"
                            placeholder="Выберите кассу" size="small" fluid>
                    </Select>
                </template>
            </Column>
            <column field="link">
                <template #body="{ data }">

                    <Button
                        label="Обмен валюты"
                        icon="pi pi-arrow-up-right"
                        v-if="data.source==='currency_exchanges'"
                        as="a" :href="`/trade/currency-exchanges/${data.id}`"
                        target="_blank"
                        severity="info"
                        variant="text"
                        size="small"
                    />

                    <Button label="Переводы между кассами"
                        icon="pi pi-arrow-up-right"
                        v-if="data.source==='cashbox_transfers'"
                        as="a" :href="`/trade/cashbox-transfers/${data.id}`"
                        target="_blank"
                        severity="info"
                        variant="text"
                        size="small"
                    />

                    <Button label="Сдача за продажи"
                            icon="pi pi-arrow-up-right"
                            v-if="data.source==='order_changes'"
                            as="a" :href="`/trade/orders/${data.item_id}`"
                            target="_blank"
                            severity="info"
                            variant="text"
                            size="small"/>

                    <Button v-if="data.source==='expenses'" icon="pi pi-pencil" variant="text" rounded class="mr-2"
                            @click="editExpense(data)"/>
                    <Button v-if="data.source==='expenses'" icon="pi pi-trash" variant="text" rounded
                            severity="danger"
                            @click="confirmDeleteRow(data)"/>

                </template>
            </Column>
        </DataTable>
    </div>

    <Dialog v-model:visible="deleteDialog" :style="{ width: '450px' }" header="Подтвердить" :modal="true">
        <div class="flex items-center gap-2">
            <i class="pi pi-exclamation-triangle !text-3xl"/>
            <span v-if="cashFlow">
                Вы уверены, что хотите удалить <b>{{ cashFlow.amount }} {{ cashFlow.currency.name }}</b>?
            </span>
        </div>
        <template #footer>
            <Button label="Нет" icon="pi pi-times" severity="contrast" @click="deleteDialog = false" class="mr-2"/>
            <Button label="Да" icon="pi pi-check" severity="danger" @click="deleteRow"/>
        </template>
    </Dialog>

    <Dialog v-model:visible="editDialog" :style="{ width: '450px' }" header="Редактировать" :modal="true">
        <div class="flex flex-col gap-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="amount" class="block font-bold mb-2">Количество</label>
                    <InputNumber id="amount" v-model="cashFlow.amount" mode="decimal" :maxFractionDigits="2"
                                 locale="ru-RU" size="small" fluid/>
                    <small class="text-red-500" v-if="errors.amount">{{ errors.amount }}</small>
                </div>

                <div>
                    <label for="currency" class="block font-bold mb-2">Валюта</label>
                    <Select id="currency" v-model="cashFlow.currency_id" :options="props.currencies" optionLabel="name"
                            optionValue="id" placeholder="Valyuta tanlang" size="small" fluid/>
                    <small class="text-red-500" v-if="errors.currency_id">{{ errors.currency_id }}</small>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="date" class="block font-bold mb-2">Дата</label>
                    <DatePicker id="date" v-model="cashFlow.date" dateFormat="dd.mm.yy" size="small" fluid/>
                    <small class="text-red-500" v-if="errors.date">{{ errors.date }}</small>
                </div>

                <div>
                    <label for="category" class="block font-bold mb-2">Категория</label>
                    <Select id="category" v-model="cashFlow.category_id" :options="props.categories" optionLabel="name"
                            optionValue="id" placeholder="Kategoriya tanlang" size="small" fluid/>
                    <small class="text-red-500" v-if="errors.category_id">{{ errors.category_id }}</small>
                </div>
            </div>

            <div>
                <label for="note" class="block font-bold mb-2">Примечание</label>
                <Textarea id="note" v-model="cashFlow.note" rows="3" cols="20" size="small" fluid/>
            </div>
        </div>

        <template #footer>
            <Button label="Отмена" icon="pi pi-times" severity="secondary" @click="editDialog = false"/>
            <Button label="Сохранять" icon="pi pi-check" severity="primary" @click="saveEditedExpense"/>
        </template>
    </Dialog>
</template>

<style scoped>

</style>
