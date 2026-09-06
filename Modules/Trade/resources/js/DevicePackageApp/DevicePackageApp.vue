<script setup>
import {ref, computed, onMounted, onUnmounted} from 'vue'
import {useToast} from 'primevue/usetoast'
import Toast from 'primevue/toast'
import Select from 'primevue/select'
import InputText from 'primevue/inputtext'
import Button from 'primevue/button'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'

const props = defineProps({
    wire: Object,
    wireId: String,
    mingleData: {type: Object, default: () => ({})}
})

const toast = useToast()
const wire = props.wire

const goods = props.mingleData.goods || []
const isEdit = !!props.mingleData.packageId

// Form state
const form = ref({
    model_id: null,
    barcode: '',
    container_number: '',
    note: '',
})

const devices = ref([])
const barcodeInput = ref('')
const saving = ref(false)

// Options
const goodOptions = computed(() => goods.map(g => ({label: g.name, value: g.id})))

// Total devices count
const totalDevices = computed(() => devices.value.length)

// Global barcode scanner support
let scanBuffer = ''
let scanTimeout = null

function onGlobalKeydown(e) {
    if (document.activeElement?.classList?.contains('barcode-global-input')) return

    if (e.key === 'Enter' && scanBuffer.length > 0) {
        e.preventDefault()
        processScan(scanBuffer)
        scanBuffer = ''
        clearTimeout(scanTimeout)
        return
    }

    if (e.key.length === 1) {
        scanBuffer += e.key
        clearTimeout(scanTimeout)
        scanTimeout = setTimeout(() => { scanBuffer = '' }, 200)
    }
}

onMounted(() => {
    document.addEventListener('keydown', onGlobalKeydown)

    // Edit mode — load existing data
    if (props.mingleData.packageData) {
        const pd = props.mingleData.packageData
        form.value = {
            model_id: pd.model_id,
            barcode: pd.barcode,
            container_number: pd.container_number || '',
            note: pd.note || '',
        }
        devices.value = (pd.devices || []).map(d => ({...d, scanned: false, existing: true}))
    }
})
onUnmounted(() => document.removeEventListener('keydown', onGlobalKeydown))

// Barcode scan from input
function onBarcodeScan() {
    const barcode = barcodeInput.value.trim()
    barcodeInput.value = ''
    processScan(barcode)
}

function processScan(barcode) {
    if (!barcode) return

    // "C" bilan boshlansa — korobka barcode
    if (barcode.startsWith('C')) {
        form.value.barcode = barcode
        toast.add({severity: 'info', summary: 'Штрих-код коробки установлен', detail: barcode, life: 2000})
        return
    }

    // Aks holda — device barcode
    // Duplicate check
    const existing = devices.value.find(d => d.barcode === barcode)
    if (existing) {
        existing.scanned = true
        toast.add({severity: 'info', summary: 'Устройство отсканировано', detail: barcode, life: 2000})
        return
    }

    const emptyIdx = devices.value.findIndex(d => !d.barcode)
    if (emptyIdx >= 0) {
        devices.value[emptyIdx].barcode = barcode
        devices.value[emptyIdx].factory_number = barcode
        devices.value[emptyIdx].scanned = true
    } else {
        devices.value.push({
            barcode: barcode,
            factory_number: barcode,
            scanned: true,
        })
    }
}

function removeDevice(index) {
    devices.value.splice(index, 1)
}

function addDevice() {
    devices.value.push({
        barcode: '',
        factory_number: '',
        scanned: true,
    })
}

async function save() {
    if (!form.value.model_id) {
        toast.add({severity: 'error', summary: 'Выберите товар', life: 3000})
        return
    }
    if (!form.value.barcode) {
        toast.add({severity: 'error', summary: 'Введите штрих-код коробки', life: 3000})
        return
    }

    saving.value = true

    try {
        const data = {
            package_id: props.mingleData.packageId || null,
            model_id: form.value.model_id,
            barcode: form.value.barcode,
            container_number: form.value.container_number || '',
            note: form.value.note || '',
            devices: devices.value
                .filter(d => d.barcode && d.scanned)
                .map(d => ({
                    barcode: d.barcode,
                    factory_number: d.barcode,
                })),
        }

        const result = await wire.save(data)

        if (result.success) {
            toast.add({severity: 'success', summary: result.message, life: 3000})
            for (const error of result.confirmation?.errors || []) {
                toast.add({severity: 'warn', summary: 'Устройство не подтверждено', detail: `${error.barcode}: ${error.reason}`, life: 8000})
            }
            devices.value.forEach(d => { d.scanned = false })
            if (!isEdit) {
                form.value = {model_id: form.value.model_id, barcode: '', container_number: '', note: ''}
                devices.value = []
            }
        } else {
            toast.add({severity: 'error', summary: result.message, life: 5000})
        }
    } catch (e) {
        toast.add({severity: 'error', summary: 'Ошибка сохранения', detail: e.message, life: 5000})
    } finally {
        saving.value = false
    }
}
</script>

<template>
    <div v-bind="$attrs">
        <!-- Tepasi: Товар, Штрих-код коробки, Контейнер, Примечание -->
        <div class="mb-4 grid grid-cols-4 gap-4">
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium text-gray-950 dark:text-white">Товар <span class="text-red-500">*</span></label>
                <Select v-model="form.model_id" :options="goodOptions" optionLabel="label" optionValue="value"
                        placeholder="Выберите товар" filter fluid />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium text-gray-950 dark:text-white">Штрих-код коробки <span class="text-red-500">*</span></label>
                <InputText v-model="form.barcode" placeholder="Штрих-код коробки..." fluid />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium text-gray-950 dark:text-white">Номер контейнера</label>
                <InputText v-model="form.container_number" placeholder="Номер контейнера..." fluid />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium text-gray-950 dark:text-white">Примечание</label>
                <InputText v-model="form.note" placeholder="Примечание..." fluid />
            </div>
        </div>

        <!-- Barcode skaner -->
        <div class="mb-4">
            <label class="text-sm font-medium text-gray-950 dark:text-white">Сканируйте штрих-код устройства</label>
            <InputText v-model="barcodeInput" @keydown.enter.prevent="onBarcodeScan"
                       placeholder="Штрих-код устройства..." class="barcode-global-input mt-1 w-full" autofocus />
        </div>

        <!-- Jadval: Devices -->
        <DataTable :value="devices" stripedRows showGridlines class="mb-4"
                   emptyMessage="Отсканируйте штрих-код устройства или добавьте вручную">
            <Column header="#" style="width: 50px">
                <template #body="{index}">{{ index + 1 }}</template>
            </Column>
            <Column header="Штрих-код" style="min-width: 250px">
                <template #body="{data}">
                    <InputText v-model="data.barcode" :readonly="data.existing" placeholder="Штрих-код..." fluid />
                </template>
            </Column>
            <Column header="Заводской номер" style="min-width: 250px">
                <template #body="{data}">
                    <span>{{ data.barcode }}</span>
                </template>
            </Column>
            <Column header="Подтверждение">
                <template #body="{data}">{{ data.scanned ? 'Отсканировано' : 'Ожидает сканирования' }}</template>
            </Column>
            <Column header="" style="width: 60px">
                <template #body="{index}">
                    <Button icon="pi pi-trash" severity="danger" text rounded size="small"
                            @click="removeDevice(index)" />
                </template>
            </Column>
        </DataTable>

        <div class="mb-4 text-center">
            <Button label="Добавить устройство" icon="pi pi-plus" severity="secondary" outlined @click="addDevice" />
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Наличие подтверждается только для отсканированных устройств. Остальной состав коробки сохраняется.</p>
        </div>

        <!-- Footer -->
        <div class="mt-4 flex items-center justify-between">
            <Button :label="isEdit ? 'Сохранить' : 'Создать'" icon="pi pi-check" :loading="saving" @click="save" />

            <span v-if="totalDevices > 0" class="text-sm font-medium text-gray-600 dark:text-gray-400">
                Всего: <strong class="text-primary-600">{{ totalDevices }}</strong> устройств
            </span>
        </div>

        <Toast />
    </div>
</template>
