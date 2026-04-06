<script setup>
import {ref, computed} from 'vue'
import Dialog from 'primevue/dialog'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Button from 'primevue/button'

const props = defineProps({
    barcodes: {type: String, default: ''},
})

const emit = defineEmits(['update:barcodes'])

const visible = ref(false)

const barcodeList = computed(() => {
    if (!props.barcodes) return []
    return props.barcodes.split(',').map(b => b.trim()).filter(Boolean)
})

function open() {
    visible.value = true
}

function remove(index) {
    const list = [...barcodeList.value]
    list.splice(index, 1)
    emit('update:barcodes', list.join(', '))
}

defineExpose({open})
</script>

<template>
    <Dialog v-model:visible="visible" modal :style="{width: '500px'}">
        <template #header>
            <span class="font-semibold">Штрих-коды <span v-if="barcodeList.length > 0" class="text-sm font-normal text-gray-500">- {{ barcodeList.length }} шт</span></span>
        </template>
        <DataTable :value="barcodeList" v-if="barcodeList.length > 0">
            <Column header="#" style="width: 50px">
                <template #body="{index}">{{ index + 1 }}</template>
            </Column>
            <Column header="Штрих-код">
                <template #body="{data}">
                    <span class="font-mono">{{ data }}</span>
                </template>
            </Column>
            <Column header="" style="width: 60px">
                <template #body="{index}">
                    <Button icon="pi pi-trash" severity="danger" text rounded size="small" @click="remove(index)" />
                </template>
            </Column>
        </DataTable>
        <div v-else class="p-4 text-center text-gray-400">
            Нет штрих-кодов
        </div>
    </Dialog>
</template>
