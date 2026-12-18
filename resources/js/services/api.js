import axios from 'axios';

const api = axios.create({
    baseURL: '/api',
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
    },
});

api.interceptors.request.use((config) => {
    const token = localStorage.getItem('spa_token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    const branchId = localStorage.getItem('spa_branch_id');
    if (branchId) {
        config.headers['X-Branch-Id'] = branchId;
    }
    return config;
});

api.interceptors.response.use(
    (res) => res,
    (err) => {
        if (err.response?.status === 401 && !window.location.pathname.startsWith('/login') && !window.location.pathname.startsWith('/portal')) {
            localStorage.removeItem('spa_token');
            window.location.href = '/login';
        }
        return Promise.reject(err);
    }
);

export default api;
