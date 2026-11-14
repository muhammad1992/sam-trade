<script setup>
import Button from 'primevue/button'
import Select from 'primevue/select'

defineProps({
    filters: {type: Object, required: true},
    categories: {type: Array, required: true},
    items: {type: Array, required: true},
    warehouses: {type: Array, required: true},
    fields: {type: Array, default: () => ['category', 'item', 'warehouse']},
    canReset: {type: Boolean, default: false},
})
defineEmits(['reset'])
</script>

<template>
    <section class="lp-card lp-filters" aria-label="Фильтры">
        <slot name="start" />
        <template v-for="field in fields" :key="field">
            <div v-if="field === 'category'" class="lp-field">
                <label for="lp-filter-category">Категория</label>
                <Select v-model="filters.category_id" :options="categories" option-label="name" option-value="id" input-id="lp-filter-category" placeholder="Все категории" show-clear filter fluid />
            </div>
            <div v-else-if="field === 'item'" class="lp-field">
                <label for="lp-filter-item">Товар</label>
                <Select v-model="filters.item_id" :options="items" option-label="name" option-value="id" input-id="lp-filter-item" placeholder="Выберите товар" empty-message="Нет товаров" show-clear filter fluid />
            </div>
            <div v-else-if="field === 'warehouse'" class="lp-field">
                <label for="lp-filter-warehouse">Склад</label>
                <Select v-model="filters.warehouse_id" :options="warehouses" option-label="name" option-value="id" input-id="lp-filter-warehouse" placeholder="Все склады" show-clear fluid />
            </div>
        </template>
        <slot name="end" />
        <Button label="Сбросить" icon="pi pi-refresh" severity="danger" text class="lp-reset" :disabled="!canReset" @click="$emit('reset')" />
    </section>
</template>
