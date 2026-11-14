<script setup>
defineProps({
    label: {type: String, required: true},
    value: {type: String, required: true},
    unit: {type: String, default: ''},
    icon: {type: String, required: true},
    tone: {type: String, default: 'blue'},
    trend: {type: Number, default: null},
    emphasize: {type: Boolean, default: false},
})
</script>

<template>
    <article class="inv-stat" :class="`inv-tone-${tone}`">
        <span class="inv-stat-icon"><i :class="['pi', icon]" aria-hidden="true" /></span>
        <div class="flex min-w-0 flex-1 flex-col gap-1">
            <h2 class="text-xs font-medium text-slate-600 dark:text-slate-300">{{ label }}</h2>
            <p class="inv-stat-value" :class="{'inv-stat-value-accent': emphasize}">
                {{ value }}<span v-if="unit" class="inv-stat-unit">{{ unit }}</span>
            </p>
        </div>
        <span v-if="trend !== null" class="inv-trend" :class="trend >= 0 ? 'inv-trend-up' : 'inv-trend-down'" title="По сравнению с предыдущим периодом">
            <i :class="['pi', trend >= 0 ? 'pi-arrow-up' : 'pi-arrow-down']" aria-hidden="true" />{{ trend > 0 ? '+' : '' }}{{ trend }}%
        </span>
    </article>
</template>
