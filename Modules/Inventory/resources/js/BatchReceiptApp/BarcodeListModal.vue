<script setup>
import {ref, computed} from 'vue'
import Dialog from 'primevue/dialog'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Button from 'primevue/button'

const props = defineProps({
    barcodes: {type: String, default: ''},
    // Mingle `wire` — barcode -> коробка xaritasini olish uchun.
    wire: {type: Object, default: null},
})

const emit = defineEmits(['update:barcodes'])

const visible = ref(false)
// barcode -> коробка barcode (yoki null/undefined — qutisiz)
const packageMap = ref({})

const barcodeList = computed(() => {
    if (!props.barcodes) return []
    return props.barcodes.split(',').map(b => b.trim()).filter(Boolean)
})

// Donalarni коробка bo'yicha guruhlaymiz; qutisizlar oxirida.
const groups = computed(() => {
    const byBox = new Map()

    for (const barcode of barcodeList.value) {
        const box = packageMap.value[barcode] || null
        const key = box || '__loose__'

        if (!byBox.has(key)) {
            byBox.set(key, {box, barcodes: []})
        }

        byBox.get(key).barcodes.push(barcode)
    }

    const boxed = []
    let loose = null

    for (const group of byBox.values()) {
        if (group.box) {
            boxed.push(group)
        } else {
            loose = group
        }
    }

    return loose ? [...boxed, loose] : boxed
})

async function open() {
    visible.value = true
    packageMap.value = {}

    if (props.wire && barcodeList.value.length > 0) {
        try {
            packageMap.value = (await props.wire.barcodePackages(barcodeList.value)) || {}
        } catch (e) {
            packageMap.value = {}
        }
    }
}

function remove(barcode) {
    emit('update:barcodes', barcodeList.value.filter(b => b !== barcode).join(', '))
}

defineExpose({open})
</script>

<template>
    <Dialog v-model:visible="visible" modal :style="{width: '500px'}">
        <template #header>
            <span class="font-semibold">Штрих-коды
                <span v-if="barcodeList.length > 0" class="text-sm font-normal text-gray-500">- {{ barcodeList.length }} шт</span>
            </span>
        </template>

        <div v-if="barcodeList.length > 0" class="flex flex-col gap-4">
            <div v-for="(group, gi) in groups" :key="group.box || ('loose-' + gi)">
                <div class="mb-1 flex items-center gap-2 text-sm font-medium">
                    <i class="pi" :class="group.box ? 'pi-box' : 'pi-inbox'" style="font-size: 12px"></i>
                    <span v-if="group.box" class="font-mono">Коробка {{ group.box }}</span>
                    <span v-else class="text-gray-500">Без коробки</span>
                    <span class="font-normal text-gray-400">— {{ group.barcodes.length }} шт</span>
                </div>

                <DataTable :value="group.barcodes" size="small">
                    <Column header="#" style="width: 50px">
                        <template #body="{index}">{{ index + 1 }}</template>
                    </Column>
                    <Column header="Штрих-код">
                        <template #body="{data}">
                            <span class="font-mono">{{ data }}</span>
                        </template>
                    </Column>
                    <Column header="" style="width: 60px">
                        <template #body="{data}">
                            <Button icon="pi pi-trash" severity="danger" text rounded size="small" @click="remove(data)" />
                        </template>
                    </Column>
                </DataTable>
            </div>
        </div>

        <div v-else class="p-4 text-center text-gray-400">
            Нет штрих-кодов
        </div>
    </Dialog>
</template>
