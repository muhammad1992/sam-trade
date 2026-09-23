export function categoryOptions(categories) {
    return categories.map(category => ({value: category.id, label: category.name}))
}

export function goodsForCategory(goods, categoryId, selectedItemId = null) {
    return goods
        .filter(good => categoryId == null || good.category_id === categoryId || good.id === selectedItemId)
        .map(good => ({label: good.name, value: good.id}))
}

export function changeItemCategory(item, categoryId, goods) {
    item.category_id = categoryId

    if (categoryId == null || item.item_id == null) {
        return
    }

    const good = goods.find(good => good.id === item.item_id)
    if (good?.category_id !== categoryId) {
        item.item_id = null
        item.item_name = ''
        item.price = 0
    }
}
