<template>
    <div>
        <h4 class="fw-bold mb-3"><i class="bi bi-gear me-2 text-primary"></i>System Settings</h4>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="spa-card p-3">
                    <h6 class="fw-bold mb-3">General & Invoice Settings</h6>
                    <form @submit.prevent="saveGroup('general', general)">
                        <div class="mb-2"><label class="form-label small">Business Name</label><input v-model="general.business_name" class="form-control form-control-sm" /></div>
                        <div class="mb-2"><label class="form-label small">Currency</label><input v-model="general.currency" class="form-control form-control-sm" /></div>
                        <div class="mb-2"><label class="form-label small">Default Tax Rate (%)</label><input v-model="general.default_tax_rate" class="form-control form-control-sm" /></div>
                        <div class="mb-3"><label class="form-label small">Timezone</label><input v-model="general.timezone" class="form-control form-control-sm" /></div>
                        <button class="btn btn-sm btn-spa">Save General Settings</button>
                    </form>
                </div>
            </div>

            <div class="col-md-6">
                <div class="spa-card p-3">
                    <h6 class="fw-bold mb-3">Notifications (SMS / WhatsApp / Email)</h6>
                    <form @submit.prevent="saveGroup('notifications', notifications)">
                        <div class="mb-2"><label class="form-label small">WhatsApp Phone ID</label><input v-model="notifications.whatsapp_phone_id" class="form-control form-control-sm" /></div>
                        <div class="mb-2"><label class="form-label small">WhatsApp Token</label><input v-model="notifications.whatsapp_token" type="password" class="form-control form-control-sm" /></div>
                        <div class="mb-2"><label class="form-label small">SMS Endpoint URL</label><input v-model="notifications.sms_endpoint" class="form-control form-control-sm" /></div>
                        <div class="mb-3"><label class="form-label small">SMS API Key</label><input v-model="notifications.sms_api_key" type="password" class="form-control form-control-sm" /></div>
                        <button class="btn btn-sm btn-spa">Save Integration Keys</button>
                    </form>
                </div>
            </div>

            <div class="col-12">
                <div class="spa-card p-3">
                    <h6 class="fw-bold mb-3">Recent Audit Logs</h6>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>Time</th><th>User</th><th>Action</th><th>IP</th></tr></thead>
                            <tbody>
                                <tr v-for="l in auditLogs" :key="l.id">
                                    <td>{{ l.created_at?.slice(0, 19).replace('T', ' ') }}</td>
                                    <td>{{ l.user?.name || 'System' }}</td>
                                    <td><span class="badge bg-secondary-subtle text-secondary">{{ l.action }}</span></td>
                                    <td>{{ l.ip_address }}</td>
                                </tr>
                            </tbody>
                        </table>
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
const general = ref({ business_name: '', currency: 'USD', default_tax_rate: '5', timezone: 'Asia/Dubai' });
const notifications = ref({ whatsapp_phone_id: '', whatsapp_token: '', sms_endpoint: '', sms_api_key: '' });
const auditLogs = ref([]);

async function saveGroup(group, payload) {
    await api.put('/settings', { group_name: group, settings: payload });
    auth.notify('Settings saved');
}

onMounted(async () => {
    const [s, logs] = await Promise.all([api.get('/settings'), api.get('/audit-logs')]);
    if (s.data.general) Object.assign(general.value, s.data.general);
    if (s.data.notifications) Object.assign(notifications.value, s.data.notifications);
    auditLogs.value = logs.data.data || [];
});
</script>
