export function categoryForCashbox(cashboxes, cashboxId) {
    return cashboxes.find(cashbox => cashbox.id === cashboxId)?.category_id ?? null
}

export function cashboxesForCategory(cashboxes, categoryId) {
    return cashboxes
        .filter(cashbox => categoryId == null || cashbox.category_id === categoryId)
        .map(cashbox => ({label: cashbox.name, value: cashbox.id}))
}

export function selectCashboxCategory(row, categoryId, cashboxes) {
    row.cashbox_category_id = categoryId

    if (categoryId != null && categoryForCashbox(cashboxes, row.cashbox_id) !== categoryId) {
        row.cashbox_id = null
    }
}
