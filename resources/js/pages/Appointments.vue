<template>
    <div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h4 class="fw-bold mb-0"><i class="bi bi-calendar-check me-2 text-primary"></i>Appointments</h4>
            <div class="d-flex gap-2">
                <input v-model="filterDate" type="date" class="form-control form-control-sm" @change="load" />
                <select v-model="viewMode" class="form-select form-select-sm" style="width: 150px;">
                    <option value="list">Daily Schedule</option>
                    <option value="employee">By Employee (Drag & Drop)</option>
                    <option value="room">By Room</option>
                </select>
                <button class="btn btn-sm btn-spa" @click="showModal = true"><i class="bi bi-plus-lg me-1"></i>New Booking</button>
            </div>
        </div>

        <!-- Daily Schedule Table -->
        <div v-if="viewMode === 'list'" class="spa-card p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Code</th><th>Date & Time</th><th>Customer</th><th>Type</th><th>Services & Staff</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <tr v-for="a in appointments" :key="a.id">
                            <td class="fw-semibold">{{ a.booking_code }}</td>
                            <td>{{ a.appointment_date }}<br><small class="text-muted">{{ a.start_time?.slice(0, 5) }} - {{ a.end_time?.slice(0, 5) }}</small></td>
                            <td>{{ a.customer?.name }}<br><small class="text-muted">{{ a.customer?.mobile }}</small></td>
                            <td><span class="badge bg-info-subtle text-info">{{ a.booking_type }}</span></td>
                            <td>
                                <div v-for="s in a.services" :key="s.id" class="small">
                                    {{ s.service?.name }} <span class="text-muted">({{ s.employee?.user?.name || 'Any' }} / {{ s.room?.room_number || '-' }})</span>
                                </div>
                            </td>
                            <td class="fw-bold">${{ Number(a.total_amount).toFixed(2) }}</td>
                            <td><span :class="['badge', statusBadge(a.status)]">{{ a.status }}</span></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button v-if="a.status === 'confirmed'" class="btn btn-outline-primary" @click="setStatus(a.id, 'checked_in')">Check In</button>
                                    <button v-if="a.status === 'checked_in'" class="btn btn-outline-info" @click="setStatus(a.id, 'in_progress')">Start</button>
                                    <button v-if="a.status === 'in_progress'" class="btn btn-outline-success" @click="setStatus(a.id, 'completed')">Complete</button>
                                    <button v-if="!['completed', 'cancelled'].includes(a.status)" class="btn btn-outline-danger" @click="setStatus(a.id, 'cancelled')">Cancel</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!appointments.length"><td colspan="8" class="text-center text-muted py-4">No appointments found for this date</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Employee Drag-and-Drop Board -->
        <div v-else-if="viewMode === 'employee'" class="row g-3">
            <div v-for="emp in employees" :key="emp.id" class="col-md-4" @dragover.prevent @drop="onDropEmployee($event, emp.id)">
                <div class="spa-card p-3 h-100">
                    <h6 class="fw-bold border-bottom pb-2 mb-2">{{ emp.user?.name }} <small class="text-muted">({{ emp.designation }})</small></h6>
                    <div
                        v-for="a in appointmentsForEmployee(emp.id)"
                        :key="a.id"
                        draggable="true"
                        @dragstart="draggedApt = a"
                        class="border rounded-3 p-2 mb-2 bg-body-tertiary"
                        style="cursor: grab;"
                    >
                        <div class="d-flex justify-content-between small fw-bold">
                            <span>{{ a.start_time?.slice(0, 5) }} - {{ a.end_time?.slice(0, 5) }}</span>
                            <span class="badge bg-primary">{{ a.status }}</span>
                        </div>
                        <div class="small">{{ a.customer?.name }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Room Schedule Board -->
        <div v-else class="row g-3">
            <div v-for="r in rooms" :key="r.id" class="col-md-4">
                <div class="spa-card p-3 h-100">
                    <h6 class="fw-bold border-bottom pb-2 mb-2">{{ r.room_number }} - {{ r.name }}</h6>
                    <div v-for="a in appointmentsForRoom(r.id)" :key="a.id" class="border rounded-3 p-2 mb-2 bg-body-tertiary">
                        <div class="small fw-bold">{{ a.start_time?.slice(0, 5) }} - {{ a.end_time?.slice(0, 5) }}</div>
                        <div class="small">{{ a.customer?.name }} ({{ a.status }})</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- New Appointment Modal -->
        <div v-if="showModal" class="modal d-block bg-dark bg-opacity-50" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Book Appointment</h5>
                        <button type="button" class="btn-close" @click="showModal = false"></button>
                    </div>
                    <form @submit.prevent="createAppointment">
                        <div class="modal-body row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Branch</label>
                                <select v-model="form.branch_id" class="form-select" required>
                                    <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Customer</label>
                                <select v-model="form.customer_id" class="form-select" required>
                                    <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }} ({{ c.mobile }})</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Booking Type</label>
                                <select v-model="form.booking_type" class="form-select">
                                    <option value="scheduled">Scheduled</option>
                                    <option value="walk_in">Walk-in</option>
                                    <option value="phone">Phone</option>
                                    <option value="online">Online</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Date</label>
                                <input v-model="form.appointment_date" type="date" class="form-control" required />
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Start Time</label>
                                <input v-model="form.start_time" type="time" class="form-control" required />
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Service</label>
                                <select v-model="form.services[0].service_id" class="form-select" required>
                                    <option v-for="s in services" :key="s.id" :value="s.id">{{ s.name }} (${{ s.price }})</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Staff / Therapist</label>
                                <select v-model="form.services[0].employee_id" class="form-select">
                                    <option :value="null">Any Available</option>
                                    <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.user?.name }}</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Room</label>
                                <select v-model="form.services[0].room_id" class="form-select">
                                    <option :value="null">Auto / None</option>
                                    <option v-for="r in rooms" :key="r.id" :value="r.id">{{ r.room_number }} - {{ r.name }}</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Notes</label>
                                <textarea v-model="form.notes" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
                            <button type="submit" class="btn btn-spa">Confirm Booking</button>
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
const filterDate = ref(new Date().toISOString().slice(0, 10));
const viewMode = ref('list');
const showModal = ref(false);
const draggedApt = ref(null);

const appointments = ref([]);
const branches = ref([]);
const customers = ref([]);
const services = ref([]);
const employees = ref([]);
const rooms = ref([]);

const form = ref({
    branch_id: 1,
    customer_id: null,
    booking_type: 'scheduled',
    appointment_date: new Date().toISOString().slice(0, 10),
    start_time: '10:00',
    notes: '',
    services: [{ service_id: null, employee_id: null, room_id: null }],
});

function statusBadge(s) {
    return {
        pending: 'bg-secondary',
        confirmed: 'bg-primary',
        checked_in: 'bg-info text-dark',
        in_progress: 'bg-warning text-dark',
        completed: 'bg-success',
        cancelled: 'bg-danger',
        no_show: 'bg-dark',
    }[s] || 'bg-secondary';
}

function appointmentsForEmployee(empId) {
    return appointments.value.filter((a) => a.services?.some((s) => s.employee_id === empId));
}

function appointmentsForRoom(roomId) {
    return appointments.value.filter((a) => a.services?.some((s) => s.room_id === roomId));
}

async function onDropEmployee(event, newEmpId) {
    if (!draggedApt.value) return;
    try {
        await api.put(`/appointments/${draggedApt.value.id}/reschedule`, {
            appointment_date: draggedApt.value.appointment_date,
            start_time: draggedApt.value.start_time.slice(0, 5),
            employee_id: newEmpId,
        });
        auth.notify('Appointment reassigned!');
        await load();
    } catch (e) {
        auth.notify(e.response?.data?.message || 'Cannot reschedule due to conflict', 'error');
    } finally {
        draggedApt.value = null;
    }
}

async function setStatus(id, status) {
    await api.put(`/appointments/${id}/status`, { status });
    auth.notify(`Status updated to ${status}`);
    await load();
}

async function createAppointment() {
    try {
        await api.post('/appointments', form.value);
        auth.notify('Appointment booked successfully!');
        showModal.value = false;
        await load();
    } catch (e) {
        auth.notify(e.response?.data?.message || 'Booking failed (conflict or validation error)', 'error');
    }
}

async function load() {
    const { data } = await api.get('/appointments', {
        params: { date: filterDate.value, branch_id: auth.selectedBranchId || undefined },
    });
    appointments.value = data;
}

onMounted(async () => {
    const [b, c, s, e, r] = await Promise.all([
        api.get('/branches'),
        api.get('/customers?per_page=100'),
        api.get('/services'),
        api.get('/employees'),
        api.get('/rooms'),
    ]);
    branches.value = b.data;
    customers.value = c.data.data || [];
    services.value = s.data;
    employees.value = e.data;
    rooms.value = r.data;
    if (branches.value.length) form.value.branch_id = branches.value[0].id;
    if (customers.value.length) form.value.customer_id = customers.value[0].id;
    if (services.value.length) form.value.services[0].service_id = services.value[0].id;
    await load();
});
</script>
