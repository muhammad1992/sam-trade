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
    <section class="inv-card inv-filters inv-no-print" aria-label="Фильтры">
        <slot name="start" />
        <template v-for="field in fields" :key="field">
            <div v-if="field === 'category'" class="inv-field">
                <label for="inv-filter-category">Категория</label>
                <Select v-model="filters.category_id" :options="categories" option-label="name" option-value="id" input-id="inv-filter-category" placeholder="Все категории" show-clear filter fluid />
            </div>
            <div v-else-if="field === 'item'" class="inv-field">
                <label for="inv-filter-item">Товар</label>
                <Select v-model="filters.item_id" :options="items" option-label="name" option-value="id" input-id="inv-filter-item" placeholder="Выберите товар" empty-message="Нет товаров" show-clear filter fluid />
            </div>
            <div v-else-if="field === 'warehouse'" class="inv-field">
                <label for="inv-filter-warehouse">Склад</label>
                <Select v-model="filters.warehouse_id" :options="warehouses" option-label="name" option-value="id" input-id="inv-filter-warehouse" placeholder="Все склады" show-clear fluid />
            </div>
        </template>
        <slot name="end" />
        <Button label="Сбросить" icon="pi pi-refresh" severity="danger" text class="inv-reset" :disabled="!canReset" @click="$emit('reset')" />
    </section>
</template>
