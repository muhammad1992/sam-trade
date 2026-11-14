export const PAYMENT_KINDS = {
    order: {label: 'По заказу', badge: 'lp-badge-success', icon: 'pi-shopping-cart'},
    account: {label: 'С баланса клиента', badge: 'lp-badge-info', icon: 'pi-wallet'},
    change: {label: 'Сдача', badge: 'lp-badge-warn', icon: 'pi-replay'},
}

/** Within a day the customer pays first and gets the change back last. */
const KIND_ORDER = ['account', 'order', 'change']

/** "13.11.2026 14:25" from "2026-11-13 14:25". */
export function formatDateTime(value) {
    if (!value) {
        return '—'
    }

    const [date, time] = value.split(' ')

    return `${date.split('-').reverse().join('.')}${time ? ` ${time}` : ''}`
}

/** Money of the payments tab: the change goes back to the customer, so it is shown as an outflow. */
export const signedAmount = payment => payment.kind === 'change' ? -payment.amount : payment.amount

/**
 * What happened to the order: its creation, every payment and change by date, and its last update.
 * A prepayment may be dated before the order, yet it was spent on the order only once the order existed.
 */
export function historyEvents(order, payments) {
    const events = [
        {key: 'created', at: order.created_at, icon: 'pi-plus-circle', tone: 'blue', title: 'Заказ создан', detail: order.number},
        ...[...payments].sort((a, b) => a.date.localeCompare(b.date) || KIND_ORDER.indexOf(a.kind) - KIND_ORDER.indexOf(b.kind)).map(payment => ({
            key: payment.key,
            at: payment.date,
            icon: PAYMENT_KINDS[payment.kind].icon,
            tone: payment.kind === 'change' ? 'amber' : 'green',
            title: payment.kind === 'change' ? 'Выдана сдача' : `Оплата: ${PAYMENT_KINDS[payment.kind].label.toLowerCase()}`,
            detail: [payment.payment_id ? `Платёж №${payment.payment_id}` : null, payment.cashbox].filter(Boolean).join(' · '),
            amount: payment.amount,
            currency: payment.currency,
        })),
    ]

    if (order.updated_at && order.updated_at !== order.created_at) {
        events.push({key: 'updated', at: order.updated_at, icon: 'pi-pencil', tone: 'purple', title: 'Заказ изменён', detail: 'Последнее изменение'})
    }

    return events.filter(event => event.at)
}
