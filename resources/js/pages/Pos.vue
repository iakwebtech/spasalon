<template>
    <div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h4 class="fw-bold mb-0"><i class="bi bi-cash-register me-2 text-primary"></i>POS Billing</h4>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-primary" @click="toggleDrawerModal">
                    <i class="bi bi-safe me-1"></i> {{ drawer ? 'Close Cash Drawer' : 'Open Cash Drawer' }}
                </button>
                <button class="btn btn-sm btn-outline-secondary" @click="showHistory = !showHistory">
                    <i class="bi bi-receipt me-1"></i> {{ showHistory ? 'Back to POS' : 'Invoice History' }}
                </button>
            </div>
        </div>

        <!-- Invoice History View -->
        <div v-if="showHistory" class="spa-card p-3">
            <h6 class="fw-bold mb-3">Recent Invoices</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Invoice #</th><th>Customer</th><th>Date</th><th>Total</th><th>Paid</th><th>Due</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <tr v-for="inv in invoices" :key="inv.id">
                            <td class="fw-semibold">{{ inv.invoice_number }}</td>
                            <td>{{ inv.customer?.name || 'Walk-in' }}</td>
                            <td>{{ inv.invoice_date?.slice(0, 16).replace('T', ' ') }}</td>
                            <td>${{ Number(inv.total_amount).toFixed(2) }}</td>
                            <td>${{ Number(inv.paid_amount).toFixed(2) }}</td>
                            <td>${{ Number(inv.due_amount).toFixed(2) }}</td>
                            <td><span :class="['badge', inv.status === 'paid' ? 'bg-success' : inv.status === 'cancelled' ? 'bg-danger' : 'bg-warning text-dark']">{{ inv.status }}</span></td>
                            <td class="d-flex gap-1">
                                <a :href="`/api/pos/invoices/${inv.id}/pdf?format=thermal`" target="_blank" class="btn btn-xs btn-sm btn-outline-secondary" @click.prevent="downloadPdf(inv.id, 'thermal')">80mm</a>
                                <a :href="`/api/pos/invoices/${inv.id}/pdf?format=a4`" target="_blank" class="btn btn-xs btn-sm btn-outline-primary" @click.prevent="downloadPdf(inv.id, 'a4')">A4</a>
                                <button v-if="inv.status !== 'cancelled' && inv.status !== 'refunded'" class="btn btn-sm btn-outline-danger" @click="refundInvoice(inv)">Refund</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Touch-Friendly POS Checkout View -->
        <div v-else class="row g-3">
            <!-- Left: Catalog -->
            <div class="col-lg-7">
                <div class="spa-card p-3 h-100">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <button :class="['btn btn-sm', tab === 'services' ? 'btn-spa' : 'btn-outline-secondary']" @click="tab = 'services'">Services</button>
                        <button :class="['btn btn-sm', tab === 'products' ? 'btn-spa' : 'btn-outline-secondary']" @click="tab = 'products'">Products</button>
                        <button :class="['btn btn-sm', tab === 'custom' ? 'btn-spa' : 'btn-outline-secondary']" @click="tab = 'custom'">Custom Item</button>
                        <input v-model="search" type="search" class="form-control form-control-sm ms-auto" style="max-width: 220px;" placeholder="Search service/product..." />
                    </div>

                    <div v-if="tab === 'services'" class="row g-2">
                        <div v-for="s in filteredServices" :key="s.id" class="col-6 col-md-4">
                            <div class="border rounded-3 p-2 pos-tile d-flex flex-column justify-content-between" @click="addItem('service', s)">
                                <div class="fw-semibold small">{{ s.name }}</div>
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <span class="text-muted small">{{ s.duration_minutes }}m</span>
                                    <span class="fw-bold text-primary">${{ Number(s.discount_price ?? s.price).toFixed(2) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="tab === 'products'" class="row g-2">
                        <div v-for="p in filteredProducts" :key="p.id" class="col-6 col-md-4">
                            <div class="border rounded-3 p-2 pos-tile d-flex flex-column justify-content-between" @click="addItem('product', p)">
                                <div class="fw-semibold small">{{ p.name }}</div>
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <span class="badge bg-secondary-subtle text-secondary">Stock: {{ p.branch_stock }}</span>
                                    <span class="fw-bold text-primary">${{ Number(p.selling_price).toFixed(2) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="tab === 'custom'" class="p-3 border rounded-3">
                        <h6 class="fw-bold mb-3">Add Custom Item</h6>
                        <div class="row g-2">
                            <div class="col-md-6"><input v-model="customItem.name" class="form-control" placeholder="Item description" /></div>
                            <div class="col-md-3"><input v-model.number="customItem.unit_price" type="number" step="0.01" class="form-control" placeholder="Price" /></div>
                            <div class="col-md-3"><button class="btn btn-spa w-100" @click="addCustomItem">Add to Cart</button></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Cart & Checkout -->
            <div class="col-lg-5">
                <div class="spa-card p-3">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold mb-1">Branch</label>
                            <select v-model="form.branch_id" class="form-select form-select-sm">
                                <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold mb-1">Customer (Optional)</label>
                            <select v-model="form.customer_id" class="form-select form-select-sm">
                                <option :value="null">Walk-in Customer</option>
                                <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }} ({{ c.mobile }})</option>
                            </select>
                        </div>
                    </div>

                    <!-- Cart Items -->
                    <div class="border rounded-3 p-2 mb-3" style="max-height: 240px; overflow-y: auto;">
                        <div v-if="!cart.length" class="text-center text-muted py-4 small">Tap a service or product to add</div>
                        <div v-for="(item, idx) in cart" :key="idx" class="d-flex align-items-center justify-content-between gap-2 py-2 border-bottom">
                            <div class="flex-grow-1">
                                <div class="fw-semibold small">{{ item.name }}</div>
                                <select v-model="item.employee_id" class="form-select form-select-sm mt-1" style="max-width: 170px;">
                                    <option :value="null">No Staff</option>
                                    <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.user?.name }}</option>
                                </select>
                            </div>
                            <input v-model.number="item.quantity" type="number" min="1" class="form-control form-control-sm text-center" style="width: 55px;" />
                            <div class="fw-bold small" style="width: 65px; text-align: end;">${{ (item.unit_price * item.quantity).toFixed(2) }}</div>
                            <button class="btn btn-sm text-danger p-0" @click="cart.splice(idx, 1)"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>

                    <!-- Discounts, Coupon, Tips -->
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="input-group input-group-sm">
                                <input v-model="form.coupon_code" class="form-control" placeholder="Coupon code" />
                                <button class="btn btn-outline-primary" @click="applyCoupon">Apply</button>
                            </div>
                        </div>
                        <div class="col-3">
                            <input v-model.number="form.discount_amount" type="number" min="0" class="form-control form-control-sm" placeholder="Discount $" />
                        </div>
                        <div class="col-3">
                            <input v-model.number="form.tip_amount" type="number" min="0" class="form-control form-control-sm" placeholder="Tip $" />
                        </div>
                    </div>

                    <!-- Totals -->
                    <div class="bg-body-tertiary rounded-3 p-2 mb-3 small">
                        <div class="d-flex justify-content-between"><span>Estimated Subtotal:</span><span>${{ estimatedSubtotal.toFixed(2) }}</span></div>
                        <div class="d-flex justify-content-between text-success" v-if="couponDiscount"><span>Coupon Discount:</span><span>-${{ couponDiscount.toFixed(2) }}</span></div>
                        <div class="d-flex justify-content-between fw-bold fs-6 mt-1"><span>Estimated Total (incl. ~5% tax):</span><span>${{ estimatedTotal.toFixed(2) }}</span></div>
                    </div>

                    <!-- Split Payments -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold">Payments (Split Supported)</span>
                            <button class="btn btn-sm btn-link p-0 text-decoration-none" @click="addPaymentRow">+ Add Split</button>
                        </div>
                        <div v-for="(p, i) in form.payments" :key="i" class="d-flex gap-2 mb-2">
                            <select v-model="p.payment_method" class="form-select form-select-sm">
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="online">Online</option>
                                <option value="wallet">Wallet</option>
                            </select>
                            <input v-model.number="p.amount" type="number" step="0.01" min="0" class="form-control form-control-sm" placeholder="Amount" />
                            <button v-if="form.payments.length > 1" class="btn btn-sm btn-outline-danger" @click="form.payments.splice(i, 1)">×</button>
                        </div>
                    </div>

                    <button class="btn btn-spa w-100 py-2 fw-bold" :disabled="!cart.length || submitting" @click="checkout">
                        <span v-if="submitting" class="spinner-border spinner-border-sm me-1"></span>
                        Complete Checkout & Generate Invoice
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../services/api';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const tab = ref('services');
const search = ref('');
const showHistory = ref(false);
const submitting = ref(false);

const branches = ref([]);
const customers = ref([]);
const services = ref([]);
const products = ref([]);
const employees = ref([]);
const invoices = ref([]);
const drawer = ref(null);
const couponDiscount = ref(0);

const customItem = ref({ name: '', unit_price: 0 });
const cart = ref([]);
const form = ref({
    branch_id: auth.selectedBranchId ? Number(auth.selectedBranchId) : 1,
    customer_id: null,
    coupon_code: '',
    discount_amount: 0,
    tip_amount: 0,
    payments: [{ payment_method: 'cash', amount: 0 }],
});

const filteredServices = computed(() => services.value.filter((s) => s.name.toLowerCase().includes(search.value.toLowerCase())));
const filteredProducts = computed(() => products.value.filter((p) => p.name.toLowerCase().includes(search.value.toLowerCase())));

const estimatedSubtotal = computed(() => cart.value.reduce((sum, i) => sum + i.unit_price * i.quantity, 0));
const estimatedTotal = computed(() => Math.max(0, estimatedSubtotal.value - (form.value.discount_amount || 0) - couponDiscount.value) * 1.05 + (form.value.tip_amount || 0));

function addItem(type, obj) {
    const existing = cart.value.find((i) => i.item_type === type && i.item_id === obj.id);
    if (existing) {
        existing.quantity += 1;
    } else {
        cart.value.push({
            item_type: type,
            item_id: obj.id,
            name: obj.name,
            quantity: 1,
            unit_price: Number(type === 'service' ? (obj.discount_price ?? obj.price) : obj.selling_price),
            employee_id: null,
        });
    }
    form.value.payments[0].amount = Number(estimatedTotal.value.toFixed(2));
}

function addCustomItem() {
    if (!customItem.value.name || customItem.value.unit_price <= 0) return;
    cart.value.push({
        item_type: 'custom',
        item_id: null,
        name: customItem.value.name,
        quantity: 1,
        unit_price: Number(customItem.value.unit_price),
        employee_id: null,
    });
    customItem.value = { name: '', unit_price: 0 };
    form.value.payments[0].amount = Number(estimatedTotal.value.toFixed(2));
}

function addPaymentRow() {
    form.value.payments.push({ payment_method: 'card', amount: 0 });
}

async function applyCoupon() {
    if (!form.value.coupon_code) return;
    try {
        const { data } = await api.post('/coupons/validate', {
            code: form.value.coupon_code,
            amount: estimatedSubtotal.value,
            branch_id: form.value.branch_id,
        });
        couponDiscount.value = Number(data.discount_amount);
        form.value.payments[0].amount = Number(estimatedTotal.value.toFixed(2));
        auth.notify('Coupon applied!');
    } catch (e) {
        couponDiscount.value = 0;
        auth.notify(e.response?.data?.message || 'Invalid coupon', 'error');
    }
}

async function checkout() {
    submitting.value = true;
    try {
        const payload = {
            ...form.value,
            items: cart.value,
            payments: form.value.payments.filter((p) => p.amount > 0),
        };
        const { data } = await api.post('/pos/invoices', payload);
        auth.notify(`Invoice ${data.invoice_number} created!`);
        cart.value = [];
        couponDiscount.value = 0;
        form.value.coupon_code = '';
        form.value.discount_amount = 0;
        form.value.tip_amount = 0;
        form.value.payments = [{ payment_method: 'cash', amount: 0 }];
        await loadInvoices();
    } catch (e) {
        auth.notify(e.response?.data?.message || 'Checkout failed', 'error');
    } finally {
        submitting.value = false;
    }
}

async function downloadPdf(id, format) {
    const res = await api.get(`/pos/invoices/${id}/pdf`, { params: { format }, responseType: 'blob' });
    const url = window.URL.createObjectURL(new Blob([res.data]));
    const a = document.createElement('a');
    a.href = url;
    a.download = `invoice-${id}-${format}.pdf`;
    a.click();
}

async function refundInvoice(inv) {
    const reason = prompt('Enter refund reason:');
    if (!reason) return;
    try {
        await api.post(`/pos/invoices/${inv.id}/refund`, {
            amount: inv.paid_amount,
            refund_method: 'cash',
            reason,
        });
        auth.notify('Invoice refunded');
        await loadInvoices();
    } catch (e) {
        auth.notify(e.response?.data?.message || 'Refund failed', 'error');
    }
}

async function toggleDrawerModal() {
    if (!drawer.value) {
        const amt = Number(prompt('Opening cash balance:', '100') || 0);
        const { data } = await api.post('/pos/drawer/open', { branch_id: form.value.branch_id, opening_balance: amt });
        drawer.value = data;
        auth.notify('Cash drawer opened');
    } else {
        const amt = Number(prompt('Actual closing cash balance:', '100') || 0);
        await api.post(`/pos/drawer/${drawer.value.id}/close`, { actual_closing_balance: amt });
        drawer.value = null;
        auth.notify('Cash drawer closed');
    }
}

async function loadInvoices() {
    const { data } = await api.get('/pos/invoices');
    invoices.value = data.data || [];
}

onMounted(async () => {
    const [b, c, s, p, e, d] = await Promise.all([
        api.get('/branches'),
        api.get('/customers?per_page=100'),
        api.get('/services?active_only=1'),
        api.get('/inventory/products'),
        api.get('/employees'),
        api.get('/pos/drawer/current'),
    ]);
    branches.value = b.data;
    if (branches.value.length && !form.value.branch_id) form.value.branch_id = branches.value[0].id;
    customers.value = c.data.data || [];
    services.value = s.data;
    products.value = p.data;
    employees.value = e.data;
    drawer.value = d.data;
    await loadInvoices();
});
</script>
