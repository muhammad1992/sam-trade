export const PAYMENT_STATUS_OPTIONS = [
    {id: 'paid', name: 'Оплачен'},
    {id: 'partial', name: 'Оплачен частично'},
    {id: 'unpaid', name: 'Не оплачен'},
]

export const STATUS_CARDS = {
    1: {label: 'Новые', icon: 'pi-shopping-cart', tone: 'blue', badge: 'lp-badge-info'},
    2: {label: 'В обработке', icon: 'pi-sync', tone: 'amber', badge: 'lp-badge-warn'},
    3: {label: 'Завершённые', icon: 'pi-check-circle', tone: 'green', badge: 'lp-badge-success'},
}

/**
 * Filters every order field except its status, which the status cards choose separately.
 */
export function matchesOrderFilters(row, filters) {
    return (filters.customer_id == null || row.customer_id === filters.customer_id)
        && (filters.category_id == null || row.category_ids.includes(filters.category_id))
        && (filters.item_id == null || row.item_ids.includes(filters.item_id))
        && (filters.payment_status == null || row.payment_status === filters.payment_status)
        && (filters.cashbox_id == null || row.cashbox_ids.includes(filters.cashbox_id))
}

export function statusCounts(rows) {
    return rows.reduce((counts, row) => {
        counts[row.status] = (counts[row.status] || 0) + 1
        return counts
    }, {})
}

export function totalsByCurrency(rows, field = 'total') {
    return rows.reduce((totals, row) => {
        totals[row.currency_id] = (totals[row.currency_id] || 0) + Number(row[field])
        return totals
    }, {})
}

/**
 * How many units of each good the sales contain and in how many sales, the best-selling first,
 * with each good's share of all units.
 */
export function productTotals(rows) {
    const byGood = new Map()

    for (const product of rows.flatMap(row => row.products)) {
        const total = byGood.get(product.id) ?? {id: product.id, name: product.name, amount: 0, orders: 0}
        total.amount += Number(product.amount)
        total.orders += 1
        byGood.set(product.id, total)
    }

    const items = [...byGood.values()].sort((a, b) => b.amount - a.amount || a.name.localeCompare(b.name, 'ru'))
    const total = items.reduce((sum, item) => sum + item.amount, 0)

    return {
        items: items.map(item => ({...item, share: total ? Math.round(item.amount / total * 1000) / 10 : 0})),
        total,
    }
}

export function productsSummary(row) {
    return row.products.map(product => `${product.name} — ${product.amount} шт`).join('\n')
}
