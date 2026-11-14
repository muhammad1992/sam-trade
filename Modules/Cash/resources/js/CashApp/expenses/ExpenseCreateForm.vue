<script setup>
import Button from "primevue/button";
import Select from "primevue/select";
import DatePicker from "primevue/datepicker";
import Textarea from "primevue/textarea";
import InputNumber from "primevue/inputnumber";
import ProgressBar from "primevue/progressbar";
import {useToast} from "primevue/usetoast";

import {computed, reactive, ref} from "vue";
import moment from "moment";
import AttachmentsPicker from "./AttachmentsPicker.vue";
import {attachmentErrorFrom, uploadAttachments} from "./attachments.js";

const props = defineProps({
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

const toast = useToast();
const fileUpload = ref(null);
const selectedFiles = ref([]);
const submitting = ref(false);
const uploadProgress = ref(null);

const emit = defineEmits(['loadExpenses']);

const form = reactive({
    amount: null,
    currency_id: 1,
    category_id: null,
    date: new Date(),
    note: null,
});

const clearForm = (values) => {
    form.amount = values.amount ?? null;
    form.currency_id = values.currency_id ?? 1;
    form.category_id = values.category_id ?? null;
    form.date = values.date ?? new Date();
    form.note = values.note ?? null;
};

const errors = reactive({
    amount: null,
    currency_id: null,
    category_id: null,
    cashbox_id: null,
    date: null,
    note: null,
    attachments: null,
});

const clearErrors = () => {
    errors.amount = null;
    errors.currency_id = null;
    errors.category_id = null;
    errors.cashbox_id = null;
    errors.date = null;
    errors.note = null;
    errors.attachments = null;
};

const applyServerErrors = (serverErrors) => {
    for (const field of ['amount', 'currency_id', 'category_id', 'cashbox_id', 'date', 'note']) {
        errors[field] = serverErrors[field]?.[0] ?? null;
    }
    errors.attachments = attachmentErrorFrom(serverErrors);
};

const onFilesChanged = (files) => {
    selectedFiles.value = files;
    errors.attachments = null;
};

const currencyOptions = computed(() =>
    props.currencies.map(currency => ({
        id: currency.id,
        name: currency.name
    }))
);

const categoryOptions = computed(() =>
    props.categories.map(category => ({
        id: category.id,
        name: category.name
    }))
);

async function submitForm() {
    if (submitting.value) {
        return;
    }

    errors.amount = form.amount ? null : 'Сумма обязательна';
    errors.currency_id = form.currency_id ? null : 'Валюта обязательна';
    errors.category_id = form.category_id ? null : 'Категория обязательна';
    errors.cashbox_id = props.cashbox_id ? null : 'Выберите кассу';
    errors.date = form.date ? null : 'Дата обязательна';

    if (['amount', 'currency_id', 'category_id', 'cashbox_id', 'date'].some(field => errors[field])) {
        return;
    }

    const dataToSend = {...form, cashbox_id: props.cashbox_id};
    //convert to yyyy-mm-dd format
    if (dataToSend.date) {
        dataToSend.date = moment(dataToSend.date).format('YYYY-MM-DD');
    }

    submitting.value = true;

    try {
        if (selectedFiles.value.length > 0) {
            uploadProgress.value = 0;
            await uploadAttachments(props.wire, selectedFiles.value, (progress) => uploadProgress.value = progress);
        }

        const data = await props.wire.addExpense(dataToSend);

        if (data === 'success') {
            clearForm({date: form.date, currency_id: form.currency_id, category_id: form.category_id})
            clearErrors()
            fileUpload.value?.clear()
            emit('loadExpenses')
        } else if (data?.errors) {
            applyServerErrors(data.errors)
        }
    } catch (error) {
        console.error(error)
        toast.add({severity: 'error', summary: 'Ошибка', detail: 'Не удалось загрузить файлы', life: 5000});
    } finally {
        submitting.value = false;
        uploadProgress.value = null;
    }
}
</script>

<template>

    <form @submit.prevent="submitForm" class="income-form">

        <p v-if="errors.cashbox_id" role="alert" class="pb-3 text-sm text-red-600">{{ errors.cashbox_id }}</p>

        <div class="grid grid-cols-3 gap-4">
            <div class="grid gap-y-1">
                <label for="integeronly" class="font-bold block text-sm"> Сумма</label>
                <InputNumber v-model="form.amount" inputId="integeronly" fluid size="small"/>
                <div v-if="errors.amount" class="text-red-600 text-sm mt-1">{{ errors.amount }}</div>
            </div>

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

            <div class="grid gap-y-1">
                <label for="date" class="font-bold block text-sm"> Дата</label>
                <DatePicker v-model="form.date" showIcon fluid iconDisplay="input" size="small" dateFormat="dd.mm.yy"/>
                <div v-if="errors.date" class="text-red-600 text-sm mt-1">{{ errors.date }}</div>
            </div>

            <div class="col-span-2 grid gap-y-1">
                <label for="note" class="font-bold block text-sm"> Примечание</label>
                <Textarea v-model="form.note" id="note" rows="1" class="w-full" size="small"/>
                <div v-if="errors.note" class="text-red-600 text-sm mt-1">{{ errors.note }}</div>
            </div>

            <div class="grid gap-y-1">
                <label for="currency" class="font-bold block text-sm"> Категория</label>
                <Select
                    v-model="form.category_id"
                    :options="categoryOptions"
                    optionLabel="name"
                    optionValue="id"
                    size="small"
                    input-class="w-full"
                />
                <div v-if="errors.category_id" class="text-red-600 text-sm mt-1">{{ errors.category_id }}</div>
            </div>

            <div class="col-span-3 grid gap-y-1">
                <label class="font-bold block text-sm"> Файлы</label>
                <AttachmentsPicker
                    ref="fileUpload"
                    :attachmentRules="attachmentRules"
                    :disabled="submitting"
                    @change="onFilesChanged"
                >
                    <template #empty>
                        <span class="text-sm text-gray-500">
                            Перетащите файлы сюда: до {{ attachmentRules.max_files }} файлов, каждый до
                            {{ attachmentRules.max_size_kb / 1024 }} МБ (фото, PDF, Word, Excel)
                        </span>
                    </template>
                </AttachmentsPicker>
                <ProgressBar v-if="uploadProgress !== null" :value="uploadProgress" class="h-2"/>
                <div v-if="errors.attachments" class="text-red-600 text-sm mt-1">{{ errors.attachments }}</div>
            </div>
        </div>

        <div class="text-right mt-4">
            <Button type="button" @click="submitForm" label="Добавить" icon="pi pi-plus" size="small"
                    severity="info" :loading="submitting" :disabled="!cashbox_id"/>
        </div>

    </form>
</template>

<style scoped>

</style>
