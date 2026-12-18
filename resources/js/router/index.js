import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import AdminLayout from '../layouts/AdminLayout.vue';
import Login from '../pages/Login.vue';
import Dashboard from '../pages/Dashboard.vue';
import Pos from '../pages/Pos.vue';
import Appointments from '../pages/Appointments.vue';
import Customers from '../pages/Customers.vue';
import Services from '../pages/Services.vue';
import Employees from '../pages/Employees.vue';
import RoomsEquipment from '../pages/RoomsEquipment.vue';
import InventorySuppliers from '../pages/InventorySuppliers.vue';
import MembershipsLoyalty from '../pages/MembershipsLoyalty.vue';
import ExpensesAccounting from '../pages/ExpensesAccounting.vue';
import Reports from '../pages/Reports.vue';
import Branches from '../pages/Branches.vue';
import Settings from '../pages/Settings.vue';
import Portal from '../pages/Portal.vue';

const routes = [
    { path: '/login', component: Login, meta: { guest: true, title: 'Login' } },
    { path: '/portal', component: Portal, meta: { public: true, title: 'Online Booking Portal' } },
    {
        path: '/',
        component: AdminLayout,
        meta: { requiresAuth: true },
        children: [
            { path: '', redirect: '/dashboard' },
            { path: 'dashboard', component: Dashboard, meta: { title: 'Dashboard' } },
            { path: 'pos', component: Pos, meta: { title: 'POS Billing' } },
            { path: 'appointments', component: Appointments, meta: { title: 'Appointments' } },
            { path: 'customers', component: Customers, meta: { title: 'Customers (CRM)' } },
            { path: 'services', component: Services, meta: { title: 'Services & Packages' } },
            { path: 'employees', component: Employees, meta: { title: 'Staff & HR' } },
            { path: 'rooms', component: RoomsEquipment, meta: { title: 'Rooms & Equipment' } },
            { path: 'inventory', component: InventorySuppliers, meta: { title: 'Inventory & Suppliers' } },
            { path: 'memberships', component: MembershipsLoyalty, meta: { title: 'Memberships & Loyalty' } },
            { path: 'accounting', component: ExpensesAccounting, meta: { title: 'Expenses & Accounting' } },
            { path: 'reports', component: Reports, meta: { title: 'Reports' } },
            { path: 'branches', component: Branches, meta: { title: 'Branches' } },
            { path: 'settings', component: Settings, meta: { title: 'System Settings' } },
        ],
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach((to) => {
    const auth = useAuthStore();
    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return '/login';
    }
    if (to.meta.requiresAuth && auth.isCustomer) {
        return '/portal';
    }
    if (to.meta.guest && auth.isAuthenticated) {
        return auth.isCustomer ? '/portal' : '/dashboard';
    }
    return true;
});

export default router;
