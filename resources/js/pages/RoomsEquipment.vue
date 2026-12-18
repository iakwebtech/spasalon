<template>
    <div>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0"><i class="bi bi-door-open me-2 text-primary"></i>Rooms & Equipment</h4>
            <button class="btn btn-sm btn-spa" @click="showRoomModal = true">+ Add Room</button>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="spa-card p-3 h-100">
                    <h6 class="fw-bold mb-3">Treatment & Styling Rooms</h6>
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Room #</th><th>Name</th><th>Type</th><th>Branch</th><th>Status</th></tr></thead>
                        <tbody>
                            <tr v-for="r in rooms" :key="r.id">
                                <td class="fw-bold">{{ r.room_number }}</td>
                                <td>{{ r.name }}</td>
                                <td>{{ r.type }}</td>
                                <td>{{ r.branch?.name }}</td>
                                <td><span class="badge bg-success">{{ r.status }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-md-6">
                <div class="spa-card p-3 h-100">
                    <h6 class="fw-bold mb-3">Equipment & Maintenance</h6>
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Name</th><th>Serial</th><th>Next Maintenance</th><th>Status</th></tr></thead>
                        <tbody>
                            <tr v-for="eq in equipment" :key="eq.id">
                                <td class="fw-semibold">{{ eq.name }}</td>
                                <td>{{ eq.serial_number || '-' }}</td>
                                <td>{{ eq.next_maintenance_date || '-' }}</td>
                                <td><span class="badge bg-info text-dark">{{ eq.status }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div v-if="showRoomModal" class="modal d-block bg-dark bg-opacity-50" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title fw-bold">Add Room</h5><button type="button" class="btn-close" @click="showRoomModal = false"></button></div>
                    <form @submit.prevent="saveRoom">
                        <div class="modal-body row g-2">
                            <div class="col-12"><label class="form-label small">Branch</label><select v-model="roomForm.branch_id" class="form-select"><option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option></select></div>
                            <div class="col-6"><label class="form-label small">Room Name</label><input v-model="roomForm.name" class="form-control" required /></div>
                            <div class="col-6"><label class="form-label small">Room Number</label><input v-model="roomForm.room_number" class="form-control" required /></div>
                            <div class="col-12"><label class="form-label small">Type</label><select v-model="roomForm.type" class="form-select"><option value="treatment">Treatment</option><option value="massage">Massage</option><option value="facial">Facial</option><option value="hair_station">Hair Station</option><option value="vip">VIP</option></select></div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-secondary" @click="showRoomModal = false">Cancel</button><button type="submit" class="btn btn-spa">Save</button></div>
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
const rooms = ref([]);
const equipment = ref([]);
const branches = ref([]);
const showRoomModal = ref(false);
const roomForm = ref({ branch_id: 1, name: '', room_number: '', type: 'treatment' });

async function saveRoom() {
    await api.post('/rooms', roomForm.value);
    auth.notify('Room created');
    showRoomModal.value = false;
    await load();
}

async function load() {
    const [r, e, b] = await Promise.all([api.get('/rooms'), api.get('/equipment'), api.get('/branches')]);
    rooms.value = r.data;
    equipment.value = e.data;
    branches.value = b.data;
    if (branches.value.length) roomForm.value.branch_id = branches.value[0].id;
}
onMounted(load);
</script>
