<script setup>
import IncomesTable from "./IncomesTable.vue";
import {onMounted, reactive, ref, watch} from 'vue';
import IncomeCreateForm from "./IncomeCreateForm.vue";
import moment from "moment/moment.js";

const props = defineProps({
    currencies: {
        type: Array,
        default: [],
    },
    cashboxes: {
        type: Array,
        default: [],
    },
    date: Array,
    cashbox_id: Number | String,
    wire: Object
});

const emit = defineEmits(['loadBalances']);

const incomes = ref([]);

watch([() => props.date], () => {
    // console.log(props.date, 'props.date')

    props.wire.loadIncomes()
        .then(data => {
            incomes.value = data.incomes
        })
});

const loadIncomes = () => {
    props.wire.loadIncomes()
        .then(data => {
            // console.log(data)
            incomes.value = data.incomes
        })

    emit('loadBalances');
}

onMounted(() => {
    setTimeout(() => {
        loadIncomes()
    }, 1000)
})

</script>

<template>
    <div class="incomes flex-1 overflow-y-scroll">
        <div class="text-3xl mb-4">Приход</div>


        <div class="card bg-white p-3" v-if="cashbox_id > 0">
            <IncomeCreateForm
                :currencies="currencies"
                :cashbox_id="cashbox_id"
                :wire="wire"
                @loadIncomes="loadIncomes()"
            />
        </div>

        <div class="mt-8">
            <IncomesTable
                :incomes="incomes"
                :currencies="currencies"
                :cashboxes="cashboxes"
                :cashbox_id="cashbox_id"
                :wire="wire"
                @loadIncomes="loadIncomes()"
            />
        </div>
    </div>
</template>

<style scoped>

</style>
