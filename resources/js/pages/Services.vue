<template>
    <div>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0"><i class="bi bi-scissors me-2 text-primary"></i>Services & Packages</h4>
            <button class="btn btn-sm btn-spa" @click="showModal = true"><i class="bi bi-plus-lg me-1"></i>Add Service</button>
        </div>

        <div class="spa-card p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Service (EN / AR)</th><th>Category</th><th>Duration</th><th>Price</th><th>Tax</th><th>Commission</th><th>Status</th></tr></thead>
                    <tbody>
                        <tr v-for="s in services" :key="s.id">
                            <td><div class="fw-semibold">{{ s.name }}</div><small class="text-muted">{{ s.name_ar }}</small></td>
                            <td>{{ s.category?.name }}</td>
                            <td>{{ s.duration_minutes }} min</td>
                            <td class="fw-bold">${{ Number(s.discount_price ?? s.price).toFixed(2) }}</td>
                            <td>{{ s.tax_rate }}%</td>
                            <td>{{ s.commission_value }}{{ s.commission_type === 'percentage' ? '%' : '$' }}</td>
                            <td><span :class="['badge', s.is_active ? 'bg-success' : 'bg-secondary']">{{ s.is_active ? 'Active' : 'Inactive' }}</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="showModal" class="modal d-block bg-dark bg-opacity-50" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title fw-bold">Add Service</h5><button type="button" class="btn-close" @click="showModal = false"></button></div>
                    <form @submit.prevent="saveService">
                        <div class="modal-body row g-2">
                            <div class="col-12"><label class="form-label small">Category</label><select v-model="form.category_id" class="form-select" required><option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option></select></div>
                            <div class="col-6"><label class="form-label small">Name (EN)</label><input v-model="form.name" class="form-control" required /></div>
                            <div class="col-6"><label class="form-label small">Name (AR)</label><input v-model="form.name_ar" class="form-control" /></div>
                            <div class="col-4"><label class="form-label small">Duration (min)</label><input v-model.number="form.duration_minutes" type="number" class="form-control" required /></div>
                            <div class="col-4"><label class="form-label small">Price</label><input v-model.number="form.price" type="number" step="0.01" class="form-control" required /></div>
                            <div class="col-4"><label class="form-label small">Tax %</label><input v-model.number="form.tax_rate" type="number" step="0.01" class="form-control" /></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
                            <button type="submit" class="btn btn-spa">Save</button>
                        </div>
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
const services = ref([]);
const categories = ref([]);
const showModal = ref(false);
const form = ref({ category_id: 1, name: '', name_ar: '', duration_minutes: 60, price: 80, tax_rate: 5 });

async function saveService() {
    await api.post('/services', form.value);
    auth.notify('Service created');
    showModal.value = false;
    await load();
}

async function load() {
    const [s, c] = await Promise.all([api.get('/services'), api.get('/service-categories')]);
    services.value = s.data;
    categories.value = c.data;
    if (categories.value.length) form.value.category_id = categories.value[0].id;
}
onMounted(load);
</script>
