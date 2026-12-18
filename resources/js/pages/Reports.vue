<template>
    <div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h4 class="fw-bold mb-0"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Reports & Analytics</h4>
            <div class="d-flex gap-2">
                <select v-model="reportType" class="form-select form-select-sm" @change="load">
                    <option value="sales">Sales Report</option>
                    <option value="services">Service-wise Sales</option>
                    <option value="products">Product-wise Sales</option>
                    <option value="employees">Employee Commissions</option>
                    <option value="appointments">Appointments Report</option>
                    <option value="expenses">Expenses Report</option>
                    <option value="payments">Payments Report</option>
                </select>
                <input v-model="dateFrom" type="date" class="form-control form-control-sm" @change="load" />
                <input v-model="dateTo" type="date" class="form-control form-control-sm" @change="load" />
                <button class="btn btn-sm btn-outline-success" @click="exportReport('excel')">Excel</button>
                <button class="btn btn-sm btn-outline-danger" @click="exportReport('pdf')">PDF</button>
            </div>
        </div>

        <div class="spa-card p-3">
            <div class="table-responsive">
                <table v-if="rows.length" class="table table-sm table-hover align-middle">
                    <thead>
                        <tr><th v-for="col in columns" :key="col">{{ col }}</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="(r, idx) in rows" :key="idx">
                            <td v-for="col in columns" :key="col">{{ formatCell(r[col]) }}</td>
                        </tr>
                    </tbody>
                </table>
                <div v-else class="text-center text-muted py-5">No data found for selected filters</div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../services/api';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const reportType = ref('sales');
const dateFrom = ref(new Date(new Date().setDate(1)).toISOString().slice(0, 10));
const dateTo = ref(new Date().toISOString().slice(0, 10));
const rows = ref([]);

const columns = computed(() => (rows.value.length ? Object.keys(rows.value[0]) : []));

function formatCell(val) {
    if (val === null || val === undefined) return '-';
    if (typeof val === 'object') return val.name || val.user?.name || val.invoice_number || JSON.stringify(val);
    return val;
}

async function exportReport(format) {
    const res = await api.get(`/reports/${reportType.value}/export/${format}`, {
        params: { date_from: dateFrom.value, date_to: dateTo.value, branch_id: auth.selectedBranchId || undefined },
        responseType: 'blob',
    });
    const url = window.URL.createObjectURL(new Blob([res.data]));
    const a = document.createElement('a');
    a.href = url;
    a.download = `report-${reportType.value}.${format === 'excel' ? 'xlsx' : 'pdf'}`;
    a.click();
}

async function load() {
    const { data } = await api.get(`/reports/${reportType.value}`, {
        params: { date_from: dateFrom.value, date_to: dateTo.value, branch_id: auth.selectedBranchId || undefined },
    });
    rows.value = data.data || [];
}

onMounted(load);
</script>
