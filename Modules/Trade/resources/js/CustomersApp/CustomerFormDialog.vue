<script setup>
import {computed, ref, watch} from 'vue'
import {useToast} from 'primevue/usetoast'
import AutoComplete from 'primevue/autocomplete'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputText from 'primevue/inputtext'
import Textarea from 'primevue/textarea'
import ToggleSwitch from 'primevue/toggleswitch'
import '../shared/formDialog.css'

const props = defineProps({
    visible: Boolean,
    customer: {type: Object, default: null},
    wire: Object,
})
const emit = defineEmits(['update:visible', 'saved'])
const toast = useToast()

const form = ref({})
const errors = ref({})
const saving = ref(false)

const isEdit = computed(() => !!props.customer)

function reset() {
    const customer = props.customer
    form.value = {
        name: customer?.name ?? '',
        status: customer?.status ?? true,
        phone: customer?.phone ?? '',
        email: customer?.email ?? '',
        inn: [...(customer?.inn ?? [])],
        address: customer?.address ?? '',
        note: customer?.note ?? '',
    }
    errors.value = {}
}

/**
 * An INN typed without pressing Enter is kept too, so it is not lost on save.
 */
function addTypedInn(event) {
    const value = event?.target?.value?.trim()

    if (value) {
        form.value.inn = [...new Set([...form.value.inn, value])]
        event.target.value = ''
    }
}

function changeInn(values) {
    form.value.inn = [...new Set((values ?? []).map(value => String(value).trim()).filter(Boolean))]
}

function validate() {
    const found = {}

    if (!form.value.name.trim()) {
        found.name = 'Укажите имя клиента.'
    }
    if (form.value.email.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.value.email.trim())) {
        found.email = 'Укажите корректный email.'
    }

    errors.value = found

    return Object.keys(found).length === 0
}

function close() {
    emit('update:visible', false)
}

async function save() {
    if (!validate()) {
        toast.add({severity: 'warn', summary: 'Проверьте данные клиента', detail: Object.values(errors.value)[0], life: 4000})

        return
    }

    saving.value = true

    try {
        const result = await props.wire.saveCustomer({
            id: props.customer?.id ?? null,
            name: form.value.name.trim(),
            status: form.value.status,
            phone: form.value.phone.trim() || null,
            email: form.value.email.trim() || null,
            inn: [...form.value.inn],
            address: form.value.address.trim() || null,
            note: form.value.note.trim() || null,
        })

        if (!result.success) {
            errors.value = Object.fromEntries(Object.entries(result.errors || {})
                .map(([field, messages]) => [field.startsWith('inn.') ? 'inn' : field, messages[0]]))
            toast.add({severity: 'error', summary: result.message, life: 5000})

            return
        }

        emit('saved', result.message)
        close()
    } catch (error) {
        toast.add({severity: 'error', summary: 'Ошибка сохранения', detail: error.message, life: 5000})
    } finally {
        saving.value = false
    }
}

reset()
watch(() => props.visible, visible => visible && reset())

defineExpose({form, errors, isEdit, addTypedInn, changeInn, reset, save, validate})
</script>

<template>
    <Dialog :visible="visible" modal :draggable="false" class="w-[96vw] max-w-2xl"
            :pt="{footer: {class: 'pf-footer'}}" @update:visible="value => emit('update:visible', value)">
        <template #header>
            <div class="flex items-center gap-4">
                <span class="pf-tile pf-blue size-12 text-xl"><i :class="['pi', isEdit ? 'pi-user-edit' : 'pi-user-plus']" aria-hidden="true" /></span>
                <div class="min-w-0">
                    <h2 class="truncate text-xl font-bold tracking-tight text-slate-900 dark:text-white">{{ isEdit ? customer.name : 'Новый клиент' }}</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        {{ isEdit ? 'Изменение данных клиента' : 'Контакты и реквизиты клиента для продаж и платежей' }}
                    </p>
                </div>
            </div>
        </template>

        <div class="flex flex-col gap-3">
            <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                <section class="pf-card">
                    <span class="pf-tile pf-blue size-10"><i class="pi pi-user" aria-hidden="true" /></span>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="cf-name" class="pf-label">Наименование / Имя<span class="text-red-500">*</span></label>
                        <InputText v-model="form.name" id="cf-name" placeholder="Например: Akmal G'ulomov" :invalid="!!errors.name" fluid />
                        <small v-if="errors.name" class="pf-error">{{ errors.name }}</small>
                    </div>
                </section>
                <section class="pf-card items-center">
                    <span class="pf-tile size-10" :class="form.status ? 'pf-green' : 'pf-amber'"><i :class="['pi', form.status ? 'pi-check-circle' : 'pi-inbox']" aria-hidden="true" /></span>
                    <div class="flex flex-col gap-2">
                        <span id="cf-status-label" class="pf-label">Статус</span>
                        <label class="inline-flex items-center gap-2 text-sm">
                            <ToggleSwitch v-model="form.status" aria-labelledby="cf-status-label" />
                            {{ form.status ? 'Активный' : 'В архиве' }}
                        </label>
                    </div>
                </section>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <section class="pf-card">
                    <span class="pf-tile pf-green size-10"><i class="pi pi-phone" aria-hidden="true" /></span>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="cf-phone" class="pf-label">Телефон</label>
                        <InputText v-model="form.phone" id="cf-phone" type="tel" placeholder="+998 90 123 45 67" :invalid="!!errors.phone" fluid />
                        <small v-if="errors.phone" class="pf-error">{{ errors.phone }}</small>
                    </div>
                </section>
                <section class="pf-card">
                    <span class="pf-tile pf-purple size-10"><i class="pi pi-envelope" aria-hidden="true" /></span>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="cf-email" class="pf-label">Email</label>
                        <InputText v-model="form.email" id="cf-email" type="email" placeholder="client@example.com" :invalid="!!errors.email" fluid />
                        <small v-if="errors.email" class="pf-error">{{ errors.email }}</small>
                    </div>
                </section>
            </div>

            <section class="pf-card">
                <span class="pf-tile pf-amber size-10"><i class="pi pi-id-card" aria-hidden="true" /></span>
                <div class="flex min-w-0 flex-1 flex-col gap-2">
                    <label for="cf-inn" class="pf-label">ИНН</label>
                    <AutoComplete :modelValue="form.inn" inputId="cf-inn" multiple :typeahead="false" placeholder="Введите ИНН и нажмите Enter"
                                  :invalid="!!errors.inn" fluid @update:modelValue="changeInn" @blur="addTypedInn" />
                    <small v-if="errors.inn" class="pf-error">{{ errors.inn }}</small>
                    <small v-else class="pf-hint">У клиента может быть несколько ИНН</small>
                </div>
            </section>

            <div class="grid gap-3 sm:grid-cols-2">
                <section class="pf-card flex-col">
                    <label for="cf-address" class="pf-label">Адрес</label>
                    <Textarea v-model="form.address" id="cf-address" rows="2" autoResize placeholder="Город, район, улица" :invalid="!!errors.address" fluid />
                    <small v-if="errors.address" class="pf-error">{{ errors.address }}</small>
                </section>
                <section class="pf-card flex-col">
                    <label for="cf-note" class="pf-label">Заметка</label>
                    <Textarea v-model="form.note" id="cf-note" rows="2" autoResize placeholder="Условия работы, контактное лицо..." :invalid="!!errors.note" fluid />
                    <small v-if="errors.note" class="pf-error">{{ errors.note }}</small>
                </section>
            </div>
        </div>

        <template #footer>
            <div class="flex w-full flex-wrap items-center justify-end gap-2">
                <Button label="Отмена" severity="secondary" outlined :disabled="saving" @click="close" />
                <Button :label="isEdit ? 'Сохранить' : 'Создать клиента'" icon="pi pi-check" :loading="saving" @click="save" />
            </div>
        </template>
    </Dialog>
</template>
