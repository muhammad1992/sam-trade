<script setup>
import {computed, ref, watch} from 'vue'
import {useToast} from 'primevue/usetoast'
import Dialog from 'primevue/dialog'
import Select from 'primevue/select'
import DatePicker from 'primevue/datepicker'
import InputNumber from 'primevue/inputnumber'
import Textarea from 'primevue/textarea'
import Button from 'primevue/button'
import {formatNumber, parseDateKey, toDateKey} from '../../../../Inventory/resources/js/shared/format.js'
import {CASHBOX_CATEGORY_ICONS} from './payments.js'

const props = defineProps({
    visible: Boolean,
    payment: {type: Object, default: null},
    customers: {type: Array, default: () => []},
    cashboxes: {type: Array, default: () => []},
    cashboxCategories: {type: Array, default: () => []},
    currencies: {type: Array, default: () => []},
    baseCurrencyId: {type: Number, default: 1},
    today: {type: String, required: true},
    wire: Object,
})
const emit = defineEmits(['update:visible', 'saved'])
const toast = useToast()

const form = ref({})
const errors = ref({})
const orders = ref([])
const loadingOrders = ref(false)
const saving = ref(false)
let ordersRequest = 0
let rateRequest = 0

const currencyOptions = computed(() => props.currencies.map(currency => ({label: currency.name, value: currency.id})))
const cashboxGroups = computed(() => [...props.cashboxCategories, {id: null, name: 'Без категории'}]
    .map(category => ({
        label: category.name,
        icon: CASHBOX_CATEGORY_ICONS[category.name] ?? 'pi-wallet',
        items: props.cashboxes.filter(cashbox => (cashbox.category_id ?? null) === category.id).map(cashbox => ({label: cashbox.name, value: cashbox.id})),
    }))
    .filter(group => group.items.length))
const isEdit = computed(() => !!props.payment)
const selectedOrder = computed(() => orders.value.find(order => order.id === form.value.order_id) ?? null)
const currencyName = id => props.currencies.find(currency => currency.id === id)?.name ?? ''

function reset() {
    const payment = props.payment
    form.value = {
        customer_id: payment?.customer_id ?? null,
        order_id: payment?.order_id ?? null,
        date: parseDateKey(payment?.date ?? props.today),
        amount: payment?.amount ?? null,
        currency_id: payment?.currency_id ?? props.baseCurrencyId,
        cashbox_id: payment?.cashbox_id ?? null,
        exchange_rate: payment?.exchange_rate ?? null,
        note: payment?.note ?? '',
    }
    errors.value = {}
    orders.value = []
}

async function loadOrders(customerId) {
    const request = ++ordersRequest
    orders.value = []

    if (!customerId) {
        return
    }

    loadingOrders.value = true
    try {
        const result = await props.wire.customerOrders(customerId)
        if (request === ordersRequest) {
            orders.value = result ?? []
        }
    } catch (error) {
        console.error('Unable to load customer orders:', error)
    } finally {
        if (request === ordersRequest) {
            loadingOrders.value = false
        }
    }
}

async function loadRate() {
    const request = ++rateRequest
    const date = toDateKey(form.value.date)

    if (!date) {
        return
    }

    try {
        const rate = await props.wire.usdRate(date)
        if (request === rateRequest) {
            form.value.exchange_rate = rate
        }
    } catch (error) {
        console.error('Unable to load the exchange rate:', error)
    }
}

function changeCustomer(customerId) {
    form.value.customer_id = customerId
    form.value.order_id = null

    return loadOrders(customerId)
}

function changeOrder(orderId) {
    form.value.order_id = orderId
    if (selectedOrder.value) {
        form.value.currency_id = selectedOrder.value.currency_id
    }
}

function changeDate(date) {
    form.value.date = date

    return loadRate()
}

/**
 * A new payment gets the rate of today; an edited one keeps its stored rate until its date changes.
 */
function open() {
    reset()

    return isEdit.value ? loadOrders(form.value.customer_id) : loadRate()
}

reset()
watch(() => props.visible, visible => visible && open())

function validate() {
    const found = {}
    const {customer_id: customer, date, amount, currency_id: currency, cashbox_id: cashbox} = form.value

    if (!customer) {
        found.customer_id = 'Выберите клиента.'
    }
    if (!date) {
        found.date = 'Укажите дату платежа.'
    }
    if (!(Number(amount) > 0)) {
        found.amount = 'Сумма должна быть больше нуля.'
    }
    if (!currency) {
        found.currency_id = 'Выберите валюту.'
    }
    if (!cashbox) {
        found.cashbox_id = 'Выберите кассу.'
    }

    errors.value = found

    return Object.keys(found).length === 0
}

function close() {
    emit('update:visible', false)
}

async function save() {
    if (!validate()) {
        toast.add({severity: 'warn', summary: 'Проверьте платеж', detail: Object.values(errors.value)[0], life: 4000})

        return
    }

    saving.value = true

    try {
        const result = await props.wire.savePayment({
            id: props.payment?.id ?? null,
            customer_id: form.value.customer_id,
            order_id: form.value.order_id,
            date: toDateKey(form.value.date),
            amount: Number(form.value.amount),
            currency_id: form.value.currency_id,
            cashbox_id: form.value.cashbox_id,
            exchange_rate: form.value.exchange_rate || null,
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

defineExpose({form, errors, orders, isEdit, cashboxGroups, selectedOrder, changeCustomer, changeOrder, changeDate, open, save, validate})
</script>

<template>
    <Dialog :visible="visible" modal :draggable="false" class="pf-dialog w-[96vw] max-w-3xl"
            :pt="{footer: {class: 'pf-footer'}}" @update:visible="value => emit('update:visible', value)">
        <template #header>
            <div class="flex items-center gap-4">
                <span class="pf-tile pf-blue size-12 text-xl"><i class="pi pi-money-bill" aria-hidden="true" /></span>
                <div>
                    <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">{{ isEdit ? `Платеж №${payment.id}` : 'Новый платеж' }}</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        {{ isEdit ? 'Изменение платежа; долги клиента и кассы пересчитаются' : 'Поступление денег от клиента по заказу или на его счёт' }}
                    </p>
                </div>
            </div>
        </template>

        <div class="flex flex-col gap-4">
            <div class="grid gap-3 md:grid-cols-2">
                <section class="pf-card">
                    <span class="pf-tile pf-blue size-10"><i class="pi pi-user" aria-hidden="true" /></span>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="pf-customer" class="pf-label">Клиент<span class="text-red-500">*</span></label>
                        <Select :modelValue="form.customer_id" :options="customers" optionLabel="name" optionValue="id" inputId="pf-customer"
                                placeholder="Выберите клиента" :invalid="!!errors.customer_id" filter fluid @update:modelValue="changeCustomer" />
                        <small v-if="errors.customer_id" class="pf-error">{{ errors.customer_id }}</small>
                    </div>
                </section>

                <section class="pf-card">
                    <span class="pf-tile pf-green size-10"><i class="pi pi-shopping-cart" aria-hidden="true" /></span>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="pf-order" class="pf-label">Заказ</label>
                        <Select :modelValue="form.order_id" :options="orders" optionLabel="label" optionValue="id" inputId="pf-order"
                                placeholder="Без привязки к заказу" :disabled="!form.customer_id" :loading="loadingOrders"
                                emptyMessage="У клиента нет заказов" :invalid="!!errors.order_id" filter showClear fluid @update:modelValue="changeOrder">
                            <template #option="{option}">
                                <span class="flex w-full items-center justify-between gap-3">
                                    <span>{{ option.label }}</span>
                                    <span v-if="option.debt > 0" class="pf-debt">долг {{ formatNumber(option.debt) }} {{ option.currency }}</span>
                                </span>
                            </template>
                        </Select>
                        <small v-if="errors.order_id" class="pf-error">{{ errors.order_id }}</small>
                        <small v-else-if="selectedOrder" class="text-xs text-slate-500 dark:text-slate-400">
                            Долг по заказу: <b>{{ formatNumber(selectedOrder.debt) }} {{ selectedOrder.currency }}</b>
                        </small>
                        <small v-else class="text-xs text-slate-500 dark:text-slate-400">Без заказа платеж распределится на долги клиента (FIFO)</small>
                    </div>
                </section>
            </div>

            <section class="pf-card">
                <div class="grid w-full gap-4 sm:grid-cols-[minmax(0,1.4fr)_minmax(0,0.8fr)_minmax(0,1fr)]">
                    <div class="flex min-w-0 flex-col gap-2">
                        <label for="pf-amount" class="pf-label">Сумма<span class="text-red-500">*</span></label>
                        <InputNumber v-model="form.amount" inputId="pf-amount" :min="0" :maxFractionDigits="2" locale="ru-RU" placeholder="0"
                                     :invalid="!!errors.amount" fluid />
                        <small v-if="errors.amount" class="pf-error">{{ errors.amount }}</small>
                    </div>
                    <div class="flex min-w-0 flex-col gap-2">
                        <label for="pf-currency" class="pf-label">Валюта<span class="text-red-500">*</span></label>
                        <Select v-model="form.currency_id" :options="currencyOptions" optionLabel="label" optionValue="value" inputId="pf-currency"
                                :invalid="!!errors.currency_id" fluid />
                        <small v-if="errors.currency_id" class="pf-error">{{ errors.currency_id }}</small>
                    </div>
                    <div class="flex min-w-0 flex-col gap-2">
                        <label for="pf-date" class="pf-label">Дата<span class="text-red-500">*</span></label>
                        <DatePicker :modelValue="form.date" inputId="pf-date" dateFormat="dd.mm.yy" showIcon iconDisplay="input"
                                    :invalid="!!errors.date" fluid @update:modelValue="changeDate" />
                        <small v-if="errors.date" class="pf-error">{{ errors.date }}</small>
                    </div>
                </div>
            </section>

            <div class="grid gap-3 md:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
                <section class="pf-card">
                    <span class="pf-tile pf-amber size-10"><i class="pi pi-wallet" aria-hidden="true" /></span>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="pf-cashbox" class="pf-label">Касса<span class="text-red-500">*</span></label>
                        <Select v-model="form.cashbox_id" :options="cashboxGroups" optionLabel="label" optionValue="value"
                                optionGroupLabel="label" optionGroupChildren="items" inputId="pf-cashbox" placeholder="Выберите кассу"
                                :invalid="!!errors.cashbox_id" filter fluid>
                            <template #optiongroup="{option}">
                                <span class="inline-flex items-center gap-2 font-semibold"><i :class="['pi', option.icon]" aria-hidden="true" />{{ option.label }}</span>
                            </template>
                        </Select>
                        <small v-if="errors.cashbox_id" class="pf-error">{{ errors.cashbox_id }}</small>
                    </div>
                </section>

                <section class="pf-card">
                    <span class="pf-tile pf-purple size-10"><i class="pi pi-dollar" aria-hidden="true" /></span>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="pf-rate" class="pf-label">Курс доллара</label>
                        <InputNumber v-model="form.exchange_rate" inputId="pf-rate" :min="0" :maxFractionDigits="4" locale="ru-RU"
                                     placeholder="Курс на дату платежа" :invalid="!!errors.exchange_rate" fluid />
                        <small v-if="errors.exchange_rate" class="pf-error">{{ errors.exchange_rate }}</small>
                        <small v-else class="text-xs text-slate-500 dark:text-slate-400">Применяется, если валюта платежа отличается от валюты заказа</small>
                    </div>
                </section>
            </div>

            <section class="pf-card flex-col">
                <label for="pf-note" class="pf-label">Описание</label>
                <Textarea v-model="form.note" id="pf-note" rows="2" autoResize placeholder="Добавьте описание платежа..."
                          :invalid="!!errors.note" fluid />
                <small v-if="errors.note" class="pf-error">{{ errors.note }}</small>
            </section>
        </div>

        <template #footer>
            <div class="flex w-full flex-wrap items-center justify-between gap-3">
                <span class="text-sm text-slate-500 dark:text-slate-400">
                    <template v-if="Number(form.amount) > 0">Итого: <b class="text-slate-900 dark:text-white">{{ formatNumber(form.amount) }} {{ currencyName(form.currency_id) }}</b></template>
                </span>
                <div class="flex flex-wrap items-center gap-2">
                    <Button label="Отмена" severity="secondary" outlined :disabled="saving" @click="close" />
                    <Button :label="isEdit ? 'Сохранить' : 'Создать платеж'" icon="pi pi-check" :loading="saving" @click="save" />
                </div>
            </div>
        </template>
    </Dialog>
</template>

<style scoped>
.pf-card {
    display: flex;
    gap: .875rem;
    min-width: 0;
    padding: 1rem;
    border: 1px solid #e5ecf6;
    border-radius: .75rem;
    background: #ffffff;
}

.pf-tile {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    border-radius: .75rem;
    color: var(--pf-accent);
    background: var(--pf-tint);
}

.pf-blue { --pf-accent: #2563eb; --pf-tint: #eaf2ff; }
.pf-green { --pf-accent: #16a34a; --pf-tint: #e8f8ee; }
.pf-amber { --pf-accent: #d97706; --pf-tint: #fff4dd; }
.pf-purple { --pf-accent: #7c3aed; --pf-tint: #f1ebff; }
.pf-label { font-size: .875rem; font-weight: 600; color: #0f172a; }
.pf-error { font-size: .75rem; color: #dc2626; }
.pf-debt { padding: .05rem .45rem; border-radius: .4rem; font-size: .72rem; font-weight: 600; color: #b91c1c; background: #fdecee; white-space: nowrap; }

:global(.pf-footer) {
    border-top: 1px solid #e5ecf6;
    padding-top: 1rem !important;
}

/* `.dark` sits on <html>, so a plain ancestor selector keeps the scoped attribute on the element itself. */
.dark .pf-card { border-color: #334155; background: #182235; }
.dark .pf-blue { --pf-accent: #70aaff; --pf-tint: #1e3a5f; }
.dark .pf-green { --pf-accent: #65df93; --pf-tint: #173c2a; }
.dark .pf-amber { --pf-accent: #fbbf4b; --pf-tint: #3d2c10; }
.dark .pf-purple { --pf-accent: #bb94ff; --pf-tint: #33255a; }
.dark .pf-label { color: #f1f5f9; }
.dark .pf-error { color: #f87171; }
.dark .pf-debt { color: #fca5a5; background: rgb(239 68 68 / 15%); }
:global(.dark .pf-footer) { border-color: #334155; }
</style>
