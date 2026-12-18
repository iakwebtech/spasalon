<template>
    <div class="d-flex min-vh-100">
        <!-- Sidebar -->
        <aside :class="['spa-sidebar d-flex flex-column p-2', { collapsed }]">
            <div class="d-flex align-items-center justify-content-between px-2 py-3 border-bottom mb-2">
                <span v-if="!collapsed" class="fw-bold fs-6 text-primary">
                    <i class="bi bi-flower1 me-1"></i> {{ auth.tr('appName') }}
                </span>
                <button class="btn btn-sm btn-outline-secondary" @click="collapsed = !collapsed" title="Toggle Sidebar">
                    <i class="bi bi-list"></i>
                </button>
            </div>

            <nav class="nav flex-column flex-grow-1 overflow-auto">
                <router-link v-for="item in navItems" :key="item.to" :to="item.to" class="nav-link" active-class="active">
                    <i :class="['bi', item.icon]"></i>
                    <span v-if="!collapsed">{{ auth.tr(item.label) }}</span>
                </router-link>
            </nav>

            <div class="border-top pt-2 mt-2">
                <router-link to="/portal" class="nav-link">
                    <i class="bi bi-globe"></i>
                    <span v-if="!collapsed">{{ auth.tr('portal') }}</span>
                </router-link>
                <button class="nav-link w-100 text-danger border-0 bg-transparent" @click="handleLogout">
                    <i class="bi bi-box-arrow-right"></i>
                    <span v-if="!collapsed">{{ auth.tr('logout') }}</span>
                </button>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-grow-1 d-flex flex-column min-w-0">
            <!-- Topbar -->
            <header class="spa-card rounded-0 border-start-0 border-end-0 border-top-0 px-3 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 small">
                            <li class="breadcrumb-item"><router-link to="/dashboard">ERP</router-link></li>
                            <li class="breadcrumb-item active">{{ routeTitle }}</li>
                        </ol>
                    </nav>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <select v-model="branchModel" class="form-select form-select-sm" style="width: 190px;" @change="onBranchChange">
                        <option value="">{{ auth.tr('allBranches') }}</option>
                        <option v-for="b in branches" :key="b.id" :value="String(b.id)">{{ b.name }}</option>
                    </select>

                    <button class="btn btn-sm btn-outline-secondary" @click="toggleLocale">
                        {{ auth.locale === 'en' ? 'العربية' : 'EN' }}
                    </button>

                    <button class="btn btn-sm btn-outline-secondary" @click="toggleTheme" title="Theme">
                        <i :class="auth.theme === 'dark' ? 'bi bi-sun' : 'bi bi-moon'"></i>
                    </button>

                    <span class="badge bg-primary-subtle text-primary px-2 py-2">
                        <i class="bi bi-person-circle me-1"></i> {{ auth.user?.name }}
                    </span>
                </div>
            </header>

            <!-- Page View -->
            <main class="p-3 p-md-4 flex-grow-1 overflow-auto">
                <router-view />
            </main>
        </div>

        <!-- Toast Notifications -->
        <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
            <div v-for="toast in auth.toasts" :key="toast.id" :class="['toast show align-items-center border-0 text-white', toast.type === 'error' ? 'bg-danger' : 'bg-success']">
                <div class="d-flex">
                    <div class="toast-body">{{ toast.message }}</div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import api from '../services/api';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();
const collapsed = ref(false);
const branches = ref([]);
const branchModel = ref(auth.selectedBranchId);

const allNav = [
    { to: '/dashboard', icon: 'bi-speedometer2', label: 'dashboard', perm: 'dashboard.view' },
    { to: '/pos', icon: 'bi-cash-register', label: 'pos', perm: 'pos.access' },
    { to: '/appointments', icon: 'bi-calendar-check', label: 'appointments', perm: 'appointments.view' },
    { to: '/customers', icon: 'bi-people', label: 'customers', perm: 'customers.view' },
    { to: '/services', icon: 'bi-scissors', label: 'services', perm: 'services.view' },
    { to: '/employees', icon: 'bi-person-badge', label: 'employees', perm: 'employees.view' },
    { to: '/rooms', icon: 'bi-door-open', label: 'rooms', perm: 'rooms.view' },
    { to: '/inventory', icon: 'bi-box-seam', label: 'inventory', perm: 'inventory.view' },
    { to: '/memberships', icon: 'bi-gem', label: 'memberships', perm: 'memberships.view' },
    { to: '/accounting', icon: 'bi-calculator', label: 'accounting', perm: 'expenses.view' },
    { to: '/reports', icon: 'bi-bar-chart-line', label: 'reports', perm: 'reports.view' },
    { to: '/branches', icon: 'bi-building', label: 'branches', perm: 'branches.view' },
    { to: '/settings', icon: 'bi-gear', label: 'settings', perm: 'settings.manage' },
];

const navItems = computed(() => allNav.filter((n) => auth.can(n.perm)));
const routeTitle = computed(() => route.meta?.title || 'Dashboard');

onMounted(async () => {
    try {
        const { data } = await api.get('/branches');
        branches.value = data;
    } catch {
        // ignore
    }
});

function onBranchChange() {
    auth.setBranch(branchModel.value);
    window.dispatchEvent(new CustomEvent('spa-branch-changed', { detail: branchModel.value }));
}

function toggleTheme() {
    auth.setTheme(auth.theme === 'dark' ? 'light' : 'dark');
}

function toggleLocale() {
    auth.setLocale(auth.locale === 'en' ? 'ar' : 'en');
}

async function handleLogout() {
    await auth.logout();
    router.push('/login');
}
</script>
