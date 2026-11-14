<script setup>
import {computed, ref, watch} from 'vue'
import {useToast} from 'primevue/usetoast'
import Dialog from 'primevue/dialog'
import Select from 'primevue/select'
import DatePicker from 'primevue/datepicker'
import InputNumber from 'primevue/inputnumber'
import Textarea from 'primevue/textarea'
import Button from 'primevue/button'
import {parseDateKey, toDateKey, UZS_ID} from './transfers.js'

const props = defineProps({
    visible: Boolean,
    transfer: {type: Object, default: null},
    cashboxes: {type: Array, default: () => []},
    currencies: {type: Array, default: () => []},
    today: {type: String, required: true},
    wire: Object,
})
const emit = defineEmits(['update:visible', 'saved'])
const toast = useToast()

const form = ref({})
const errors = ref({})
const balances = ref({from: null, to: null})
const saving = ref(false)
const balanceRequests = {from: 0, to: 0}

const isEdit = computed(() => !!props.transfer)
const currencyOptions = computed(() => props.currencies.map(currency => ({label: currency.name, value: currency.id})))

function cashboxOptions(otherCashboxId, selectedCashboxId) {
    return props.cashboxes
        .filter(cashbox => cashbox.active || cashbox.id === selectedCashboxId)
        .map(cashbox => ({label: cashbox.name, value: cashbox.id, disabled: cashbox.id === otherCashboxId}))
}

const fromOptions = computed(() => cashboxOptions(form.value.to_cashbox_id, form.value.from_cashbox_id))
const toOptions = computed(() => cashboxOptions(form.value.from_cashbox_id, form.value.to_cashbox_id))

function reset() {
    const transfer = props.transfer
    form.value = {
        from_cashbox_id: transfer?.from_cashbox_id ?? null,
        to_cashbox_id: transfer?.to_cashbox_id ?? null,
        amount: transfer?.amount ?? null,
        currency_id: transfer?.currency_id ?? UZS_ID,
        date: parseDateKey(transfer?.date ?? props.today),
        note: transfer?.note ?? '',
    }
    errors.value = {}
    balances.value = {from: null, to: null}
}

async function loadBalance(side) {
    const cashboxId = form.value[`${side}_cashbox_id`]
    const request = ++balanceRequests[side]

    if (!cashboxId) {
        balances.value[side] = null

        return
    }

    try {
        const label = await props.wire.cashboxBalance(cashboxId, toDateKey(form.value.date))
        if (request === balanceRequests[side]) {
            balances.value[side] = label
        }
    } catch {
        if (request === balanceRequests[side]) {
            balances.value[side] = null
        }
    }
}

reset()
watch(() => props.visible, visible => visible && reset())
watch(() => [props.visible, form.value.from_cashbox_id, form.value.date], ([visible]) => visible && loadBalance('from'))
watch(() => [props.visible, form.value.to_cashbox_id, form.value.date], ([visible]) => visible && loadBalance('to'))

function swapCashboxes() {
    const {from_cashbox_id: from, to_cashbox_id: to} = form.value
    form.value.from_cashbox_id = to
    form.value.to_cashbox_id = from
}

function validate() {
    const found = {}
    const {from_cashbox_id: from, to_cashbox_id: to, amount, currency_id: currency, date} = form.value

    if (!from) {
        found.from_cashbox_id = 'Выберите кассу, из которой переводятся деньги.'
    }
    if (!to) {
        found.to_cashbox_id = 'Выберите кассу, в которую переводятся деньги.'
    } else if (to === from) {
        found.to_cashbox_id = 'Касса отправителя и касса получателя должны отличаться.'
    }
    if (!(Number(amount) > 0)) {
        found.amount = 'Сумма должна быть больше нуля.'
    }
    if (!currency) {
        found.currency_id = 'Выберите валюту.'
    }
    if (!date) {
        found.date = 'Укажите дату перевода.'
    }

    errors.value = found

    return Object.keys(found).length === 0
}

function close() {
    emit('update:visible', false)
}

async function save() {
    if (!validate()) {
        toast.add({severity: 'warn', summary: 'Проверьте перевод', detail: Object.values(errors.value)[0], life: 4000})

        return
    }

    saving.value = true

    try {
        const result = await props.wire.saveTransfer({
            id: props.transfer?.id ?? null,
            date: toDateKey(form.value.date),
            from_cashbox_id: form.value.from_cashbox_id,
            to_cashbox_id: form.value.to_cashbox_id,
            amount: Number(form.value.amount),
            currency_id: form.value.currency_id,
            note: form.value.note.trim() || null,
        })

        if (!result.success) {
            errors.value = Object.fromEntries(Object.entries(result.errors || {}).map(([field, messages]) => [field, messages[0]]))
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

defineExpose({form, errors, balances, save, swapCashboxes, validate, fromOptions, toOptions})
</script>

<template>
    <Dialog :visible="visible" modal :draggable="false" class="ct-form-dialog w-[96vw] max-w-3xl"
            :pt="{footer: {class: 'ct-form-footer'}}" @update:visible="value => emit('update:visible', value)">
        <template #header>
            <div class="flex items-center gap-4">
                <span class="ct-form-tile ct-form-blue size-12 text-xl"><i class="pi pi-arrow-right-arrow-left" aria-hidden="true"/></span>
                <div>
                    <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ isEdit ? `Перевод ${transfer.number}` : 'Новый перевод' }}
                    </h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        {{ isEdit ? 'Измените данные перевода между кассами' : 'Переместите деньги из одной кассы в другую' }}
                    </p>
                </div>
            </div>
        </template>

        <div class="flex flex-col gap-4">
            <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)]">
                <section class="ct-form-card">
                    <span class="ct-form-tile ct-form-red size-10"><i class="pi pi-wallet" aria-hidden="true"/></span>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="ct-from" class="ct-form-label">От кассы<span class="text-red-500">*</span></label>
                        <Select v-model="form.from_cashbox_id" :options="fromOptions" optionLabel="label" optionValue="value"
                                optionDisabled="disabled" inputId="ct-from" placeholder="Выберите кассу"
                                :invalid="!!errors.from_cashbox_id" filter fluid/>
                        <small v-if="errors.from_cashbox_id" class="ct-form-error">{{ errors.from_cashbox_id }}</small>
                        <small v-else-if="balances.from" class="text-xs text-slate-500 dark:text-slate-400">{{ balances.from }}</small>
                    </div>
                </section>

                <div class="flex items-center justify-center">
                    <Button icon="pi pi-arrow-right-arrow-left" severity="secondary" outlined rounded
                            aria-label="Поменять кассы местами" title="Поменять кассы местами" @click="swapCashboxes"/>
                </div>

                <section class="ct-form-card">
                    <span class="ct-form-tile ct-form-green size-10"><i class="pi pi-wallet" aria-hidden="true"/></span>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="ct-to" class="ct-form-label">До кассы<span class="text-red-500">*</span></label>
                        <Select v-model="form.to_cashbox_id" :options="toOptions" optionLabel="label" optionValue="value"
                                optionDisabled="disabled" inputId="ct-to" placeholder="Выберите кассу"
                                :invalid="!!errors.to_cashbox_id" filter fluid/>
                        <small v-if="errors.to_cashbox_id" class="ct-form-error">{{ errors.to_cashbox_id }}</small>
                        <small v-else-if="balances.to" class="text-xs text-slate-500 dark:text-slate-400">{{ balances.to }}</small>
                    </div>
                </section>
            </div>

            <section class="ct-form-card">
                <div class="grid w-full gap-4 sm:grid-cols-[minmax(0,1.4fr)_minmax(0,0.8fr)_minmax(0,1fr)]">
                    <div class="flex min-w-0 flex-col gap-2">
                        <label for="ct-amount" class="ct-form-label">Сумма<span class="text-red-500">*</span></label>
                        <InputNumber v-model="form.amount" inputId="ct-amount" :min="0" :maxFractionDigits="2" locale="ru-RU"
                                     placeholder="0" :invalid="!!errors.amount" fluid/>
                        <small v-if="errors.amount" class="ct-form-error">{{ errors.amount }}</small>
                    </div>
                    <div class="flex min-w-0 flex-col gap-2">
                        <label for="ct-currency" class="ct-form-label">Валюта<span class="text-red-500">*</span></label>
                        <Select v-model="form.currency_id" :options="currencyOptions" optionLabel="label" optionValue="value"
                                inputId="ct-currency" :invalid="!!errors.currency_id" fluid/>
                        <small v-if="errors.currency_id" class="ct-form-error">{{ errors.currency_id }}</small>
                    </div>
                    <div class="flex min-w-0 flex-col gap-2">
                        <label for="ct-date" class="ct-form-label">Дата<span class="text-red-500">*</span></label>
                        <DatePicker v-model="form.date" inputId="ct-date" dateFormat="dd.mm.yy" showIcon iconDisplay="input"
                                    :invalid="!!errors.date" fluid/>
                        <small v-if="errors.date" class="ct-form-error">{{ errors.date }}</small>
                    </div>
                </div>
            </section>

            <section class="ct-form-card flex-col">
                <label for="ct-note" class="ct-form-label">Примечание</label>
                <Textarea v-model="form.note" id="ct-note" rows="2" autoResize placeholder="Введите примечание (необязательно)"
                          :invalid="!!errors.note" fluid/>
                <small v-if="errors.note" class="ct-form-error">{{ errors.note }}</small>
            </section>
        </div>

        <template #footer>
            <div class="flex w-full flex-wrap items-center justify-end gap-2">
                <Button label="Отмена" severity="secondary" outlined :disabled="saving" @click="close"/>
                <Button :label="isEdit ? 'Сохранить' : 'Создать перевод'" icon="pi pi-check" :loading="saving" @click="save"/>
            </div>
        </template>
    </Dialog>
</template>

<style scoped>
.ct-form-card {
    display: flex;
    gap: 0.875rem;
    min-width: 0;
    padding: 1rem;
    border: 1px solid #e5ecf6;
    border-radius: 0.75rem;
    background: #fff;
}

.ct-form-tile {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    border-radius: 0.75rem;
    color: var(--ct-accent);
    background: var(--ct-tint);
}

.ct-form-blue { --ct-accent: #2563eb; --ct-tint: #eaf2ff; }
.ct-form-green { --ct-accent: #16a34a; --ct-tint: #e8f8ee; }
.ct-form-red { --ct-accent: #dc2626; --ct-tint: #fdecee; }
.ct-form-label { font-size: 0.875rem; font-weight: 600; color: #0f172a; }
.ct-form-error { font-size: 0.75rem; color: #dc2626; }

:global(.ct-form-footer) {
    border-top: 1px solid #e5ecf6;
    padding-top: 1rem !important;
}

.dark .ct-form-card { border-color: #334155; background: #182235; }
.dark .ct-form-blue { --ct-accent: #70aaff; --ct-tint: #1e3a5f; }
.dark .ct-form-green { --ct-accent: #65df93; --ct-tint: #173c2a; }
.dark .ct-form-red { --ct-accent: #ff8794; --ct-tint: #4a1d24; }
.dark .ct-form-label { color: #f1f5f9; }
.dark .ct-form-error { color: #f87171; }
:global(.dark .ct-form-footer) { border-color: #334155; }
</style>
