import { defineStore } from 'pinia';
import api from '../services/api';
import { t } from '../i18n';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: JSON.parse(localStorage.getItem('spa_user') || 'null'),
        token: localStorage.getItem('spa_token') || null,
        selectedBranchId: localStorage.getItem('spa_branch_id') || '',
        locale: localStorage.getItem('spa_locale') || 'en',
        theme: localStorage.getItem('spa_theme') || 'light',
        toasts: [],
    }),
    getters: {
        isAuthenticated: (state) => !!state.token,
        isCustomer: (state) => state.user?.roles?.includes('Customer') && state.user?.roles?.length === 1,
        tr: (state) => (key) => t(state.locale, key),
    },
    actions: {
        can(permission) {
            if (!this.user) return false;
            if (this.user.roles?.includes('Super Admin')) return true;
            return this.user.permissions?.includes(permission) ?? false;
        },
        notify(message, type = 'success') {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, message, type });
            setTimeout(() => {
                this.toasts = this.toasts.filter((x) => x.id !== id);
            }, 4000);
        },
        applyAppearance() {
            document.documentElement.setAttribute('data-bs-theme', this.theme);
            document.documentElement.setAttribute('dir', this.locale === 'ar' ? 'rtl' : 'ltr');
            document.documentElement.setAttribute('lang', this.locale);
        },
        setTheme(theme) {
            this.theme = theme;
            localStorage.setItem('spa_theme', theme);
            this.applyAppearance();
        },
        setLocale(locale) {
            this.locale = locale;
            localStorage.setItem('spa_locale', locale);
            this.applyAppearance();
        },
        setBranch(branchId) {
            this.selectedBranchId = branchId ? String(branchId) : '';
            if (this.selectedBranchId) {
                localStorage.setItem('spa_branch_id', this.selectedBranchId);
            } else {
                localStorage.removeItem('spa_branch_id');
            }
        },
        async login(email, password) {
            const { data } = await api.post('/auth/login', { email, password });
            this.token = data.token;
            this.user = data.user;
            localStorage.setItem('spa_token', data.token);
            localStorage.setItem('spa_user', JSON.stringify(data.user));
            if (data.user.branch_id) {
                this.setBranch(data.user.branch_id);
            }
            if (data.user.locale) this.setLocale(data.user.locale);
            if (data.user.theme) this.setTheme(data.user.theme);
            return data.user;
        },
        async registerCustomer(payload) {
            const { data } = await api.post('/auth/register', payload);
            this.token = data.token;
            this.user = data.user;
            localStorage.setItem('spa_token', data.token);
            localStorage.setItem('spa_user', JSON.stringify(data.user));
            return data.user;
        },
        async fetchMe() {
            if (!this.token) return null;
            const { data } = await api.get('/auth/me');
            this.user = data.user;
            localStorage.setItem('spa_user', JSON.stringify(data.user));
            return data.user;
        },
        async logout() {
            try {
                await api.post('/auth/logout');
            } catch {
                // ignore
            }
            this.token = null;
            this.user = null;
            localStorage.removeItem('spa_token');
            localStorage.removeItem('spa_user');
            localStorage.removeItem('spa_branch_id');
        },
    },
});
