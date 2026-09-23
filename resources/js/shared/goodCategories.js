export function categoryOptions(categories) {
    return categories.map(category => ({value: category.id, label: category.name}))
}

export function goodsForCategory(goods, categoryId, selectedItemId = null) {
    return goods
        .filter(good => categoryId == null || good.category_id === categoryId || good.id === selectedItemId)
        .map(good => ({label: good.name, value: good.id}))
}
