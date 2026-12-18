<template>
    <div>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0"><i class="bi bi-building me-2 text-primary"></i>Branches</h4>
            <button class="btn btn-sm btn-spa" @click="showModal = true">+ Add Branch</button>
        </div>

        <div class="row g-3">
            <div v-for="b in branches" :key="b.id" class="col-md-6">
                <div class="spa-card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="fw-bold mb-0">{{ b.name }} <span class="badge bg-primary-subtle text-primary">{{ b.code }}</span></h6>
                            <small class="text-muted">{{ b.name_ar }}</small>
                        </div>
                        <span :class="['badge', b.is_active ? 'bg-success' : 'bg-secondary']">{{ b.is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                    <div class="small mt-2 text-muted">
                        <div><i class="bi bi-geo-alt me-1"></i> {{ b.address }}, {{ b.city }}, {{ b.country }}</div>
                        <div><i class="bi bi-telephone me-1"></i> {{ b.phone }} | {{ b.email }}</div>
                        <div><i class="bi bi-clock me-1"></i> {{ b.timezone }} ({{ b.currency }})</div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showModal" class="modal d-block bg-dark bg-opacity-50" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title fw-bold">Add Branch</h5><button type="button" class="btn-close" @click="showModal = false"></button></div>
                    <form @submit.prevent="saveBranch">
                        <div class="modal-body row g-2">
                            <div class="col-8"><label class="form-label small">Branch Name</label><input v-model="form.name" class="form-control" required /></div>
                            <div class="col-4"><label class="form-label small">Code</label><input v-model="form.code" class="form-control" required /></div>
                            <div class="col-6"><label class="form-label small">Phone</label><input v-model="form.phone" class="form-control" /></div>
                            <div class="col-6"><label class="form-label small">Email</label><input v-model="form.email" type="email" class="form-control" /></div>
                            <div class="col-12"><label class="form-label small">Address</label><input v-model="form.address" class="form-control" /></div>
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
const branches = ref([]);
const showModal = ref(false);
const form = ref({ name: '', code: '', phone: '', email: '', address: '', city: 'Dubai', country: 'UAE' });

async function saveBranch() {
    await api.post('/branches', form.value);
    auth.notify('Branch created');
    showModal.value = false;
    await load();
}

async function load() {
    const { data } = await api.get('/branches');
    branches.value = data;
}
onMounted(load);
</script>
