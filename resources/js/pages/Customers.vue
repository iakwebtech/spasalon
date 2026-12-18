<template>
    <div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h4 class="fw-bold mb-0"><i class="bi bi-people me-2 text-primary"></i>Customers (CRM)</h4>
            <div class="d-flex gap-2">
                <input v-model="search" type="search" class="form-control form-control-sm" placeholder="Search name/mobile/code..." @input="load" />
                <button class="btn btn-sm btn-outline-success" @click="exportFile('excel')"><i class="bi bi-file-earmark-excel me-1"></i>Excel</button>
                <button class="btn btn-sm btn-outline-danger" @click="exportFile('pdf')"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</button>
                <button class="btn btn-sm btn-spa" @click="openCreate"><i class="bi bi-plus-lg me-1"></i>Add Customer</button>
            </div>
        </div>

        <div class="spa-card p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Code</th><th>Name</th><th>Mobile</th><th>Email</th><th>Loyalty</th><th>Wallet</th><th>Membership</th><th>Actions</th></tr></thead>
                    <tbody>
                        <tr v-for="c in customers" :key="c.id">
                            <td class="fw-semibold">{{ c.code }}</td>
                            <td>{{ c.name }}</td>
                            <td>{{ c.mobile }}</td>
                            <td>{{ c.email || '-' }}</td>
                            <td><span class="badge bg-warning-subtle text-warning">{{ c.loyalty_points }} pts</span></td>
                            <td class="fw-semibold">${{ Number(c.wallet_balance).toFixed(2) }}</td>
                            <td><span v-if="c.active_membership" class="badge bg-primary">{{ c.active_membership.membership?.name }}</span><span v-else class="text-muted small">None</span></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary me-1" @click="viewProfile(c.id)">Profile</button>
                                <button class="btn btn-sm btn-outline-secondary" @click="editCustomer(c)">Edit</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Create/Edit Modal -->
        <div v-if="showModal" class="modal d-block bg-dark bg-opacity-50" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title fw-bold">{{ editingId ? 'Edit Customer' : 'Register Customer' }}</h5><button type="button" class="btn-close" @click="showModal = false"></button></div>
                    <form @submit.prevent="saveCustomer">
                        <div class="modal-body row g-3">
                            <div class="col-md-6"><label class="form-label small fw-semibold">Full Name</label><input v-model="form.name" class="form-control" required /></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">Mobile</label><input v-model="form.mobile" class="form-control" required /></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">Email</label><input v-model="form.email" type="email" class="form-control" /></div>
                            <div class="col-md-3"><label class="form-label small fw-semibold">Gender</label><select v-model="form.gender" class="form-select"><option value="female">Female</option><option value="male">Male</option><option value="other">Other</option></select></div>
                            <div class="col-md-3"><label class="form-label small fw-semibold">Date of Birth</label><input v-model="form.date_of_birth" type="date" class="form-control" /></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">Skin Preferences</label><input v-model="form.skin_preferences" class="form-control" /></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">Hair Preferences</label><input v-model="form.hair_preferences" class="form-control" /></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">Allergies</label><input v-model="form.allergies" class="form-control" /></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">Contraindications</label><input v-model="form.contraindications" class="form-control" /></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
                            <button type="submit" class="btn btn-spa">Save Customer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Customer 360 Profile Modal -->
        <div v-if="profile" class="modal d-block bg-dark bg-opacity-50" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title fw-bold">{{ profile.name }} ({{ profile.code }})</h5><button type="button" class="btn-close" @click="profile = null"></button></div>
                    <div class="modal-body">
                        <div class="row g-2 mb-3">
                            <div class="col-md-4"><div class="border rounded p-2"><small class="text-muted">Wallet</small><div class="fw-bold">${{ Number(profile.wallet_balance).toFixed(2) }}</div></div></div>
                            <div class="col-md-4"><div class="border rounded p-2"><small class="text-muted">Loyalty Points</small><div class="fw-bold">{{ profile.loyalty_points }}</div></div></div>
                            <div class="col-md-4"><div class="border rounded p-2"><small class="text-muted">Outstanding Balance</small><div class="fw-bold text-danger">${{ Number(profile.outstanding_balance || 0).toFixed(2) }}</div></div></div>
                        </div>
                        <p class="small"><strong>Skin:</strong> {{ profile.skin_preferences || '-' }} | <strong>Hair:</strong> {{ profile.hair_preferences || '-' }}</p>
                        <p v-if="profile.allergies" class="small text-danger"><strong>Allergies:</strong> {{ profile.allergies }}</p>
                        <h6 class="fw-bold mt-3">Recent Appointments ({{ profile.appointments?.length || 0 }})</h6>
                        <ul class="list-group list-group-flush small mb-3">
                            <li v-for="a in (profile.appointments || []).slice(0, 5)" :key="a.id" class="list-group-item d-flex justify-content-between">
                                <span>{{ a.appointment_date }} - {{ a.booking_code }}</span>
                                <span class="badge bg-primary">{{ a.status }}</span>
                            </li>
                        </ul>
                    </div>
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
const customers = ref([]);
const search = ref('');
const showModal = ref(false);
const editingId = ref(null);
const profile = ref(null);
const form = ref({ name: '', mobile: '', email: '', gender: 'female', date_of_birth: '', skin_preferences: '', hair_preferences: '', allergies: '', contraindications: '' });

function openCreate() {
    editingId.value = null;
    form.value = { name: '', mobile: '', email: '', gender: 'female', date_of_birth: '', skin_preferences: '', hair_preferences: '', allergies: '', contraindications: '' };
    showModal.value = true;
}

function editCustomer(c) {
    editingId.value = c.id;
    form.value = { ...c };
    showModal.value = true;
}

async function saveCustomer() {
    if (editingId.value) {
        await api.put(`/customers/${editingId.value}`, form.value);
        auth.notify('Customer updated');
    } else {
        await api.post('/customers', form.value);
        auth.notify('Customer created');
    }
    showModal.value = false;
    await load();
}

async function viewProfile(id) {
    const { data } = await api.get(`/customers/${id}`);
    profile.value = data;
}

async function exportFile(type) {
    const res = await api.get(`/customers/export/${type}`, { responseType: 'blob' });
    const url = window.URL.createObjectURL(new Blob([res.data]));
    const a = document.createElement('a');
    a.href = url;
    a.download = `customers.${type === 'excel' ? 'xlsx' : 'pdf'}`;
    a.click();
}

async function load() {
    const { data } = await api.get('/customers', { params: { search: search.value || undefined } });
    customers.value = data.data || [];
}

onMounted(load);
</script>
