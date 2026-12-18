<template>
    <div class="min-vh-100">
        <!-- Portal Header -->
        <nav class="navbar navbar-expand-lg spa-card rounded-0 border-top-0 border-start-0 border-end-0 px-3 px-md-5 py-3">
            <div class="container-fluid">
                <span class="navbar-brand fw-bold text-primary"><i class="bi bi-flower1 me-2"></i>Lumiere Spa Booking Portal</span>
                <div class="d-flex align-items-center gap-2">
                    <template v-if="auth.isAuthenticated">
                        <span class="small fw-semibold">{{ auth.user?.name }}</span>
                        <button v-if="!auth.isCustomer" class="btn btn-sm btn-outline-primary" @click="$router.push('/dashboard')">ERP Admin</button>
                        <button class="btn btn-sm btn-outline-danger" @click="logout">Logout</button>
                    </template>
                    <button v-else class="btn btn-sm btn-spa" @click="showAuthModal = true">Sign In / Register</button>
                </div>
            </div>
        </nav>

        <div class="container py-4">
            <div class="row g-4">
                <!-- Book Online Card -->
                <div class="col-lg-7">
                    <div class="spa-card p-4">
                        <h5 class="fw-bold mb-3"><i class="bi bi-calendar-plus me-2 text-primary"></i>Book Your Spa & Salon Visit</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Select Branch</label>
                                <select v-model="booking.branch_id" class="form-select" @change="loadCatalogForBranch">
                                    <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Select Service</label>
                                <select v-model="booking.service_id" class="form-select" @change="loadSlots">
                                    <option v-for="s in services" :key="s.id" :value="s.id">{{ s.name }} (${{ s.discount_price ?? s.price }} - {{ s.duration_minutes }}m)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Preferred Therapist / Stylist</label>
                                <select v-model="booking.employee_id" class="form-select" @change="loadSlots">
                                    <option :value="null">Any Available Specialist</option>
                                    <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.user?.name }} ({{ e.designation }})</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Appointment Date</label>
                                <input v-model="booking.date" type="date" class="form-control" @change="loadSlots" />
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Available Time Slots</label>
                                <div class="d-flex flex-wrap gap-2">
                                    <button
                                        v-for="slot in slots"
                                        :key="slot"
                                        type="button"
                                        :class="['btn btn-sm', booking.start_time === slot ? 'btn-spa' : 'btn-outline-secondary']"
                                        @click="booking.start_time = slot"
                                    >{{ slot }}</button>
                                    <span v-if="!slots.length" class="text-muted small">No slots available for selected date</span>
                                </div>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-spa w-100 py-2 fw-bold" :disabled="!booking.start_time" @click="submitBooking">
                                    Confirm Online Booking
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customer Account Summary -->
                <div class="col-lg-5">
                    <div class="spa-card p-4 mb-3">
                        <h5 class="fw-bold mb-3"><i class="bi bi-person-heart me-2 text-primary"></i>My Account</h5>
                        <div v-if="!auth.isAuthenticated" class="text-muted small">
                            Sign in or register to view your upcoming appointments, loyalty points, wallet balance, and invoices.
                        </div>
                        <template v-else-if="profile">
                            <div class="row g-2 mb-3 text-center">
                                <div class="col-6"><div class="border rounded p-2"><small class="text-muted">Loyalty Points</small><div class="fw-bold text-primary fs-5">{{ profile.loyalty_points }}</div></div></div>
                                <div class="col-6"><div class="border rounded p-2"><small class="text-muted">Wallet Balance</small><div class="fw-bold text-success fs-5">${{ Number(profile.wallet_balance).toFixed(2) }}</div></div></div>
                            </div>
                            <h6 class="fw-bold small">My Upcoming Appointments</h6>
                            <div v-for="a in myAppointments" :key="a.id" class="border rounded p-2 mb-2 small d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold">{{ a.appointment_date }} at {{ a.start_time?.slice(0, 5) }}</div>
                                    <div class="text-muted">{{ a.booking_code }} ({{ a.status }})</div>
                                </div>
                                <button v-if="['pending', 'confirmed'].includes(a.status)" class="btn btn-sm btn-outline-danger" @click="cancelMyApt(a.id)">Cancel</button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Customer Login / Register Modal -->
        <div v-if="showAuthModal" class="modal d-block bg-dark bg-opacity-50" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">{{ isRegister ? 'Create Account' : 'Customer Sign In' }}</h5>
                        <button type="button" class="btn-close" @click="showAuthModal = false"></button>
                    </div>
                    <form @submit.prevent="submitAuth">
                        <div class="modal-body row g-2">
                            <div v-if="authError" class="col-12"><div class="alert alert-danger py-2 small">{{ authError }}</div></div>
                            <div v-if="isRegister" class="col-12"><label class="form-label small">Full Name</label><input v-model="authForm.name" class="form-control" required /></div>
                            <div v-if="isRegister" class="col-12"><label class="form-label small">Mobile</label><input v-model="authForm.phone" class="form-control" required /></div>
                            <div class="col-12"><label class="form-label small">Email</label><input v-model="authForm.email" type="email" class="form-control" required /></div>
                            <div class="col-12"><label class="form-label small">Password</label><input v-model="authForm.password" type="password" class="form-control" required /></div>
                            <div v-if="isRegister" class="col-12"><label class="form-label small">Confirm Password</label><input v-model="authForm.password_confirmation" type="password" class="form-control" required /></div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-link btn-sm p-0" @click="isRegister = !isRegister">{{ isRegister ? 'Already have an account? Sign In' : 'New customer? Register' }}</button>
                            <button type="submit" class="btn btn-spa">{{ isRegister ? 'Register' : 'Sign In' }}</button>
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
const branches = ref([]);
const services = ref([]);
const employees = ref([]);
const slots = ref([]);
const profile = ref(null);
const myAppointments = ref([]);

const showAuthModal = ref(false);
const isRegister = ref(false);
const authError = ref('');
const authForm = ref({ name: '', phone: '', email: '', password: '', password_confirmation: '' });

const booking = ref({
    branch_id: null,
    service_id: null,
    employee_id: null,
    date: new Date().toISOString().slice(0, 10),
    start_time: '',
});

async function loadCatalogForBranch() {
    const [s, e] = await Promise.all([
        api.get('/portal/services', { params: { branch_id: booking.value.branch_id } }),
        api.get('/portal/employees', { params: { branch_id: booking.value.branch_id } }),
    ]);
    services.value = s.data;
    employees.value = e.data;
    if (services.value.length) booking.value.service_id = services.value[0].id;
    await loadSlots();
}

async function loadSlots() {
    if (!booking.value.branch_id || !booking.value.service_id || !booking.value.date) return;
    const { data } = await api.get('/portal/slots', {
        params: {
            branch_id: booking.value.branch_id,
            service_id: booking.value.service_id,
            employee_id: booking.value.employee_id || undefined,
            date: booking.value.date,
        },
    });
    slots.value = data;
    booking.value.start_time = data[0] || '';
}

async function submitBooking() {
    if (!auth.isAuthenticated) {
        showAuthModal.value = true;
        return;
    }
    try {
        await api.post('/portal/appointments', {
            branch_id: booking.value.branch_id,
            appointment_date: booking.value.date,
            start_time: booking.value.start_time,
            services: [{ service_id: booking.value.service_id, employee_id: booking.value.employee_id }],
        });
        alert('Appointment booked successfully!');
        await loadMyData();
        await loadSlots();
    } catch (e) {
        alert(e.response?.data?.message || 'Booking failed');
    }
}

async function cancelMyApt(id) {
    try {
        await api.post(`/portal/appointments/${id}/cancel`);
        await loadMyData();
    } catch (e) {
        alert(e.response?.data?.message || 'Cancellation failed');
    }
}

async function submitAuth() {
    authError.value = '';
    try {
        if (isRegister.value) {
            await auth.registerCustomer(authForm.value);
        } else {
            await auth.login(authForm.value.email, authForm.value.password);
        }
        showAuthModal.value = false;
        await loadMyData();
    } catch (e) {
        authError.value = e.response?.data?.message || 'Authentication failed';
    }
}

async function loadMyData() {
    if (!auth.isAuthenticated) return;
    const [p, a] = await Promise.all([api.get('/portal/profile'), api.get('/portal/appointments')]);
    profile.value = p.data;
    myAppointments.value = a.data;
}

async function logout() {
    await auth.logout();
    profile.value = null;
    myAppointments.value = [];
}

onMounted(async () => {
    const { data } = await api.get('/portal/branches');
    branches.value = data;
    if (branches.value.length) {
        booking.value.branch_id = branches.value[0].id;
        await loadCatalogForBranch();
    }
    await loadMyData();
});
</script>
