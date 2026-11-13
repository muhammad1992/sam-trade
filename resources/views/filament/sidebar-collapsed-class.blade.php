{{-- Sidebar yig'ilgan holatini <html> dagi `sidebar-collapsed` klassida aks ettiradi: birinchi chizishdan oldin saqlangan qiymatdan, keyin Alpine store'dan. Brend katagi CSS'i shu klassga tayanadi. --}}
<script>
    (() => {
        const syncSidebarClass = (isOpen) => document.documentElement.classList.toggle('sidebar-collapsed', ! isOpen)

        syncSidebarClass(localStorage.getItem('filament:sidebar:desktop_open') !== 'false')

        document.addEventListener('alpine:initialized', () => {
            window.Alpine.effect(() => syncSidebarClass(window.Alpine.store('sidebar').isOpen))
        })
    })()
</script>
