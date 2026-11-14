<script setup>
defineProps({
    label: {type: String, required: true},
    value: {type: String, required: true},
    unit: {type: String, default: ''},
    icon: {type: String, required: true},
    tone: {type: String, default: 'blue'},
    trend: {type: Number, default: null},
    /** Shown after the trend number: a percentage by default, or e.g. '' for "+12 new". */
    trendUnit: {type: String, default: '%'},
    trendTitle: {type: String, default: 'По сравнению с предыдущим периодом'},
    emphasize: {type: Boolean, default: false},
})
</script>

<template>
    <article class="lp-stat" :class="`lp-tone-${tone}`">
        <span class="lp-stat-icon"><i :class="['pi', icon]" aria-hidden="true" /></span>
        <div class="flex min-w-0 flex-1 flex-col gap-1">
            <h2 class="text-xs font-medium text-slate-600 dark:text-slate-300">{{ label }}</h2>
            <p class="lp-stat-value" :class="{'lp-stat-value-accent': emphasize}">
                {{ value }}<span v-if="unit" class="lp-stat-unit">{{ unit }}</span>
            </p>
        </div>
        <span v-if="trend !== null" class="lp-trend" :class="trend >= 0 ? 'lp-trend-up' : 'lp-trend-down'" :title="trendTitle">
            <i :class="['pi', trend >= 0 ? 'pi-arrow-up' : 'pi-arrow-down']" aria-hidden="true" />{{ trend > 0 ? '+' : '' }}{{ trend }}{{ trendUnit }}
        </span>
    </article>
</template>
