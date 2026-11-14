import {computed, onBeforeUnmount, onMounted, reactive, ref, watch} from 'vue'

export const RECORDS_CHANGED_EVENT = 'inventory-records-changed'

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

/**
 * Client-side pagination; jumps back to the first page whenever the source rows change.
 */
export function usePagination(rows, perPage = 25) {
    const first = ref(0)
    const pageSize = ref(perPage)
    const pagedRows = computed(() => rows.value.slice(first.value, first.value + pageSize.value))

    watch([rows, pageSize], () => {
        first.value = 0
    })

    return {first, pageSize, pagedRows}
}

/**
 * Reloads the app after the Filament page finished a create/edit/delete action.
 */
export function onRecordsChanged(callback) {
    let stopListening = null

    onMounted(() => {
        stopListening = window.Livewire?.on(RECORDS_CHANGED_EVENT, callback) ?? null
    })
    onBeforeUnmount(() => stopListening?.())
}

/**
 * Opens an action (with its Filament modal) defined on the parent Filament page.
 */
export function mountPageAction(wire, name, args = {}) {
    if (!wire?.$parent) {
        console.error(`Cannot open the Filament action [${name}]: the parent page component is missing.`)
        return
    }

    return wire.$parent.mountAction(name, args)
}

export function printPage() {
    window.print()
}
