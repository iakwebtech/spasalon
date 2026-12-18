<template>
    <div class="min-vh-100 d-flex align-items-center justify-content-center p-3">
        <div class="spa-card p-4 p-md-5" style="max-width: 430px; width: 100%;">
            <div class="text-center mb-4">
                <div class="display-6 text-primary mb-2"><i class="bi bi-flower1"></i></div>
                <h3 class="fw-bold mb-1">Lumiere Spa & Salon ERP</h3>
                <p class="text-muted small mb-0">Sign in to manage your salon & spa operations</p>
            </div>

            <div v-if="error" class="alert alert-danger py-2 small">{{ error }}</div>

            <form @submit.prevent="submit">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email Address</label>
                    <input v-model="email" type="email" class="form-control" required placeholder="admin@lumierespa.local" />
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Password</label>
                    <input v-model="password" type="password" class="form-control" required placeholder="••••••••" />
                </div>
                <button type="submit" class="btn btn-spa w-100 py-2 fw-semibold" :disabled="loading">
                    <span v-if="loading" class="spinner-border spinner-border-sm me-1"></span>
                    Sign In
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top">
                <router-link to="/portal" class="text-decoration-none small fw-semibold">
                    <i class="bi bi-calendar2-heart me-1"></i> Customer Online Booking Portal
                </router-link>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const router = useRouter();

const email = ref('');
const password = ref('');
const loading = ref(false);
const error = ref('');

async function submit() {
    loading.value = true;
    error.value = '';
    try {
        const user = await auth.login(email.value, password.value);
        router.push(user.roles?.includes('Customer') && user.roles?.length === 1 ? '/portal' : '/dashboard');
    } catch (e) {
        error.value = e.response?.data?.message || 'Invalid credentials.';
    } finally {
        loading.value = false;
    }
}
</script>
