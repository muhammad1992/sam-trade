const numberFormatter = new Intl.NumberFormat('ru-RU', {maximumFractionDigits: 2})

export const formatNumber = value => numberFormatter.format(Number(value) || 0)

export const formatDate = value => value ? value.slice(0, 10).split('-').reverse().join('.') : '—'

export const toDateKey = date => date
    ? `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
    : null

export const parseDateKey = value => {
    const [year, month, day] = value.split('-').map(Number)
    return new Date(year, month - 1, day)
}

export const addDays = (dateKey, days) => {
    const date = parseDateKey(dateKey)
    date.setDate(date.getDate() + days)
    return toDateKey(date)
}

export const monthRange = dateKey => {
    const date = parseDateKey(dateKey)
    return [new Date(date.getFullYear(), date.getMonth(), 1), new Date(date.getFullYear(), date.getMonth() + 1, 0)]
}

export const plural = (count, one, few, many) => {
    const mod10 = Math.abs(count) % 10
    const mod100 = Math.abs(count) % 100
    if (mod10 === 1 && mod100 !== 11) {
        return one
    }
    if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) {
        return few
    }
    return many
}

export const sumBy = (rows, field) => rows.reduce((total, row) => total + (Number(row[field]) || 0), 0)

export const totalsByCurrency = (rows, field = 'total') => rows.reduce((totals, row) => {
    if (row[field] == null || row.currency_id == null) {
        return totals
    }
    totals[row.currency_id] = (totals[row.currency_id] || 0) + Number(row[field])
    return totals
}, {})

/**
 * "1 248 750 000 сум · 1 200 $" — base currency first, zero totals skipped.
 */
export const formatMoneyTotals = (totals, currencies, baseCurrencyId) => {
    const ids = Object.keys(totals).map(Number).filter(id => totals[id])
    if (!ids.length) {
        return `0 ${currencies.find(currency => currency.id === baseCurrencyId)?.name ?? ''}`.trim()
    }
    return ids
        .sort((a, b) => (a === baseCurrencyId ? -1 : b === baseCurrencyId ? 1 : a - b))
        .map(id => `${formatNumber(totals[id])} ${currencies.find(currency => currency.id === id)?.name ?? ''}`.trim())
        .join(' · ')
}

export const percentChange = (current, previous) => previous ? Math.round((current - previous) / previous * 100) : null
