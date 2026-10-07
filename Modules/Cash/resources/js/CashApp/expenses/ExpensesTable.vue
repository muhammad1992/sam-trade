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
import FileUpload from "primevue/fileupload";
import ProgressBar from "primevue/progressbar";
import {attachmentErrorFrom, fileUploadMessages, formatFileSize, uploadAttachments} from "./attachments.js";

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
    attachmentRules: {
        type: Object,
        required: true,
    },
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

const attachmentsDialog = ref(false);
const attachmentsLoading = ref(false);
const viewedAttachments = ref([]);

const editAttachments = ref([]);
const removedAttachmentIds = ref([]);
const newAttachmentFiles = ref([]);
const editFileUpload = ref(null);
const attachmentsError = ref(null);
const saving = ref(false);
const uploadProgress = ref(null);

const remainingAttachmentSlots = computed(() =>
    props.attachmentRules.max_files - (editAttachments.value.length - removedAttachmentIds.value.length)
);

const attachmentIcon = (attachment) => {
    if (attachment.mime_type?.startsWith('image/')) {
        return 'pi pi-image';
    }
    if (attachment.mime_type === 'application/pdf') {
        return 'pi pi-file-pdf';
    }
    if (attachment.mime_type?.includes('sheet') || attachment.mime_type === 'application/vnd.ms-excel') {
        return 'pi pi-file-excel';
    }
    if (attachment.mime_type?.includes('word')) {
        return 'pi pi-file-word';
    }

    return 'pi pi-file';
};

const fetchAttachments = (expenseId) => props.wire.getExpenseAttachments(Number(expenseId));

const openAttachments = async (row) => {
    viewedAttachments.value = [];
    attachmentsDialog.value = true;
    attachmentsLoading.value = true;

    try {
        viewedAttachments.value = await fetchAttachments(row.id);
    } catch (error) {
        console.error(error);
        toast.add({severity: 'error', summary: 'Ошибка', detail: 'Не удалось получить файлы', life: 3000});
    } finally {
        attachmentsLoading.value = false;
    }
};

const toggleAttachmentRemoval = (attachmentId) => {
    removedAttachmentIds.value = removedAttachmentIds.value.includes(attachmentId)
        ? removedAttachmentIds.value.filter((id) => id !== attachmentId)
        : [...removedAttachmentIds.value, attachmentId];
};

const onNewFilesChanged = (event) => {
    newAttachmentFiles.value = [...event.files];
    attachmentsError.value = null;
};

const onNewFilesCleared = () => {
    newAttachmentFiles.value = [];
};

const editExpense = async (prod) => {
    const data = JSON.parse(JSON.stringify(toRaw(prod)));
    // Convert date string to Date object for DatePicker
    if (data.date) {
        data.date = new Date(data.date);
    }
    cashFlow.value = data;
    editAttachments.value = [];
    removedAttachmentIds.value = [];
    newAttachmentFiles.value = [];
    attachmentsError.value = null;
    editDialog.value = true;

    if (data.attachments_count > 0) {
        try {
            editAttachments.value = await fetchAttachments(data.id);
        } catch (error) {
            console.error(error);
            attachmentsError.value = 'Не удалось получить файлы';
        }
    }
};

watch(cashFlow, () => {
    validateForm();
}, {deep: true});

const saveEditedExpense = async () => {
    if (saving.value) {
        return;
    }

    validateForm();

    if (!isValidForm.value) {
        toast.add({severity: "error", summary: "Ошибка", detail: "Пожалуйста, заполните все поля", life: 3000});
        return;
    }

    const dataToSend = {...cashFlow.value, removed_attachment_ids: removedAttachmentIds.value};
    if (dataToSend.date) {
        dataToSend.date = moment(dataToSend.date).format('YYYY-MM-DD');
    }

    saving.value = true;

    try {
        if (newAttachmentFiles.value.length > 0) {
            uploadProgress.value = 0;
            await uploadAttachments(props.wire, newAttachmentFiles.value, (progress) => uploadProgress.value = progress);
        }

        const data = await props.wire.updateExpense(dataToSend);

        if (data === 'success') {
            emit('loadExpenses');
            editDialog.value = false;
            editFileUpload.value?.clear();
            toast.add({severity: 'success', summary: 'Успешный', detail: 'Данные сохранены', life: 3000});
        } else if (data?.errors) {
            attachmentsError.value = attachmentErrorFrom(data.errors);
            toast.add({severity: 'error', summary: 'Ошибка', detail: attachmentsError.value ?? 'Данные не сохранены', life: 5000});
        }
    } catch (error) {
        console.log(error);
        toast.add({severity: 'error', summary: 'Ошибка', detail: 'Данные не сохранены', life: 3000});
    } finally {
        saving.value = false;
        uploadProgress.value = null;
    }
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
            <Column header="Файлы" bodyStyle="text-align:center">
                <template #body="{ data }">
                    <Button
                        v-if="data.source === 'expenses' && data.attachments_count > 0"
                        icon="pi pi-paperclip"
                        :label="String(data.attachments_count)"
                        variant="text"
                        size="small"
                        severity="secondary"
                        @click="openAttachments(data)"
                    />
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

    <Dialog v-model:visible="attachmentsDialog" :style="{ width: '520px' }" header="Файлы" :modal="true">
        <div v-if="attachmentsLoading" class="text-sm text-gray-500">Загрузка...</div>
        <div v-else-if="viewedAttachments.length === 0" class="text-sm text-gray-500">Файлов нет</div>
        <ul v-else class="flex flex-col gap-2">
            <li v-for="attachment in viewedAttachments" :key="attachment.id"
                class="flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-2">
                    <i :class="attachmentIcon(attachment)"/>
                    <span class="truncate">{{ attachment.name }}</span>
                    <span class="whitespace-nowrap text-xs text-gray-500">{{ formatFileSize(attachment.size) }}</span>
                </div>
                <Button as="a" :href="attachment.url" target="_blank" rel="noopener" label="Открыть"
                        icon="pi pi-external-link" variant="text" size="small"/>
            </li>
        </ul>
    </Dialog>

    <Dialog v-model:visible="editDialog" :style="{ width: '560px' }" header="Редактировать" :modal="true">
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

            <div>
                <label class="block font-bold mb-2">Файлы</label>
                <ul v-if="editAttachments.length > 0" class="mb-3 flex flex-col gap-1">
                    <li v-for="attachment in editAttachments" :key="attachment.id"
                        class="flex items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-2"
                             :class="{'line-through text-gray-400': removedAttachmentIds.includes(attachment.id)}">
                            <i :class="attachmentIcon(attachment)"/>
                            <a :href="attachment.url" target="_blank" rel="noopener" class="truncate hover:underline">
                                {{ attachment.name }}
                            </a>
                        </div>
                        <Button
                            :icon="removedAttachmentIds.includes(attachment.id) ? 'pi pi-undo' : 'pi pi-times'"
                            :title="removedAttachmentIds.includes(attachment.id) ? 'Вернуть' : 'Убрать'"
                            variant="text"
                            rounded
                            size="small"
                            :severity="removedAttachmentIds.includes(attachment.id) ? 'secondary' : 'danger'"
                            :disabled="saving"
                            @click="toggleAttachmentRemoval(attachment.id)"
                        />
                    </li>
                </ul>
                <FileUpload
                    ref="editFileUpload"
                    mode="advanced"
                    :multiple="true"
                    :auto="false"
                    :showUploadButton="false"
                    :showCancelButton="false"
                    :fileLimit="Math.max(remainingAttachmentSlots, 1)"
                    :maxFileSize="attachmentRules.max_size_kb * 1024"
                    :accept="attachmentRules.mime_types.join(',')"
                    :disabled="saving || remainingAttachmentSlots <= 0"
                    :chooseLabel="fileUploadMessages.chooseLabel"
                    :invalidFileSizeMessage="fileUploadMessages.invalidFileSizeMessage"
                    :invalidFileTypeMessage="fileUploadMessages.invalidFileTypeMessage"
                    :invalidFileLimitMessage="fileUploadMessages.invalidFileLimitMessage"
                    :chooseButtonProps="{size: 'small', severity: 'secondary'}"
                    @select="onNewFilesChanged"
                    @remove="onNewFilesChanged"
                    @clear="onNewFilesCleared"
                >
                    <template #empty>
                        <span class="text-sm text-gray-500">
                            Можно добавить ещё {{ Math.max(remainingAttachmentSlots, 0) }} (до
                            {{ attachmentRules.max_size_kb / 1024 }} МБ каждый)
                        </span>
                    </template>
                </FileUpload>
                <ProgressBar v-if="uploadProgress !== null" :value="uploadProgress" class="mt-2 h-2"/>
                <small v-if="attachmentsError" class="text-red-500">{{ attachmentsError }}</small>
            </div>
        </div>

        <template #footer>
            <Button label="Отмена" icon="pi pi-times" severity="secondary" :disabled="saving" @click="editDialog = false"/>
            <Button label="Сохранять" icon="pi pi-check" severity="primary" :loading="saving" @click="saveEditedExpense"/>
        </template>
    </Dialog>
</template>

<style scoped>

</style>
