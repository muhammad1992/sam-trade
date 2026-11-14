import {computed, reactive, watch} from 'vue'

/**
 * Category → product → warehouse filters shared by the warehouse pages.
 * Choosing a category limits the product list and clears a product from another category.
 */
export function useProductFilters(goods, initial = {}) {
    const initialItem = goods.find(good => good.id === initial.item_id)
    const filters = reactive({
        category_id: initialItem?.category_id ?? null,
        item_id: initialItem ? initialItem.id : null,
        warehouse_id: initial.warehouse_id ?? null,
    })
    const itemOptions = computed(() => filters.category_id == null
        ? goods
        : goods.filter(good => good.category_id === filters.category_id))

    watch(() => filters.category_id, () => {
        if (filters.item_id != null && !itemOptions.value.some(good => good.id === filters.item_id)) {
            filters.item_id = null
        }
    })

    const matches = row => (filters.category_id == null || row.category_id === filters.category_id)
        && (filters.item_id == null || row.item_id === filters.item_id)
        && (filters.warehouse_id == null || row.warehouse_id === filters.warehouse_id)
    const hasFilters = computed(() => filters.category_id != null || filters.item_id != null || filters.warehouse_id != null)
    const reset = () => {
        filters.category_id = null
        filters.item_id = null
        filters.warehouse_id = null
    }

    return {filters, itemOptions, matches, hasFilters, reset}
}
