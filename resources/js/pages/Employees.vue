<template>
    <div>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0"><i class="bi bi-person-badge me-2 text-primary"></i>Staff & HR</h4>
            <button class="btn btn-sm btn-spa" @click="showModal = true"><i class="bi bi-plus-lg me-1"></i>Add Staff</button>
        </div>

        <div class="spa-card p-3 mb-4">
            <h6 class="fw-bold mb-3">Employees Directory</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Code</th><th>Name</th><th>Designation</th><th>Branch</th><th>Commission</th><th>Attendance</th></tr></thead>
                    <tbody>
                        <tr v-for="e in employees" :key="e.id">
                            <td class="fw-semibold">{{ e.employee_code }}</td>
                            <td>{{ e.user?.name }}<br><small class="text-muted">{{ e.user?.email }}</small></td>
                            <td>{{ e.designation }}</td>
                            <td>{{ e.branch?.name }}</td>
                            <td>{{ e.commission_rate }}{{ e.commission_type === 'fixed' ? '$' : '%' }}</td>
                            <td>
                                <button class="btn btn-sm btn-outline-success me-1" @click="checkIn(e.id)">Check In</button>
                                <button class="btn btn-sm btn-outline-secondary" @click="checkOut(e.id)">Check Out</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="showModal" class="modal d-block bg-dark bg-opacity-50" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title fw-bold">Add Staff Member</h5><button type="button" class="btn-close" @click="showModal = false"></button></div>
                    <form @submit.prevent="saveEmployee">
                        <div class="modal-body row g-2">
                            <div class="col-6"><label class="form-label small">Name</label><input v-model="form.name" class="form-control" required /></div>
                            <div class="col-6"><label class="form-label small">Email</label><input v-model="form.email" type="email" class="form-control" required /></div>
                            <div class="col-6"><label class="form-label small">Password</label><input v-model="form.password" type="password" class="form-control" required /></div>
                            <div class="col-6"><label class="form-label small">Role</label><select v-model="form.role" class="form-select"><option>Spa Therapist</option><option>Beautician</option><option>Hair Stylist</option><option>Receptionist</option><option>Branch Manager</option></select></div>
                            <div class="col-6"><label class="form-label small">Branch</label><select v-model="form.branch_id" class="form-select"><option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option></select></div>
                            <div class="col-6"><label class="form-label small">Designation</label><input v-model="form.designation" class="form-control" required /></div>
                            <div class="col-6"><label class="form-label small">Commission %</label><input v-model.number="form.commission_rate" type="number" class="form-control" /></div>
                            <div class="col-6"><label class="form-label small">Salary</label><input v-model.number="form.salary" type="number" class="form-control" /></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
                            <button type="submit" class="btn btn-spa">Create</button>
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
const employees = ref([]);
const branches = ref([]);
const showModal = ref(false);
const form = ref({ name: '', email: '', password: 'Password@123', role: 'Spa Therapist', branch_id: 1, designation: 'Therapist', commission_rate: 15, salary: 2000 });

async function saveEmployee() {
    await api.post('/employees', form.value);
    auth.notify('Staff member added');
    showModal.value = false;
    await load();
}

async function checkIn(id) {
    await api.post(`/employees/${id}/check-in`);
    auth.notify('Checked in');
}

async function checkOut(id) {
    await api.post(`/employees/${id}/check-out`);
    auth.notify('Checked out');
}

async function load() {
    const [e, b] = await Promise.all([api.get('/employees'), api.get('/branches')]);
    employees.value = e.data;
    branches.value = b.data;
    if (branches.value.length) form.value.branch_id = branches.value[0].id;
}
onMounted(load);
</script>
