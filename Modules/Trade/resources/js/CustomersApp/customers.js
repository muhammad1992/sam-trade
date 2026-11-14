export const CUSTOMER_GROUPS = [
    {value: 'all', label: 'Все клиенты', icon: 'pi-users'},
    {value: 'debtors', label: 'С долгом', icon: 'pi-exclamation-circle'},
    {value: 'new', label: 'Новые за месяц', icon: 'pi-user-plus'},
]

export const STATUS_OPTIONS = [
    {value: 'all', label: 'Все'},
    {value: 'active', label: 'Активные'},
    {value: 'archived', label: 'Архив'},
]

/** Columns the user may hide; the email column is hidden by default as in the former Filament table. */
export const OPTIONAL_COLUMNS = [
    {key: 'phone', label: 'Телефон', visible: true},
    {key: 'email', label: 'Email', visible: false},
    {key: 'inn', label: 'ИНН', visible: true},
    {key: 'address', label: 'Адрес', visible: true},
    {key: 'note', label: 'Заметка', visible: true},
]

export const hasDebt = row => row.debt_uzs > 0 || row.debt_usd > 0

export const isNewCustomer = (row, monthStart) => !!row.created_at && row.created_at >= monthStart

const digitsOf = value => String(value ?? '').replace(/\D/g, '')

/**
 * "+998 90 123 45 67" for full Uzbek numbers, "90 123 45 67" for local ones; other values are shown as typed.
 */
export function formatPhone(phone) {
    const digits = digitsOf(phone)

    if (digits.length === 12 && digits.startsWith('998')) {
        return `+998 ${digits.slice(3, 5)} ${digits.slice(5, 8)} ${digits.slice(8, 10)} ${digits.slice(10)}`
    }
    if (digits.length === 9) {
        return `${digits.slice(0, 2)} ${digits.slice(2, 5)} ${digits.slice(5, 7)} ${digits.slice(7)}`
    }

    return phone?.trim() || null
}

export function phoneHref(phone) {
    const digits = digitsOf(phone)

    if (!digits) {
        return null
    }

    return `tel:+${digits.length === 9 ? `998${digits}` : digits}`
}

/**
 * Name, email, INN, address and note contain the text, or the phone contains its digits (spaces and "+" ignored).
 */
export function matchesSearch(row, query) {
    const text = query.trim().toLocaleLowerCase('ru')

    if (!text) {
        return true
    }

    const fields = [row.name, row.email, row.address, row.note, ...(row.inn ?? [])]
    if (fields.some(value => String(value ?? '').toLocaleLowerCase('ru').includes(text))) {
        return true
    }

    const digits = digitsOf(text)

    return digits.length >= 3 && digitsOf(row.phone).includes(digits)
}

export function matchesCustomerFilters(row, {group, status}, monthStart) {
    if (group === 'debtors' && !hasDebt(row)) {
        return false
    }
    if (group === 'new' && !isNewCustomer(row, monthStart)) {
        return false
    }

    return status === 'all' || row.status === (status === 'active')
}

export function customerCounts(rows, monthStart) {
    return {
        total: rows.length,
        active: rows.filter(row => row.status).length,
        archived: rows.filter(row => !row.status).length,
        debtors: rows.filter(hasDebt).length,
        new: rows.filter(row => isNewCustomer(row, monthStart)).length,
    }
}
