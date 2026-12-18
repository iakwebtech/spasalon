<template>
    <div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <h4 class="fw-bold mb-0">{{ auth.tr('dashboard') }}</h4>
            <div class="d-flex gap-2 align-items-center">
                <input v-model="dateFrom" type="date" class="form-control form-control-sm" @change="load" />
                <input v-model="dateTo" type="date" class="form-control form-control-sm" @change="load" />
                <button class="btn btn-sm btn-spa" @click="load"><i class="bi bi-arrow-clockwise"></i></button>
            </div>
        </div>

        <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>

        <template v-else-if="data">
            <!-- KPI Grid -->
            <div class="row g-3 mb-4">
                <div v-for="card in kpiCards" :key="card.label" class="col-6 col-md-4 col-xl-3">
                    <div class="spa-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="text-muted small">{{ card.label }}</div>
                                <div class="fs-4 fw-bold mt-1">{{ card.value }}</div>
                            </div>
                            <span :class="['badge rounded-pill p-2', card.badge]">
                                <i :class="['bi fs-5', card.icon]"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="row g-3 mb-4">
                <div class="col-lg-8">
                    <div class="spa-card p-3 h-100">
                        <h6 class="fw-bold mb-3">Daily Revenue Trend (Last 14 Days)</h6>
                        <div style="height: 260px;">
                            <Line v-if="revenueChartData" :data="revenueChartData" :options="{ responsive: true, maintainAspectRatio: false }" />
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="spa-card p-3 h-100">
                        <h6 class="fw-bold mb-3">Payment Method Breakdown</h6>
                        <div style="height: 260px;">
                            <Doughnut v-if="paymentChartData" :data="paymentChartData" :options="{ responsive: true, maintainAspectRatio: false }" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Popular Services & Top Employees -->
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="spa-card p-3 h-100">
                        <h6 class="fw-bold mb-3">Popular Services</h6>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead><tr><th>Service</th><th class="text-end">Qty</th><th class="text-end">Revenue</th></tr></thead>
                                <tbody>
                                    <tr v-for="s in data.popular_services" :key="s.name">
                                        <td>{{ s.name }}</td>
                                        <td class="text-end">{{ s.total_qty }}</td>
                                        <td class="text-end fw-semibold">${{ Number(s.total_revenue).toFixed(2) }}</td>
                                    </tr>
                                    <tr v-if="!data.popular_services.length"><td colspan="3" class="text-center text-muted py-3">No service sales yet</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="spa-card p-3 h-100">
                        <h6 class="fw-bold mb-3">Top-Performing Employees</h6>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead><tr><th>Employee</th><th class="text-end">Services</th><th class="text-end">Sales</th></tr></thead>
                                <tbody>
                                    <tr v-for="e in data.top_employees" :key="e.employee_id">
                                        <td>{{ e.employee?.user?.name || 'Staff' }}</td>
                                        <td class="text-end">{{ e.services_count }}</td>
                                        <td class="text-end fw-semibold">${{ Number(e.total_sales).toFixed(2) }}</td>
                                    </tr>
                                    <tr v-if="!data.top_employees.length"><td colspan="3" class="text-center text-muted py-3">No employee sales yet</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Line, Doughnut } from 'vue-chartjs';
import { Chart as ChartJS, Title, Tooltip, Legend, LineElement, PointElement, CategoryScale, LinearScale, ArcElement } from 'chart.js';
import api from '../services/api';
import { useAuthStore } from '../stores/auth';

ChartJS.register(Title, Tooltip, Legend, LineElement, PointElement, CategoryScale, LinearScale, ArcElement);

const auth = useAuthStore();
const today = new Date().toISOString().slice(0, 10);
const dateFrom = ref(today);
const dateTo = ref(today);
const loading = ref(false);
const data = ref(null);

const kpiCards = computed(() => {
    if (!data.value) return [];
    const k = data.value.kpis;
    return [
        { label: auth.tr('todaySales'), value: `$${Number(k.today_sales).toFixed(2)}`, icon: 'bi-currency-dollar', badge: 'bg-success-subtle text-success' },
        { label: auth.tr('netRevenue'), value: `$${Number(k.net_revenue).toFixed(2)}`, icon: 'bi-graph-up-arrow', badge: 'bg-primary-subtle text-primary' },
        { label: auth.tr('todayAppointments'), value: k.today_appointments, icon: 'bi-calendar-check', badge: 'bg-info-subtle text-info' },
        { label: 'Completed / Pending / Cancelled', value: `${k.completed_appointments} / ${k.pending_appointments} / ${k.cancelled_appointments}`, icon: 'bi-check2-circle', badge: 'bg-warning-subtle text-warning' },
        { label: 'Walk-in Customers', value: k.walk_in_customers, icon: 'bi-person-walking', badge: 'bg-secondary-subtle text-secondary' },
        { label: 'Total / New Customers', value: `${k.total_customers} / ${k.new_customers}`, icon: 'bi-people', badge: 'bg-primary-subtle text-primary' },
        { label: 'Active / Available Staff', value: `${k.active_staff} / ${k.available_staff}`, icon: 'bi-person-badge', badge: 'bg-success-subtle text-success' },
        { label: auth.tr('outstandingBalances'), value: `$${Number(k.outstanding_balances).toFixed(2)}`, icon: 'bi-exclamation-circle', badge: 'bg-danger-subtle text-danger' },
    ];
});

const revenueChartData = computed(() => {
    const rows = data.value?.charts?.daily_revenue || [];
    return {
        labels: rows.map((r) => r.date),
        datasets: [{
            label: 'Revenue ($)',
            data: rows.map((r) => Number(r.total)),
            borderColor: '#6f42c1',
            backgroundColor: 'rgba(111, 66, 193, 0.15)',
            tension: 0.3,
        }],
    };
});

const paymentChartData = computed(() => {
    const rows = data.value?.charts?.payment_breakdown || [];
    return {
        labels: rows.map((r) => r.payment_method.toUpperCase()),
        datasets: [{
            data: rows.map((r) => Number(r.total)),
            backgroundColor: ['#6f42c1', '#198754', '#0dcaf0', '#ffc107', '#dc3545'],
        }],
    };
});

async function load() {
    loading.value = true;
    try {
        const res = await api.get('/dashboard', {
            params: {
                date_from: dateFrom.value,
                date_to: dateTo.value,
                branch_id: auth.selectedBranchId || undefined,
            },
        });
        data.value = res.data;
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    load();
    window.addEventListener('spa-branch-changed', load);
});
onUnmounted(() => window.removeEventListener('spa-branch-changed', load));
</script>
