export const PAYMENT_TABS = [
    {value: 'all', label: 'Все платежи', icon: null},
    {value: 'order', label: 'Оплата по заказам', icon: 'pi-shopping-cart'},
    {value: 'prepayment', label: 'Предоплаты', icon: 'pi-database'},
    {value: 'debt', label: 'Погашение долга', icon: 'pi-replay'},
]

export const CASHBOX_CATEGORY_ICONS = {Банк: 'pi-building-columns', Карта: 'pi-credit-card', Наличными: 'pi-money-bill'}

const matchesFilters = (row, filters) => (filters.customer_id == null || row.customer_id === filters.customer_id)
    && (filters.order_id == null || row.order_id === filters.order_id)
    && (filters.cashbox_id == null || row.cashbox_id === filters.cashbox_id)
    && (filters.currency_id == null || row.currency_id === filters.currency_id)

export function filterPayments(rows, filters, tab = 'all') {
    return rows.filter(row => matchesFilters(row, filters) && (tab === 'all' || row.kind === tab))
}

export function paymentTabCounts(rows, filters) {
    return Object.fromEntries(PAYMENT_TABS.map(item => [item.value, filterPayments(rows, filters, item.value).length]))
}

export function amountsByCurrency(rows) {
    return rows.reduce((totals, row) => {
        totals[row.currency_id] = (totals[row.currency_id] || 0) + Number(row.amount)
        return totals
    }, {})
}

/**
 * Average payment in the base currency; a payment without a stored base amount counts only when it is in that currency.
 */
export function averageBaseAmount(rows, baseCurrencyId) {
    const amounts = rows
        .map(row => row.amount_uzs ?? (row.currency_id === baseCurrencyId ? row.amount : null))
        .filter(amount => amount != null)

    return amounts.length ? amounts.reduce((total, amount) => total + Number(amount), 0) / amounts.length : 0
}

export function orderOptions(rows) {
    return [...new Set(rows.map(row => row.order_id).filter(Boolean))]
        .sort((first, second) => second - first)
        .map(id => ({id, name: `Заказ #${id}`}))
}
