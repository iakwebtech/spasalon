<template>
    <div>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0"><i class="bi bi-box-seam me-2 text-primary"></i>Inventory & Suppliers</h4>
            <div class="d-flex gap-2">
                <button :class="['btn btn-sm', tab === 'products' ? 'btn-spa' : 'btn-outline-secondary']" @click="tab = 'products'">Products</button>
                <button :class="['btn btn-sm', tab === 'suppliers' ? 'btn-spa' : 'btn-outline-secondary']" @click="tab = 'suppliers'">Suppliers</button>
            </div>
        </div>

        <div v-if="tab === 'products'" class="spa-card p-3">
            <table class="table table-hover align-middle">
                <thead><tr><th>SKU</th><th>Product</th><th>Category</th><th>Cost</th><th>Price</th><th>Stock</th><th>Action</th></tr></thead>
                <tbody>
                    <tr v-for="p in products" :key="p.id">
                        <td class="fw-semibold">{{ p.sku }}</td>
                        <td>{{ p.name }}</td>
                        <td>{{ p.category?.name }}</td>
                        <td>${{ Number(p.purchase_price).toFixed(2) }}</td>
                        <td class="fw-bold">${{ Number(p.selling_price).toFixed(2) }}</td>
                        <td><span :class="['badge', p.is_low_stock ? 'bg-danger' : 'bg-success']">{{ p.branch_stock }} {{ p.unit }}</span></td>
                        <td><button class="btn btn-sm btn-outline-primary" @click="quickAdjust(p)">Adjust +10</button></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else class="spa-card p-3">
            <table class="table table-hover align-middle">
                <thead><tr><th>Supplier</th><th>Contact</th><th>Phone</th><th>Email</th><th>Balance Due</th></tr></thead>
                <tbody>
                    <tr v-for="s in suppliers" :key="s.id">
                        <td class="fw-semibold">{{ s.name }}</td>
                        <td>{{ s.contact_person }}</td>
                        <td>{{ s.phone }}</td>
                        <td>{{ s.email }}</td>
                        <td class="fw-bold text-danger">${{ Number(s.balance).toFixed(2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '../services/api';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const tab = ref('products');
const products = ref([]);
const suppliers = ref([]);

async function quickAdjust(p) {
    await api.post('/inventory/adjust', {
        branch_id: auth.selectedBranchId ? Number(auth.selectedBranchId) : 1,
        product_id: p.id,
        type: 'adjustment',
        quantity: 10,
        notes: 'Quick restock',
    });
    auth.notify('Stock adjusted (+10)');
    await load();
}

async function load() {
    const [p, s] = await Promise.all([api.get('/inventory/products'), api.get('/suppliers')]);
    products.value = p.data;
    suppliers.value = s.data;
}
onMounted(load);
</script>
