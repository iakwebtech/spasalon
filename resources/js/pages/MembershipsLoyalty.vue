<template>
    <div>
        <h4 class="fw-bold mb-3"><i class="bi bi-gem me-2 text-primary"></i>Memberships, Packages, Loyalty & Coupons</h4>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="spa-card p-3 h-100">
                    <h6 class="fw-bold mb-3">Membership Plans</h6>
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Plan</th><th>Duration</th><th>Discount</th><th>Price</th></tr></thead>
                        <tbody>
                            <tr v-for="m in memberships" :key="m.id">
                                <td class="fw-semibold">{{ m.name }}</td>
                                <td>{{ m.duration_days }} days</td>
                                <td>{{ m.discount_percentage }}%</td>
                                <td class="fw-bold">${{ Number(m.price).toFixed(2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-md-6">
                <div class="spa-card p-3 h-100">
                    <h6 class="fw-bold mb-3">Session Packages</h6>
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Package</th><th>Service</th><th>Sessions</th><th>Price</th></tr></thead>
                        <tbody>
                            <tr v-for="p in packages" :key="p.id">
                                <td class="fw-semibold">{{ p.name }}</td>
                                <td>{{ p.service?.name }}</td>
                                <td>{{ p.total_sessions }}</td>
                                <td class="fw-bold">${{ Number(p.price).toFixed(2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-12">
                <div class="spa-card p-3">
                    <h6 class="fw-bold mb-3">Active Coupons</h6>
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Code</th><th>Name</th><th>Discount</th><th>Min Purchase</th><th>Used</th></tr></thead>
                        <tbody>
                            <tr v-for="c in coupons" :key="c.id">
                                <td><span class="badge bg-primary">{{ c.code }}</span></td>
                                <td>{{ c.name }}</td>
                                <td>{{ c.discount_value }}{{ c.discount_type === 'percentage' ? '%' : '$' }}</td>
                                <td>${{ Number(c.min_purchase_amount).toFixed(2) }}</td>
                                <td>{{ c.used_count }} / {{ c.usage_limit || '∞' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '../services/api';

const memberships = ref([]);
const packages = ref([]);
const coupons = ref([]);

onMounted(async () => {
    const [m, p, c] = await Promise.all([api.get('/memberships'), api.get('/packages'), api.get('/coupons')]);
    memberships.value = m.data;
    packages.value = p.data;
    coupons.value = c.data;
});
</script>
