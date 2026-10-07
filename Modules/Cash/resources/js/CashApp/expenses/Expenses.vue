<script setup>
import {onMounted, ref, watch} from "vue";
import ExpensesTable from "./ExpensesTable.vue";
import ExpenseCreateForm from "./ExpenseCreateForm.vue";

const props = defineProps({
    currencies: {
        type: Array,
        default: [],
    },
    cashboxes: {
        type: Array,
        default: [],
    },
    categories: {
        type: Array,
        default: [],
    },
    date: Array,
    cashbox_id: Number | String,
    attachmentRules: {
        type: Object,
        required: true,
    },
    wire: Object
});

const emit = defineEmits(['loadBalances']);

const expenses = ref([]);

watch([() => props.date], () => {
    // console.log(props.date, 'props.date')

    props.wire.loadExpenses()
        .then(data => {
            expenses.value = data.expenses
        })
});

const loadExpenses = () => {
    props.wire.loadExpenses()
        .then(data => {
            // console.log(data)
            expenses.value = data.expenses
        })

    emit('loadBalances');
}

onMounted(() => {
    setTimeout(() => {
        loadExpenses()
    }, 1000)
})
</script>

<template>

    <div class="expenses flex-1 overflow-y-scroll">
        <div class="text-3xl mb-4">Расход</div>

        <div class="card bg-white p-3" v-if="cashbox_id > 0">
            <ExpenseCreateForm
                :currencies="currencies"
                :categories="categories"
                :cashbox_id="cashbox_id"
                :attachmentRules="attachmentRules"
                :wire="wire"
                @loadExpenses="loadExpenses()"
            />
        </div>

        <div class="mt-8">
            <ExpensesTable
                :expenses="expenses"
                :currencies="currencies"
                :cashboxes="cashboxes"
                :categories="categories"
                :cashbox_id="cashbox_id"
                :attachmentRules="attachmentRules"
                :wire="wire"
                @loadExpenses="loadExpenses()"
            />
        </div>
    </div>

</template>

<style scoped>

</style>
