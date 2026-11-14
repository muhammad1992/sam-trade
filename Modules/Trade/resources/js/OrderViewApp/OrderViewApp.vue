<script setup>
import {computed, ref} from 'vue'
import Button from 'primevue/button'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Menu from 'primevue/menu'
import Toast from 'primevue/toast'
import {useToast} from 'primevue/usetoast'
import PageHeader from '@/js/shared/listPage/PageHeader.vue'
import {mountPageAction} from '@/js/shared/listPage/composables.js'
import {formatDate, formatNumber} from '@/js/shared/listPage/format.js'
import {formatPhone, phoneHref} from '../CustomersApp/customers.js'
import {STATUS_CARDS} from '../OrdersApp/orders.js'
import {formatDateTime, historyEvents, PAYMENT_KINDS, signedAmount} from './orderView.js'

const props = defineProps({wire: Object, mingleData: {type: Object, default: () => ({})}})
const toast = useToast()
const {order, customer = null, items = [], payments = [], devices = [], urls = {}, can = {}} = props.mingleData

const tab = ref('items')
const exporting = ref(false)
const deviceSearch = ref('')
const printMenu = ref()

const money = value => `${formatNumber(value)} ${order.currency ?? ''}`.trim()
const status = STATUS_CARDS[order.status] ?? {badge: 'lp-badge-neutral', icon: 'pi-circle'}
const tabs = computed(() => [
    {value: 'items', label: 'Товары', icon: 'pi-box', count: items.length},
    {value: 'payments', label: 'Платежи', icon: 'pi-credit-card', count: payments.length},
    {value: 'devices', label: 'Устройства', icon: 'pi-qrcode', count: devices.length},
    {value: 'history', label: 'История', icon: 'pi-history', count: null},
])
const itemsTotal = computed(() => ({
    amount: items.reduce((total, item) => total + item.amount, 0),
    sum: items.reduce((total, item) => total + item.sum, 0),
}))
const filteredDevices = computed(() => {
    const search = deviceSearch.value.trim().toLocaleLowerCase('ru')
    return search
        ? devices.filter(device => `${device.barcode} ${device.good ?? ''}`.toLocaleLowerCase('ru').includes(search))
        : devices
})
const history = computed(() => historyEvents(order, payments))
const printItems = [
    {label: 'Квитанция', icon: 'pi pi-print', url: urls.receipt, target: '_blank'},
    {label: 'Квитанция (QZ Tray)', icon: 'pi pi-print', command: () => mountPageAction(props.wire, 'receipt')},
]

async function exportOrder() {
    exporting.value = true
    try {
        await props.wire.exportOrder()
    } catch (error) {
        console.error('Unable to export the order:', error)
        toast.add({severity: 'error', summary: 'Не удалось выгрузить Excel', detail: 'Попробуйте ещё раз.', life: 5000})
    } finally {
        exporting.value = false
    }
}
</script>

<template>
    <div class="lp-page flex min-w-0 flex-col gap-4">
        <Toast />
        <PageHeader title="Просмотр продажи" subtitle="Детальная информация о заказе" icon="pi-shopping-cart">
            <template #actions>
                <Button severity="secondary" aria-haspopup="true" @click="event => printMenu.toggle(event)">
                    <i class="pi pi-print" aria-hidden="true" />Печать<i class="pi pi-angle-down text-xs" aria-hidden="true" />
                </Button>
                <Button label="Экспорт" icon="pi pi-file-excel" severity="secondary" :loading="exporting" :disabled="!items.length" @click="exportOrder" />
                <Button v-if="urls.edit" as="a" :href="urls.edit" label="Редактировать" icon="pi pi-pencil" severity="warn" />
                <Button v-if="can.delete" label="Удалить" icon="pi pi-trash" severity="danger" @click="mountPageAction(wire, 'delete')" />
            </template>
        </PageHeader>
        <Menu ref="printMenu" :model="printItems" popup />

        <section class="lp-card ov-summary" aria-label="Заказ">
            <div class="flex flex-wrap items-center gap-3">
                <span class="text-sm font-semibold text-slate-500 dark:text-slate-400">Заказ №</span>
                <span class="text-2xl font-bold tracking-tight">{{ order.id }}</span>
                <span class="lp-badge" :class="status.badge"><i :class="['pi', status.icon, 'text-xs']" aria-hidden="true" />{{ order.status_label }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-1 text-sm text-slate-600 dark:text-slate-300">
                <span class="inline-flex items-center gap-2"><i class="pi pi-calendar-plus ov-muted" aria-hidden="true" />Создан: <b>{{ formatDateTime(order.created_at) }}</b></span>
                <span class="inline-flex items-center gap-2"><i class="pi pi-sync ov-muted" aria-hidden="true" />Обновлён: <b>{{ formatDateTime(order.updated_at) }}</b></span>
            </div>
        </section>

        <div class="grid gap-4 xl:grid-cols-[minmax(0,1.75fr)_minmax(0,1fr)]">
            <section class="lp-card ov-card" aria-labelledby="ov-info-title">
                <h2 id="ov-info-title" class="ov-card-title"><i class="pi pi-users ov-title-icon" aria-hidden="true" />Информация о заказе</h2>
                <div class="grid gap-x-8 md:grid-cols-2 md:divide-x md:divide-[var(--lp-border)]">
                    <dl class="ov-list">
                        <div>
                            <dt><i class="pi pi-user" aria-hidden="true" />Клиент</dt>
                            <dd>
                                <a v-if="customer?.url" :href="customer.url" class="lp-link inline-flex items-center gap-1.5">{{ customer.name }}<i class="pi pi-external-link text-xs" aria-hidden="true" /></a>
                                <template v-else>{{ customer?.name ?? 'Без клиента' }}</template>
                            </dd>
                        </div>
                        <div>
                            <dt><i class="pi pi-phone" aria-hidden="true" />Телефон</dt>
                            <dd><a v-if="customer?.phone" :href="phoneHref(customer.phone)" class="hover:text-blue-600">{{ formatPhone(customer.phone) }}</a><template v-else>—</template></dd>
                        </div>
                        <div>
                            <dt><i class="pi pi-id-card" aria-hidden="true" />ИНН</dt>
                            <dd>{{ customer?.inn?.length ? customer.inn.join(', ') : '—' }}</dd>
                        </div>
                        <div>
                            <dt><i class="pi pi-map-marker" aria-hidden="true" />Адрес</dt>
                            <dd>{{ customer?.address || '—' }}</dd>
                        </div>
                        <div>
                            <dt><i class="pi pi-comment" aria-hidden="true" />Примечание</dt>
                            <dd class="whitespace-pre-line">{{ customer?.note || '—' }}</dd>
                        </div>
                    </dl>
                    <dl class="ov-list md:pl-8">
                        <div>
                            <dt><i class="pi pi-calendar" aria-hidden="true" />Дата продажи</dt>
                            <dd>{{ formatDate(order.date) }}</dd>
                        </div>
                        <div>
                            <dt><i class="pi pi-warehouse" aria-hidden="true" />Склад</dt>
                            <dd>{{ order.warehouses.length ? order.warehouses.join(', ') : '—' }}</dd>
                        </div>
                        <div>
                            <dt><i class="pi pi-tag" aria-hidden="true" />Статус</dt>
                            <dd><span class="lp-badge" :class="status.badge">{{ order.status_label }}</span></dd>
                        </div>
                        <div>
                            <dt><i class="pi pi-money-bill" aria-hidden="true" />Валюта</dt>
                            <dd>{{ order.currency ?? '—' }}</dd>
                        </div>
                        <div v-if="order.delivery_information">
                            <dt><i class="pi pi-truck" aria-hidden="true" />Доставка</dt>
                            <dd class="whitespace-pre-line">{{ order.delivery_information }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section class="lp-card ov-card" aria-labelledby="ov-finance-title">
                <h2 id="ov-finance-title" class="ov-card-title"><i class="pi pi-database ov-title-icon" aria-hidden="true" />Финансовая информация</h2>
                <dl class="ov-finance">
                    <div>
                        <dt><i class="pi pi-calculator" aria-hidden="true" />Сумма заказа</dt>
                        <dd>{{ money(order.total_amount) }}</dd>
                    </div>
                    <div>
                        <dt><i class="pi pi-credit-card" aria-hidden="true" />Оплачено</dt>
                        <dd class="text-green-600 dark:text-green-400">{{ money(order.paid) }}</dd>
                    </div>
                    <div v-if="order.paid_from_account > 0" class="ov-finance-sub">
                        <dt>из них с баланса клиента</dt>
                        <dd>{{ money(order.paid_from_account) }}</dd>
                    </div>
                    <div>
                        <dt><i class="pi pi-percentage" aria-hidden="true" />Уступка (скидка)</dt>
                        <dd>{{ money(order.discount) }}</dd>
                    </div>
                    <div class="ov-finance-debt" :class="{'ov-finance-paid': order.debt <= 0}">
                        <dt><i :class="['pi', order.debt > 0 ? 'pi-exclamation-circle' : 'pi-check-circle']" aria-hidden="true" />{{ order.debt > 0 ? 'Долг' : 'Оплачен полностью' }}</dt>
                        <dd>{{ money(Math.max(order.debt, 0)) }}</dd>
                    </div>
                </dl>
            </section>
        </div>

        <nav class="lp-tabs" aria-label="Разделы заказа">
            <button v-for="item in tabs" :key="item.value" type="button" class="lp-tab" :aria-pressed="tab === item.value" @click="tab = item.value">
                <i :class="['pi', item.icon]" aria-hidden="true" />{{ item.label }}<template v-if="item.count !== null"> ({{ formatNumber(item.count) }})</template>
            </button>
        </nav>

        <section class="lp-card lp-table-card" :aria-label="tabs.find(item => item.value === tab).label">
            <DataTable v-if="tab === 'items'" :value="items" data-key="id" size="small" class="lp-table" :table-style="{minWidth: '820px'}">
                <Column header="№" style="width: 3.5rem"><template #body="{index}"><span class="font-semibold">{{ index + 1 }}</span></template></Column>
                <Column header="Категория">
                    <template #body="{data}"><span v-if="data.category" class="lp-badge lp-badge-info">{{ data.category }}</span><span v-else class="ov-muted">—</span></template>
                </Column>
                <Column header="Товар" style="min-width: 14rem">
                    <template #body="{data}">
                        <span class="inline-flex items-center gap-3"><span class="ov-good-icon"><i class="pi pi-box" aria-hidden="true" /></span><b>{{ data.good }}</b></span>
                    </template>
                </Column>
                <Column header="Кол-во" header-class="lp-center" body-class="lp-center"><template #body="{data}">{{ formatNumber(data.amount) }}</template></Column>
                <Column header="В коробках" header-class="lp-center" body-class="lp-center"><template #body="{data}">{{ data.package_breakdown ?? '—' }}</template></Column>
                <Column header="Цена" header-class="lp-num" body-class="lp-num"><template #body="{data}">{{ money(data.price) }}</template></Column>
                <Column header="Сумма" header-class="lp-num" body-class="lp-num"><template #body="{data}"><b>{{ money(data.sum) }}</b></template></Column>
                <template #footer>
                    <div class="flex flex-wrap justify-end gap-x-8 gap-y-1 text-sm">
                        <span>Всего: <b>{{ formatNumber(itemsTotal.amount) }} шт</b></span>
                        <span>Сумма: <b>{{ money(itemsTotal.sum) }}</b></span>
                    </div>
                </template>
                <template #empty><p class="py-10 text-center text-slate-500">В заказе нет товаров</p></template>
            </DataTable>

            <DataTable v-else-if="tab === 'payments'" :value="payments" data-key="key" size="small" class="lp-table" :table-style="{minWidth: '820px'}">
                <Column header="Дата" style="width: 7rem"><template #body="{data}">{{ formatDate(data.date) }}</template></Column>
                <Column header="Платёж">
                    <template #body="{data}">
                        <a v-if="data.payment_url" :href="data.payment_url" class="lp-link">№{{ data.payment_id }}</a>
                        <span v-else-if="data.payment_id">№{{ data.payment_id }}</span>
                        <span v-else class="ov-muted">—</span>
                    </template>
                </Column>
                <Column header="Тип">
                    <template #body="{data}"><span class="lp-badge" :class="PAYMENT_KINDS[data.kind].badge"><i :class="['pi', PAYMENT_KINDS[data.kind].icon, 'text-xs']" aria-hidden="true" />{{ PAYMENT_KINDS[data.kind].label }}</span></template>
                </Column>
                <Column header="Касса"><template #body="{data}">{{ data.cashbox ?? '—' }}</template></Column>
                <Column header="Описание"><template #body="{data}"><span class="lp-note" :title="data.note || undefined">{{ data.note || '—' }}</span></template></Column>
                <Column header="Сумма" header-class="lp-num" body-class="lp-num">
                    <template #body="{data}"><b :class="data.kind === 'change' ? 'text-amber-600 dark:text-amber-400' : 'text-green-600 dark:text-green-400'">{{ formatNumber(signedAmount(data)) }} {{ data.currency }}</b></template>
                </Column>
                <template #empty><p class="py-10 text-center text-slate-500">Платежей по заказу ещё нет</p></template>
            </DataTable>

            <template v-else-if="tab === 'devices'">
                <div v-if="devices.length > 10" class="flex justify-end border-b border-[var(--lp-border)] p-3">
                    <IconField class="w-full sm:w-72">
                        <InputIcon class="pi pi-search" />
                        <InputText v-model="deviceSearch" placeholder="Поиск по штрих-коду" aria-label="Поиск устройства" fluid />
                    </IconField>
                </div>
                <DataTable :value="filteredDevices" data-key="id" size="small" class="lp-table" :paginator="filteredDevices.length > 20" :rows="20" :table-style="{minWidth: '560px'}">
                    <Column header="№" style="width: 3.5rem"><template #body="{index}">{{ index + 1 }}</template></Column>
                    <Column header="Штрих-код"><template #body="{data}"><span class="font-mono font-semibold">{{ data.barcode }}</span></template></Column>
                    <Column header="Товар"><template #body="{data}">{{ data.good ?? '—' }}</template></Column>
                    <Column header="Статус"><template #body="{data}"><span class="lp-badge lp-badge-neutral">{{ data.status ?? '—' }}</span></template></Column>
                    <template #empty><p class="py-10 text-center text-slate-500">{{ devices.length ? 'Устройства не найдены' : 'В заказе нет устройств со штрих-кодом' }}</p></template>
                </DataTable>
            </template>

            <ol v-else class="ov-history">
                <li v-for="event in history" :key="event.key">
                    <span class="ov-history-icon" :class="`lp-tone-${event.tone}`"><i :class="['pi', event.icon]" aria-hidden="true" /></span>
                    <div class="flex min-w-0 flex-1 flex-wrap items-baseline justify-between gap-x-4 gap-y-0.5">
                        <div class="min-w-0">
                            <p class="font-semibold">{{ event.title }}</p>
                            <p v-if="event.detail" class="text-xs text-slate-500 dark:text-slate-400">{{ event.detail }}</p>
                        </div>
                        <div class="text-right">
                            <p v-if="event.amount != null" class="font-semibold tabular-nums">{{ formatNumber(event.amount) }} {{ event.currency }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ formatDateTime(event.at) }}</p>
                        </div>
                    </div>
                </li>
            </ol>
        </section>

        <div class="grid gap-4 md:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
            <section class="lp-card ov-card" aria-labelledby="ov-note-title">
                <h2 id="ov-note-title" class="ov-card-title"><i class="pi pi-pen-to-square ov-title-icon" aria-hidden="true" />Примечание к заказу</h2>
                <p class="whitespace-pre-line text-sm" :class="{'ov-muted': !order.note}">{{ order.note || '—' }}</p>
            </section>
            <section class="lp-card ov-total" aria-label="Итого к оплате">
                <span class="ov-total-icon"><i class="pi pi-calculator" aria-hidden="true" /></span>
                <span class="text-base font-semibold">Итого к оплате:</span>
                <span class="ml-auto text-2xl font-bold tracking-tight tabular-nums">{{ money(order.total) }}</span>
            </section>
        </div>
    </div>
</template>

<style scoped>
.ov-muted { color: var(--lp-muted); }
.ov-summary {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: .75rem 1.5rem;
    padding: .9rem 1.25rem;
}
.ov-card { display: flex; flex-direction: column; gap: .75rem; padding: 1rem 1.25rem; }
.ov-card-title { display: flex; align-items: center; gap: .6rem; font-size: 1rem; font-weight: 700; }
.ov-title-icon { color: #2563eb; font-size: 1.1rem; }
.dark .ov-title-icon { color: #7aa7ff; }

.ov-list > div {
    display: grid;
    grid-template-columns: 9.5rem minmax(0, 1fr);
    gap: .75rem;
    padding: .5rem 0;
    border-bottom: 1px dashed var(--lp-border);
    font-size: .85rem;
}
.ov-list > div:last-child { border-bottom: 0; }
.ov-list dt { display: inline-flex; align-items: center; gap: .5rem; color: var(--lp-muted); }
.ov-list dt .pi { font-size: .8rem; }
.ov-list dd { min-width: 0; font-weight: 600; overflow-wrap: anywhere; }

.ov-finance { display: flex; flex-direction: column; }
.ov-finance > div {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: .6rem .5rem;
    border-bottom: 1px solid var(--lp-border);
    font-size: .9rem;
}
.ov-finance dt { display: inline-flex; align-items: center; gap: .6rem; }
.ov-finance dt .pi { color: var(--lp-muted); }
.ov-finance dd { font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
.ov-finance .ov-finance-sub { padding-top: 0; padding-left: 2.1rem; color: var(--lp-muted); font-size: .78rem; }
.ov-finance .ov-finance-sub dd { font-weight: 600; }
.ov-finance .ov-finance-debt { margin-top: .5rem; border: 0; border-radius: .6rem; background: #fdecee; color: #b91c1c; font-size: 1rem; }
.ov-finance .ov-finance-debt dt .pi { color: inherit; }
.ov-finance .ov-finance-paid { background: #e3f8eb; color: #15803d; }
.dark .ov-finance .ov-finance-debt { background: rgb(239 68 68 / 15%); color: #fca5a5; }
.dark .ov-finance .ov-finance-paid { background: rgb(34 197 94 / 15%); color: #86efac; }

.ov-good-icon {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 2.25rem;
    height: 2.25rem;
    border-radius: .55rem;
    background: var(--lp-heading);
    color: var(--lp-muted);
}

.ov-history { display: flex; flex-direction: column; padding: .5rem 1.25rem; }
.ov-history > li { position: relative; display: flex; gap: .9rem; padding: .7rem 0; font-size: .85rem; }
.ov-history > li:not(:last-child)::before {
    position: absolute;
    top: 2.6rem;
    bottom: -.2rem;
    left: 1rem;
    width: 1px;
    background: var(--lp-border);
    content: '';
}
.ov-history-icon {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 2rem;
    height: 2rem;
    border-radius: 999px;
    color: var(--lp-accent);
    background: color-mix(in srgb, var(--lp-accent) 14%, transparent);
}

.ov-total {
    display: flex;
    align-items: center;
    gap: .9rem;
    padding: 1rem 1.25rem;
    border-color: #d8e6fe;
    background: linear-gradient(115deg, #ffffff 10%, #e8f0ff);
    color: #1d4ed8;
}
.ov-total-icon {
    display: grid;
    place-items: center;
    width: 2.5rem;
    height: 2.5rem;
    border-radius: .65rem;
    background: rgb(37 99 235 / 12%);
    font-size: 1.2rem;
}
.dark .ov-total { border-color: #2c3a51; background: color-mix(in srgb, #3b82f6 14%, #182235); color: #93c5fd; }
</style>
