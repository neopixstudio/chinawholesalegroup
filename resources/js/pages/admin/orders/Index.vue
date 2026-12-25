<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import OrderTabs from '@/components/admin/OrderTabs.vue';
import CustomerRtoBadge from '@/components/admin/CustomerRtoBadge.vue';
import DuplicateOrderWarning from '@/components/admin/DuplicateOrderWarning.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { Trash2, Eye, ShoppingCart, Search, ChevronLeft, ChevronRight, Check, Plus } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';

export default {
  layout: AdminLayout,
  components: { BulkBar, BulkCheck, Head, Link, OrderTabs, CustomerRtoBadge, DuplicateOrderWarning, Trash2, Eye, ShoppingCart, Search, ChevronLeft, ChevronRight, Check, Plus },
  props: {
    statuses: Object,
    shippingMethods: Object,
    sources: Object,
    created: Object,
    initialCounts: {
      type: Object,
      default: () => ({})
    }
  },
  data() {
    return {
      picked: [],
      orders: [],
      pagination: {},
      search: '',
      statusFilter: new URLSearchParams(window.location.search).get('status') || '',
      counts: this.initialCounts || {},
      isLoading: true,
      showModal: false,
      selectedOrder: null,
      updateForm: useForm({
        status: '',
        payment_status: '',
        shipping_method: ''
      })
    };
  },
  computed: {
    bulkActions() {
      return [
        { name: 'status', label: 'Set status', options: this.statuses, confirm: 'Cancelling or marking as RTO returns the goods to stock and reverses the sale.' },
        { name: 'payment_status', label: 'Set payment status', options: { unpaid: 'Unpaid', partially_paid: 'Partially paid', paid: 'Paid' }, confirm: 'This records the money as received or refunded in your accounts.' },
        { name: 'delete', label: 'Delete', danger: true, confirm: 'Only cancelled or returned (RTO), unpaid orders can be deleted; others are skipped. This cannot be undone.' },
      ];
    },
    csvColumns() {
      return {
        'Order': r => r.order_number,
        'Date': r => this.formatDate(r.created_at),
        'Customer': r => r.customer_name,
        'Email': r => r.customer_email,
        'Phone': r => r.customer_phone,
        'Shipping': r => r.shipping_label,
        'Tracking number': r => r.tracking_number,
        'Total': r => r.total_price,
        'Status': r => r.status_label,
        'Payment': r => r.payment_status,
      };
    },
  },
  mounted() {
    this.fetchOrders();
  },
  methods: {
    async fetchOrders(page = 1) {
      this.isLoading = true;
      try {
        const response = await axios.get('/admin/orders', {
          params: { page, search: this.search, status: this.statusFilter },
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        this.orders = response.data.orders.data;
        this.pagination = response.data.orders;
        if (response.data.counts) {
          this.counts = response.data.counts;
        }
      } catch (error) {
        console.error("Failed to fetch orders", error);
      } finally {
        this.isLoading = false;
      }
    },
    handleSearch() {
      this.fetchOrders(1);
    },
    goToPage(url) {
      if (!url) return;
      const page = new URL(url).searchParams.get('page');
      this.fetchOrders(page);
    },
    viewOrder(order) {
      this.selectedOrder = order;
      this.updateForm.status = order.status;
      this.updateForm.payment_status = order.payment_status;
      this.updateForm.shipping_method = order.shipping_method;
      this.showModal = true;
    },
    submitUpdate() {
      this.updateForm.put(`/admin/orders/${this.selectedOrder.id}`, {
        preserveScroll: true,
        onSuccess: () => {
          this.showModal = false;
          this.fetchOrders(this.pagination.current_page);
        }
      });
    },
    deleteOrder(id) {
      if (confirm('Delete this order? Only cancelled or returned (RTO), unpaid orders can be deleted. This cannot be undone.')) {
        router.delete(`/admin/orders/${id}`, {
          preserveScroll: true,
          onSuccess: () => this.fetchOrders(this.pagination.current_page),
          onError: (errors) => alert(errors.order || 'This order could not be deleted.')
        });
      }
    },
    getStatusClass(status) {
      const classes = {
        pending: 'bg-yellow-100 text-yellow-800',
        confirmed: 'bg-cyan-100 text-cyan-800',
        processing: 'bg-blue-100 text-blue-800',
        packed: 'bg-sky-100 text-sky-800',
        handed_to_courier: 'bg-violet-100 text-violet-800',
        shipped: 'bg-indigo-100 text-indigo-800',
        delivered: 'bg-green-100 text-green-800',
        rto: 'bg-orange-100 text-orange-800',
        cancelled: 'bg-red-100 text-red-800'
      };
      return classes[status] || 'bg-gray-100 text-gray-800';
    },
    getPaymentStatusClass(pStatus) {
      const classes = {
        unpaid: 'bg-red-100 text-red-800',
        partially_paid: 'bg-amber-100 text-amber-800',
        paid: 'bg-green-100 text-green-800'
      };
      return classes[pStatus] || 'bg-gray-100 text-gray-800';
    },
    formatDate(dateStr) {
      if (!dateStr) return '';
      return new Date(dateStr).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      });
    }
  }
}
</script>

<template>
  <Head title="Order List | Order Management" />

  <OrderTabs 
    title="Order List" 
    subtitle="Review and manage customer cross-border purchases"
    :counts="counts"
  >
    <template #actions>
      <!-- Filter and Search -->
      <div class="flex flex-wrap items-center gap-3">
        <!-- Status Filter -->
        <select 
          v-model="statusFilter" 
          @change="handleSearch"
          class="w-auto h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white transition"
        >
          <option value="">All Statuses</option>
          <option v-for="(label, value) in statuses" :key="value" :value="value">{{ label }}</option>
        </select>

        <!-- Search Box -->
        <div class="relative group w-80">
          <input 
            v-model="search"
            @keyup.enter="handleSearch"
            type="text" 
            placeholder="Order #, name, email, phone, tracking #" 
            class="w-full h-10 pl-10 pr-12 rounded-lg border border-gray-200 text-gray-800 outline-none focus:border-teal-500 bg-white focus:ring focus:ring-teal-200/50 transition-all text-sm"
          />
          <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400">
            <Search :size="16" />
          </div>
          <button @click="handleSearch" class="absolute right-2 top-1/2 -translate-y-1/2 bg-teal-600 hover:bg-teal-700 text-white px-2 py-0.5 rounded text-[10px] font-semibold transition">
            Go
          </button>
        </div>

        <Link href="/admin/orders/create" class="h-10 px-4 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-sm font-medium flex items-center gap-1.5 transition">
          <Plus :size="16" /> New order
        </Link>
      </div>
    </template>
  </OrderTabs>

  <div v-if="created" class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
    Order <span class="font-bold">{{ created.order_number }}</span> created.
    <Link :href="`/admin/invoices/${created.id}`" class="font-semibold underline">Open invoice</Link>
  </div>

  <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col min-h-[500px]">
    <div class="flex-1 overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-gray-50/50 border-b border-gray-100">
            <th class="pl-5 pr-1 py-4 w-10"><BulkCheck v-model="picked" :all="orders.map(r => r.id)" /></th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm w-36">Order #</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Customer</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Shipment</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Total</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Status</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Payment</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="8" class="p-8 text-center text-gray-400">Loading orders...</td>
          </tr>
          <tr v-else-if="orders.length === 0">
            <td colspan="8" class="p-12 text-center text-gray-400">
              <ShoppingCart :size="48" class="mx-auto text-gray-300 mb-2" />
              <p>No orders found.</p>
            </td>
          </tr>
          <tr v-else v-for="order in orders" :key="order.id" class="border-b border-gray-50 hover:bg-gray-50/50 transition">
            <td class="pl-5 pr-1 py-4" @click.stop><BulkCheck v-model="picked" :id="order.id" /></td>
            <td class="px-5 py-4">
              <div class="font-bold text-gray-900 text-sm">{{ order.order_number }}</div>
              <div class="text-[10px] text-gray-400 mt-0.5">{{ formatDate(order.created_at) }}</div>
              <div v-if="order.is_guest" class="text-[10px] font-semibold text-gray-500 mt-0.5">Guest order</div>
              <div v-if="order.source !== 'website'" class="text-[10px] font-semibold text-teal-700 mt-0.5">{{ sources[order.source] || order.source }} order</div>
            </td>
            <td class="px-5 py-4">
              <div class="font-semibold text-gray-800 text-sm">
                {{ order.customer_name }}
                <CustomerRtoBadge :count="order.customer_rto_count" />
              </div>
              <div class="text-xs text-gray-500">{{ order.customer_email }}</div>
              <div v-if="order.customer_phone" class="text-xs text-gray-500">{{ order.customer_phone }}</div>
              <DuplicateOrderWarning :orders="order.possible_duplicates" />
            </td>
            <td class="px-5 py-4">
              <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase" :class="{ air: 'bg-sky-100 text-sky-700', local: 'bg-teal-100 text-teal-700' }[order.shipping_method] || 'bg-blue-100 text-blue-700'">
                {{ order.shipping_label }}
              </span>
              <div v-if="order.tracking_number" class="text-xs text-gray-500 mt-1">{{ order.tracking_number }}</div>
            </td>
            <td class="px-5 py-4">
              <div class="font-extrabold text-gray-900 text-sm">৳{{ Math.round(order.total_price) }}</div>
              <div class="text-[10px] text-gray-400 mt-0.5">COD / Adv: ৳{{ Math.round(order.pay_now_amount) }}</div>
            </td>
            <td class="px-5 py-4">
              <span :class="getStatusClass(order.status)" class="px-2.5 py-1 text-xs font-bold rounded-full whitespace-nowrap">
                {{ order.status === 'rto' ? 'RTO' : order.status_label }}
              </span>
            </td>
            <td class="px-5 py-4">
              <span :class="getPaymentStatusClass(order.payment_status)" class="px-2.5 py-1 text-xs font-bold rounded-full capitalize">
                {{ order.payment_status.replace('_', ' ') }}
              </span>
            </td>
            <td class="px-5 py-4 text-right">
              <div class="flex items-center justify-end gap-2">
                <button @click="viewOrder(order)" class="p-1.5 text-teal-600 hover:bg-teal-50 rounded-lg transition" title="View Details">
                  <Eye :size="18" />
                </button>
                <button @click="deleteOrder(order.id)" class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg transition" title="Delete Order">
                  <Trash2 :size="18" />
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination Footer -->
    <div v-if="pagination.last_page > 1" class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-between items-center flex-wrap gap-4 mt-auto">
      <div class="text-sm text-gray-500">
        Showing <span class="font-medium text-gray-800">{{ pagination.from }}</span> to <span class="font-medium text-gray-800">{{ pagination.to }}</span> of <span class="font-medium text-gray-800">{{ pagination.total }}</span> entries
      </div>
      <div class="flex items-center gap-1.5">
        <button
          @click="goToPage(pagination.prev_page_url)"
          :disabled="!pagination.prev_page_url"
          class="w-8 h-8 rounded border border-gray-200 bg-white flex items-center justify-center transition"
          :class="pagination.prev_page_url ? 'text-gray-600 hover:border-teal-500 hover:text-teal-600' : 'text-gray-300 cursor-not-allowed'"
        >
          <ChevronLeft :size="16" />
        </button>
        <template v-for="link in pagination.links" :key="link.label">
          <button
            v-if="link.label !== '&laquo; Previous' && link.label !== 'Next &raquo;'"
            @click="goToPage(link.url)"
            class="h-8 min-w-[32px] px-2 rounded border text-sm font-bold transition flex items-center justify-center"
            :class="link.active 
              ? 'bg-teal-600 border-teal-600 text-white shadow-sm' 
              : 'bg-white border-gray-200 text-gray-600 hover:border-teal-500 hover:text-teal-600'"
            v-html="link.label"
          />
        </template>
        <button
          @click="goToPage(pagination.next_page_url)"
          :disabled="!pagination.next_page_url"
          class="w-8 h-8 rounded border border-gray-200 bg-white flex items-center justify-center transition"
          :class="pagination.next_page_url ? 'text-gray-600 hover:border-teal-500 hover:text-teal-600' : 'text-gray-300 cursor-not-allowed'"
        >
          <ChevronRight :size="16" />
        </button>
      </div>
    </div>
  </div>

  <!-- Detail & Update Modal -->
  <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-3xl overflow-hidden flex flex-col max-h-[90vh]">
      <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
        <div>
          <h3 class="text-lg font-bold text-gray-800">Order Details</h3>
          <p class="text-xs text-gray-400 mt-0.5">Order Number: {{ selectedOrder.order_number }}</p>
        </div>
        <button @click="showModal = false" class="text-gray-400 hover:text-gray-600 p-1 text-lg leading-none">✕</button>
      </div>

      <div class="p-6 overflow-y-auto space-y-6">
        <!-- Customer & Shipping Summary Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">Customer Information</h4>
            <div class="space-y-2 text-sm">
              <div><span class="text-gray-500">Name:</span> <span class="font-semibold text-gray-800">{{ selectedOrder.customer_name }}</span></div>
              <div><span class="text-gray-500">Email:</span> <span class="text-gray-800">{{ selectedOrder.customer_email }}</span></div>
              <div><span class="text-gray-500">Phone:</span> <span class="text-gray-800">{{ selectedOrder.customer_phone || 'N/A' }}</span></div>
              <div class="pt-2 border-t border-gray-200/50">
                <span class="text-gray-500 block mb-1">Shipping Address:</span>
                <span class="text-gray-800 block text-xs leading-relaxed">{{ [selectedOrder.shipping_address, selectedOrder.city, selectedOrder.district].filter(Boolean).join(', ') || 'No address provided' }}</span>
              </div>
              <div v-if="selectedOrder.notes"><span class="text-gray-500">Note:</span> <span class="text-gray-800 text-xs whitespace-pre-line">{{ selectedOrder.notes }}</span></div>
            </div>
          </div>

          <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">Shipment &amp; Pricing</h4>
            <div class="space-y-2 text-sm">
              <div><span class="text-gray-500">Shipping Method:</span> <span class="font-semibold text-sky-700 uppercase">{{ selectedOrder.shipping_label }}</span></div>
              <div v-if="selectedOrder.is_guest"><span class="text-gray-500">Account:</span> <span class="text-gray-800">Ordered as a guest. <a v-if="selectedOrder.guest_url" :href="selectedOrder.guest_url" target="_blank" class="text-teal-700 font-semibold underline">Customer's order page</a></span></div>
              <div v-if="selectedOrder.source !== 'website'"><span class="text-gray-500">Order from:</span> <span class="text-gray-800">{{ sources[selectedOrder.source] || selectedOrder.source }}<template v-if="selectedOrder.staff">, entered by {{ selectedOrder.staff.name }}</template></span></div>
              <div><span class="text-gray-500">Payment Type:</span> <span class="text-gray-800">{{ selectedOrder.payment_method }}</span></div>
              <div class="pt-2 border-t border-gray-200/50 space-y-1.5">
                <div v-if="Number(selectedOrder.points_discount) > 0" class="flex justify-between text-xs text-gray-600"><span>{{ selectedOrder.points_used }} loyalty points:</span> <span>−৳{{ Math.round(selectedOrder.points_discount) }}</span></div>
                <div v-if="Number(selectedOrder.manual_discount) > 0" class="flex justify-between text-xs text-gray-600"><span>Discount:</span> <span>−৳{{ Math.round(selectedOrder.manual_discount) }}</span></div>
                <div v-if="Number(selectedOrder.delivery_fee) > 0" class="flex justify-between text-xs text-gray-600"><span>Delivery charge:</span> <span>৳{{ Math.round(selectedOrder.delivery_fee) }}</span></div>
                <div class="flex justify-between font-bold text-gray-900 text-sm"><span>Total Price:</span> <span>৳{{ Math.round(selectedOrder.total_price) }}</span></div>
                <div class="flex justify-between text-xs text-teal-700 font-semibold"><span>Advance Required (70%):</span> <span>৳{{ Math.round(selectedOrder.pay_now_amount) }}</span></div>
                <div class="flex justify-between text-xs text-gray-600 font-semibold"><span>Pay On Delivery (30%):</span> <span>৳{{ Math.round(selectedOrder.pay_on_delivery_amount) }}</span></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Ordered Items list -->
        <div>
          <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">Order Items</h4>
          <div class="border border-gray-100 rounded-xl overflow-hidden">
            <table class="w-full text-left text-sm border-collapse">
              <thead>
                <tr class="bg-gray-50 border-b border-gray-100 text-xs font-bold text-gray-500">
                  <th class="px-4 py-2.5">Item</th>
                  <th class="px-4 py-2.5">Qty</th>
                  <th class="px-4 py-2.5">Unit Price</th>
                  <th class="px-4 py-2.5 text-right">Subtotal</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in selectedOrder.items" :key="item.id" class="border-b border-gray-50 text-xs">
                  <td class="px-4 py-3 flex items-center gap-3">
                    <img :src="item.product?.primary_image_url || 'https://placehold.co/40x40?text=Product'" class="w-8 h-8 rounded object-cover border" />
                    <div>
                      <div class="font-bold text-gray-800 leading-tight">{{ item.product?.title || 'Product' }}</div>
                      <div v-if="item.variant" class="text-[10px] text-gray-500 mt-0.5">Variant: {{ item.variant.name }}</div>
                      <div v-if="item.options && item.options.length" class="text-[10px] text-gray-500 mt-0.5">{{ item.options.map(o => o.name + ': ' + o.value).join(' · ') }}</div>
                    </div>
                  </td>
                  <td class="px-4 py-3 font-semibold text-gray-600">{{ item.quantity }}</td>
                  <td class="px-4 py-3 text-gray-600">৳{{ Math.round(item.unit_price) }}</td>
                  <td class="px-4 py-3 font-bold text-gray-900 text-right">৳{{ Math.round(item.subtotal) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Actions / Update Status Form -->
        <div class="border-t border-gray-100 pt-6">
          <form @submit.prevent="submitUpdate" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Order Status</label>
              <select v-model="updateForm.status" class="w-full h-10 border-gray-300 rounded-lg text-sm focus:border-teal-500">
                <option v-for="(label, value) in statuses" :key="value" :value="value">{{ label }}</option>
              </select>
              <p v-if="['rto', 'cancelled'].includes(updateForm.status)" class="mt-1.5 text-xs text-gray-500">The items go back into stock and the sale is reversed in the books.</p>
            </div>

            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Payment Status</label>
              <select v-model="updateForm.payment_status" class="w-full h-10 border-gray-300 rounded-lg text-sm focus:border-teal-500">
                <option value="unpaid">Unpaid</option>
                <option value="partially_paid">Partially Paid</option>
                <option value="paid">Paid</option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Shipping Method</label>
              <select v-model="updateForm.shipping_method" class="w-full h-10 border-gray-300 rounded-lg text-sm focus:border-teal-500">
                <option v-for="(label, value) in shippingMethods" :key="value" :value="value">{{ label }}</option>
              </select>
              <p v-if="updateForm.shipping_method !== selectedOrder.shipping_method" class="mt-1.5 text-xs text-gray-500">The order total and delivery fee stay the same.</p>
            </div>
          </form>
        </div>
      </div>

      <div class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex justify-end gap-3">
        <button type="button" @click="showModal = false" class="px-4 py-2 text-gray-700 font-medium hover:bg-gray-200 rounded-lg transition text-sm">Cancel</button>
        <button type="button" @click="submitUpdate" :disabled="updateForm.processing" class="px-6 py-2 bg-teal-600 text-white font-medium hover:bg-teal-700 rounded-lg shadow-sm transition disabled:opacity-50 text-sm flex items-center gap-1.5">
          <Check :size="16" /> Save Changes
        </button>
      </div>
    </div>
  </div>

  <BulkBar v-model="picked" :rows="orders" url="/admin/orders/bulk" :actions="bulkActions" :csv="csvColumns" csv-name="orders" :pagination="pagination" @done="fetchOrders" />
</template>
