import {computed, onBeforeUnmount, onMounted, ref, watch} from 'vue'

export const RECORDS_CHANGED_EVENT = 'list-page-records-changed'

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
