export const UZS_ID = 1

export const TABS = [
    {value: 'all', label: 'Все переводы'},
    {value: 'today', label: 'Сегодня'},
    {value: 'week', label: 'За неделю'},
    {value: 'month', label: 'За месяц'},
    {value: 'deleted', label: 'Удалённые'},
]

export function toDateKey(date) {
    if (!date) {
        return null
    }

    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')

    return `${date.getFullYear()}-${month}-${day}`
}

export function parseDateKey(key) {
    const [year, month, day] = key.split('-').map(Number)

    return new Date(year, month - 1, day)
}

export function monthPeriod(todayKey) {
    const today = parseDateKey(todayKey)

    return [new Date(today.getFullYear(), today.getMonth(), 1), new Date(today.getFullYear(), today.getMonth() + 1, 0)]
}

export function formatDateKey(key) {
    return key ? key.split('-').reverse().join('.') : '—'
}

export function formatAmount(value) {
    return new Intl.NumberFormat('ru-RU', {maximumFractionDigits: 2}).format(value || 0)
}

export function pluralize(count, [one, few, many]) {
    const lastTwo = Math.abs(count) % 100
    const last = lastTwo % 10

    if (lastTwo > 10 && lastTwo < 20) {
        return many
    }
    if (last === 1) {
        return one
    }

    return last >= 2 && last <= 4 ? few : many
}

export function transfersLabel(count) {
    return `${count} ${pluralize(count, ['перевод', 'перевода', 'переводов'])}`
}

function matchesTab(row, tab, todayKey) {
    if (tab === 'deleted') {
        return row.deleted
    }
    if (row.deleted) {
        return false
    }
    if (tab === 'today') {
        return row.date === todayKey
    }
    if (tab === 'week') {
        const weekStart = parseDateKey(todayKey)
        weekStart.setDate(weekStart.getDate() - 6)

        return row.date >= toDateKey(weekStart) && row.date <= todayKey
    }
    if (tab === 'month') {
        return row.date.slice(0, 7) === todayKey.slice(0, 7)
    }

    return true
}

function matchesCashboxesAndCurrency(row, filters) {
    return (filters.fromCashboxId == null || row.from_cashbox_id === filters.fromCashboxId)
        && (filters.toCashboxId == null || row.to_cashbox_id === filters.toCashboxId)
        && (filters.currencyId == null || row.currency_id === filters.currencyId)
}

/**
 * Rows of the loaded period that match the cashbox, currency and tab filters.
 */
export function filterTransfers(rows, filters, todayKey) {
    return rows.filter(row => matchesCashboxesAndCurrency(row, filters) && matchesTab(row, filters.tab, todayKey))
}

export function tabCounts(rows, filters, todayKey) {
    return Object.fromEntries(TABS.map(tab => [
        tab.value,
        rows.filter(row => matchesCashboxesAndCurrency(row, filters) && matchesTab(row, tab.value, todayKey)).length,
    ]))
}

function sumByCurrency(rows) {
    return rows.reduce((totals, row) => {
        totals[row.currency_id] = (totals[row.currency_id] || 0) + row.amount

        return totals
    }, {})
}

/**
 * Cards above the table. When exactly one side is filtered ("От кассы" or "До кассы"), income and expense are
 * that cashbox's incoming and outgoing transfers for the tab; otherwise both are the total of the shown transfers.
 */
export function transferStats(rows, filters, todayKey) {
    const shown = filterTransfers(rows, filters, todayKey)
    const cashboxId = (filters.fromCashboxId == null) !== (filters.toCashboxId == null)
        ? (filters.fromCashboxId ?? filters.toCashboxId)
        : null
    let income = sumByCurrency(shown)
    let expense = income

    if (cashboxId != null && filters.tab !== 'deleted') {
        const scoped = filterTransfers(rows, {...filters, fromCashboxId: null, toCashboxId: null}, todayKey)
        income = sumByCurrency(scoped.filter(row => row.to_cashbox_id === cashboxId))
        expense = sumByCurrency(scoped.filter(row => row.from_cashbox_id === cashboxId))
    }

    const currencyIds = new Set([...Object.keys(income), ...Object.keys(expense)])
    const net = Object.fromEntries([...currencyIds].map(id => [id, (income[id] || 0) - (expense[id] || 0)]))

    return {count: shown.length, cashboxId, income, expense, net}
}

export function sortTransfers(rows, direction = 'desc') {
    const sign = direction === 'asc' ? 1 : -1

    return [...rows].sort((first, second) => sign * (
        first.date.localeCompare(second.date)
        || String(first.time || '').localeCompare(String(second.time || ''))
        || first.id - second.id
    ))
}

/**
 * Groups the rows of the current page by date; the count and totals of a group cover all its rows, not only the page.
 */
export function groupByDate(pageRows, allRows) {
    const groups = new Map()

    for (const row of pageRows) {
        if (!groups.has(row.date)) {
            const dayRows = allRows.filter(candidate => candidate.date === row.date)
            groups.set(row.date, {date: row.date, count: dayRows.length, totals: sumByCurrency(dayRows), rows: []})
        }
        groups.get(row.date).rows.push(row)
    }

    return [...groups.values()]
}

/**
 * Page buttons like [1, 2, 3, 4, '…', 18]: the first and last page, the current page and its neighbours.
 */
export function pageNumbers(current, total) {
    if (total <= 7) {
        return Array.from({length: total}, (_, index) => index + 1)
    }

    const pages = new Set([1, total, current - 1, current, current + 1])
    if (current <= 4) {
        [2, 3, 4, 5].forEach(page => pages.add(page))
    }
    if (current >= total - 3) {
        [total - 4, total - 3, total - 2, total - 1].forEach(page => pages.add(page))
    }

    const sorted = [...pages].filter(page => page >= 1 && page <= total).sort((a, b) => a - b)

    return sorted.flatMap((page, index) => index > 0 && page - sorted[index - 1] > 1 ? ['…', page] : [page])
}

export function formatTotals(totals, currencies, currencyId = null) {
    const ids = currencyId != null
        ? [currencyId]
        : currencies.map(currency => currency.id).filter(id => id === UZS_ID || totals[id])

    return ids.map(id => `${formatAmount(totals[id])} ${currencies.find(currency => currency.id === id)?.name ?? ''}`.trim())
}

const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
})[char])

export function printableHtml({rows, period, currencies}) {
    const body = groupByDate(rows, rows).map(group => `
        <tr class="group"><td colspan="5">${formatDateKey(group.date)} (${transfersLabel(group.count)})</td>
            <td colspan="2">Итого: ${escapeHtml(formatTotals(group.totals, currencies).join(' · '))}</td></tr>
        ${group.rows.map(row => `<tr>
            <td>${escapeHtml(row.number)}</td>
            <td>${formatDateKey(row.date)} ${escapeHtml(row.time)}</td>
            <td>${escapeHtml(row.from_cashbox)}</td>
            <td>${escapeHtml(row.to_cashbox)}</td>
            <td class="amount">${formatAmount(row.amount)}</td>
            <td>${escapeHtml(row.currency)}</td>
            <td>${escapeHtml(row.note || '—')}</td>
        </tr>`).join('')}`).join('')

    return `<!doctype html><html lang="ru"><head><meta charset="utf-8"><title>Переводы между кассами</title>
<style>
body { font: 12px/1.4 system-ui, sans-serif; color: #0f172a; margin: 24px; }
h1 { font-size: 18px; margin: 0 0 4px; } p { margin: 0 0 16px; color: #475569; }
table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
th { background: #f1f5f9; } .group td { background: #eef4ff; font-weight: 600; } .amount { text-align: right; white-space: nowrap; }
</style></head><body>
<h1>Переводы между кассами</h1><p>Период: ${formatDateKey(period[0])} – ${formatDateKey(period[1])} · ${transfersLabel(rows.length)}</p>
<table><thead><tr><th>№</th><th>Дата</th><th>От кассы</th><th>До кассы</th><th>Сумма</th><th>Валюта</th><th>Примечание</th></tr></thead>
<tbody>${body}</tbody></table></body></html>`
}
