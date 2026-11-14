<script setup>
defineProps({
    title: {type: String, required: true},
    subtitle: {type: String, default: ''},
    icon: {type: String, required: true},
})
</script>

<template>
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex min-w-0 items-center gap-3">
            <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-blue-100 dark:bg-blue-500/15 dark:text-blue-300 dark:ring-blue-500/25">
                <i :class="['pi', icon, 'text-2xl']" aria-hidden="true" />
            </span>
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ title }}</h1>
                <p v-if="subtitle" class="text-sm text-slate-500 dark:text-slate-400">{{ subtitle }}</p>
            </div>
        </div>
        <div class="inv-no-print flex flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </header>
</template>
