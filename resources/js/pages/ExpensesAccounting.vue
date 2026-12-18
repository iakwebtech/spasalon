<template>
    <div>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0"><i class="bi bi-calculator me-2 text-primary"></i>Expenses & Accounting</h4>
            <button class="btn btn-sm btn-spa" @click="showModal = true">+ Record Expense</button>
        </div>

        <div v-if="summary" class="row g-3 mb-4">
            <div class="col-md-3"><div class="spa-card p-3"><small class="text-muted">Gross Sales</small><div class="fs-5 fw-bold text-success">${{ Number(summary.profit_and_loss.gross_sales).toFixed(2) }}</div></div></div>
            <div class="col-md-3"><div class="spa-card p-3"><small class="text-muted">Approved Expenses</small><div class="fs-5 fw-bold text-danger">${{ Number(summary.profit_and_loss.expenses).toFixed(2) }}</div></div></div>
            <div class="col-md-3"><div class="spa-card p-3"><small class="text-muted">Tax Collected</small><div class="fs-5 fw-bold">${{ Number(summary.profit_and_loss.tax_collected).toFixed(2) }}</div></div></div>
            <div class="col-md-3"><div class="spa-card p-3"><small class="text-muted">Net Profit</small><div class="fs-5 fw-bold text-primary">${{ Number(summary.profit_and_loss.net_profit).toFixed(2) }}</div></div></div>
        </div>

        <div class="spa-card p-3">
            <h6 class="fw-bold mb-3">Expense Ledger</h6>
            <table class="table table-hover align-middle">
                <thead><tr><th>Date</th><th>Title</th><th>Category</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                    <tr v-for="ex in expenses" :key="ex.id">
                        <td>{{ ex.expense_date }}</td>
                        <td class="fw-semibold">{{ ex.title }}</td>
                        <td>{{ ex.category?.name }}</td>
                        <td>{{ ex.payment_method }}</td>
                        <td class="fw-bold">${{ Number(ex.amount).toFixed(2) }}</td>
                        <td><span :class="['badge', ex.status === 'approved' ? 'bg-success' : 'bg-warning text-dark']">{{ ex.status }}</span></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="showModal" class="modal d-block bg-dark bg-opacity-50" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title fw-bold">Record Expense</h5><button type="button" class="btn-close" @click="showModal = false"></button></div>
                    <form @submit.prevent="saveExpense">
                        <div class="modal-body row g-2">
                            <div class="col-12"><label class="form-label small">Category</label><select v-model="form.category_id" class="form-select"><option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option></select></div>
                            <div class="col-12"><label class="form-label small">Title</label><input v-model="form.title" class="form-control" required /></div>
                            <div class="col-6"><label class="form-label small">Amount</label><input v-model.number="form.amount" type="number" step="0.01" class="form-control" required /></div>
                            <div class="col-6"><label class="form-label small">Date</label><input v-model="form.expense_date" type="date" class="form-control" required /></div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button><button type="submit" class="btn btn-spa">Save</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '../services/api';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const summary = ref(null);
const expenses = ref([]);
const categories = ref([]);
const showModal = ref(false);
const form = ref({ branch_id: 1, category_id: 1, title: '', amount: 0, expense_date: new Date().toISOString().slice(0, 10), payment_method: 'cash' });

async function saveExpense() {
    await api.post('/expenses', form.value);
    auth.notify('Expense recorded');
    showModal.value = false;
    await load();
}

async function load() {
    const [sum, exp, cats] = await Promise.all([api.get('/accounting/summary'), api.get('/expenses'), api.get('/expense-categories')]);
    summary.value = sum.data;
    expenses.value = exp.data.data || [];
    categories.value = cats.data;
    if (categories.value.length) form.value.category_id = categories.value[0].id;
}
onMounted(load);
</script>
