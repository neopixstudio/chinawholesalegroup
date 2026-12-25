<template>
  <Head title="Incomplete Orders | Order Management" />

  <div>
    <OrderTabs 
      title="Incomplete &amp; Unpaid Orders" 
      subtitle="Follow up on pending checkouts, unpaid orders, and contact customers to complete purchases"
      :counts="counts"
    >
      <template #actions>
        <div class="flex flex-wrap items-center gap-3">
          <!-- Payment Filter -->
          <select 
            v-model="paymentFilter" 
            @change="handleSearch"
            class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white transition"
          >
            <option value="">All Incomplete Types</option>
            <option value="unpaid">Completely Unpaid</option>
            <option value="partially_paid">Partially Paid</option>
          </select>

          <!-- Search Box -->
          <div class="relative group w-80">
            <input 
              v-model="search"
              @keyup.enter="handleSearch"
              type="text" 
              placeholder="Order #, phone, tracking #, customer..." 
              class="w-full h-10 pl-10 pr-12 rounded-lg border border-gray-200 text-gray-800 outline-none focus:border-teal-500 bg-white focus:ring focus:ring-teal-200/50 transition-all text-sm"
            />
            <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400">
              <Search :size="16" />
            </div>
            <button @click="handleSearch" class="absolute right-2 top-1/2 -translate-y-1/2 bg-teal-600 hover:bg-teal-700 text-white px-2 py-0.5 rounded text-[10px] font-semibold transition">
              Go
            </button>
          </div>
        </div>
      </template>
    </OrderTabs>

    <!-- Incomplete Orders Table -->
    <div class="bg-white rounded-xl shadow-xs border border-gray-100 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="bg-gray-50/50 border-b border-gray-100 text-gray-500 font-semibold text-xs uppercase tracking-wider">
              <th class="pl-6 pr-1 py-4 w-10"><BulkCheck v-model="picked" :all="orders.map(r => r.id)" /></th>
              <th class="p-4 pl-6">Order #</th>
              <th class="p-4">Customer &amp; Contact</th>
              <th class="p-4">Payment Issue</th>
              <th class="p-4">Amounts</th>
              <th class="p-4">Order Status</th>
              <th class="p-4 text-right pr-6">Follow Up / Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr v-if="isLoading">
              <td colspan="7" class="p-12 text-center text-gray-400">
                <div class="inline-flex items-center gap-2">
                  <span class="w-2 h-2 rounded-full bg-teal-500 animate-ping"></span>
                  Loading incomplete orders...
                </div>
              </td>
            </tr>
            <tr v-else-if="orders.length === 0">
              <td colspan="7" class="p-12 text-center text-gray-400">
                <CheckCircle2 :size="36" class="mx-auto text-emerald-400 mb-2" />
                <p class="font-medium text-gray-700">All caught up!</p>
                <p class="text-xs text-gray-400 mt-1">There are no incomplete or unpaid orders right now.</p>
              </td>
            </tr>
            <tr v-else v-for="order in orders" :key="order.id" class="hover:bg-gray-50/60 transition">
              <td class="pl-6 pr-1 py-4" @click.stop><BulkCheck v-model="picked" :id="order.id" /></td>
              <td class="p-4 pl-6 font-semibold text-gray-800">
                <span class="font-mono text-teal-700 font-bold">#{{ order.order_number }}</span>
                <span class="block text-xs font-normal text-gray-400 mt-0.5">{{ formatDate(order.created_at) }}</span>
              </td>
              <td class="p-4">
                <div class="font-bold text-gray-800">{{ order.customer_name }} <CustomerRtoBadge :count="order.customer_rto_count" /></div>
                <DuplicateOrderWarning :orders="order.possible_duplicates" />
                <div class="flex items-center gap-2 mt-1">
                  <a 
                    v-if="order.customer_phone" 
                    :href="'tel:' + order.customer_phone"
                    class="inline-flex items-center gap-1 text-xs text-teal-600 hover:text-teal-700 font-medium"
                    title="Call customer"
                  >
                    <Phone :size="12" />
                    <span>{{ order.customer_phone }}</span>
                  </a>
                  <a 
                    v-if="order.customer_email" 
                    :href="'mailto:' + order.customer_email"
                    class="inline-flex items-center gap-1 text-xs text-gray-400 hover:text-gray-600"
                    title="Email customer"
                  >
                    <Mail :size="12" />
                  </a>
                </div>
              </td>
              <td class="p-4">
                <span 
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold"
                  :class="order.payment_status === 'partially_paid' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800'"
                >
                  <AlertCircle :size="13" />
                  {{ order.payment_status === 'partially_paid' ? 'Partially Paid' : 'Payment Unfinished' }}
                </span>
                <span class="block text-xs text-gray-400 mt-1 capitalize">{{ order.payment_method || 'Online / Gateway' }}</span>
              </td>
              <td class="p-4">
                <div class="text-sm font-bold text-gray-800">Total: ৳{{ Number(order.total_price).toLocaleString() }}</div>
                <div v-if="order.pay_now_amount > 0" class="text-xs text-amber-600 font-medium">
                  Advance: ৳{{ Number(order.pay_now_amount).toLocaleString() }}
                </div>
                <div v-if="order.pay_on_delivery_amount > 0" class="text-xs text-gray-400">
                  Due: ৳{{ Number(order.pay_on_delivery_amount).toLocaleString() }}
                </div>
              </td>
              <td class="p-4">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-700 capitalize">
                  {{ order.status_label }}
                </span>
              </td>
              <td class="p-4 text-right pr-6">
                <div class="flex items-center justify-end gap-2">
                  <button 
                    @click="markAsPaid(order)"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-semibold text-xs transition"
                    title="Mark payment as verified/paid"
                  >
                    <Check :size="13" />
                    <span>Confirm Paid</span>
                  </button>
                  <button 
                    @click="viewOrder(order)"
                    class="p-1.5 text-gray-400 hover:text-teal-600 hover:bg-teal-50 rounded-lg transition"
                    title="View Details"
                  >
                    <Eye :size="16" />
                  </button>
                  <button 
                    @click="deleteOrder(order.id)"
                    class="p-1.5 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition"
                    title="Delete Abandoned Order"
                  >
                    <Trash2 :size="16" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="pagination && pagination.total > pagination.per_page" class="p-4 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
        <div>Showing {{ pagination.from }} to {{ pagination.to }} of {{ pagination.total }} orders</div>
        <div class="flex items-center gap-1">
          <button 
            @click="goToPage(pagination.prev_page_url)" 
            :disabled="!pagination.prev_page_url"
            class="p-1.5 rounded border border-gray-200 hover:bg-gray-50 disabled:opacity-40 disabled:cursor-not-allowed transition"
          >
            <ChevronLeft :size="16" />
          </button>
          <button 
            @click="goToPage(pagination.next_page_url)" 
            :disabled="!pagination.next_page_url"
            class="p-1.5 rounded border border-gray-200 hover:bg-gray-50 disabled:opacity-40 disabled:cursor-not-allowed transition"
          >
            <ChevronRight :size="16" />
          </button>
        </div>
      </div>
    </div>

    <!-- Order View Modal -->
    <div v-if="showModal && selectedOrder" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
      <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] shadow-xl overflow-hidden flex flex-col border border-gray-100 animate-in fade-in zoom-in-95 duration-150">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
          <div>
            <h3 class="font-bold text-gray-900 text-lg">Order Details #{{ selectedOrder.order_number }}</h3>
            <p class="text-xs text-gray-500">Created on {{ formatDate(selectedOrder.created_at) }}</p>
          </div>
          <button @click="showModal = false" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg">
            <X :size="20" />
          </button>
        </div>

        <div class="p-6 overflow-y-auto space-y-6 flex-1">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl text-xs">
            <div>
              <span class="text-gray-400 block font-semibold uppercase tracking-wider mb-1">Customer</span>
              <p class="font-bold text-gray-800 text-sm">{{ selectedOrder.customer_name }}</p>
              <p class="text-gray-600">{{ selectedOrder.customer_phone }}</p>
              <p class="text-gray-600">{{ selectedOrder.customer_email }}</p>
            </div>
            <div>
              <span class="text-gray-400 block font-semibold uppercase tracking-wider mb-1">Shipping Destination</span>
              <p class="text-gray-700 whitespace-pre-wrap">{{ selectedOrder.shipping_address || 'No address specified' }}</p>
            </div>
          </div>

          <div>
            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">Order Items</h4>
            <div class="border border-gray-100 rounded-xl overflow-hidden divide-y divide-gray-100">
              <div v-for="item in selectedOrder.items" :key="item.id" class="p-3 flex items-center justify-between text-xs">
                <div class="flex items-center gap-3">
                  <div class="w-10 h-10 rounded bg-gray-100 flex items-center justify-center overflow-hidden shrink-0">
                    <img 
                      v-if="item.product?.primary_image_url || (item.product?.images && item.product.images[0])" 
                      :src="item.product?.primary_image_url || item.product?.images[0]?.image_url" 
                      class="w-full h-full object-cover" 
                    />
                    <ShoppingCart v-else :size="16" class="text-gray-400" />
                  </div>
                  <div>
                    <p class="font-bold text-gray-800">{{ item.product?.title || 'Product' }}</p>
                    <p v-if="item.variant" class="text-gray-400">Variant: {{ item.variant.name }}</p>
                    <div v-if="item.options && item.options.length" class="text-gray-400">{{ item.options.map(o => o.name + ': ' + o.value).join(' · ') }}</div>
                    <p class="text-gray-500">Qty: {{ item.quantity }} &times; ৳{{ Number(item.unit_price).toLocaleString() }}</p>
                  </div>
                </div>
                <div class="font-bold text-gray-800 text-sm">
                  ৳{{ Number(item.subtotal || (item.unit_price * item.quantity)).toLocaleString() }}
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="p-4 border-t border-gray-100 flex items-center justify-between bg-gray-50/50">
          <div class="text-sm font-bold text-gray-800">
            Total: ৳{{ Number(selectedOrder.total_price).toLocaleString() }}
          </div>
          <button 
            @click="showModal = false"
            class="px-4 py-2 text-xs font-semibold bg-gray-900 hover:bg-black text-white rounded-lg transition"
          >
            Close
          </button>
        </div>
      </div>
    </div>
  </div>

  <BulkBar v-model="picked" :rows="orders" url="/admin/orders/bulk" :actions="bulkActions" :csv="csvColumns" csv-name="incomplete-orders" :pagination="pagination" @done="fetchOrders" />
</template>

<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import OrderTabs from '@/components/admin/OrderTabs.vue';
import CustomerRtoBadge from '@/components/admin/CustomerRtoBadge.vue';
import DuplicateOrderWarning from '@/components/admin/DuplicateOrderWarning.vue';
import { Head, router } from '@inertiajs/vue3';
import { AlertCircle, Search, ChevronLeft, ChevronRight, Phone, Mail, Check, Trash2, Eye, CheckCircle2, ShoppingCart, X } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';

export default {
  layout: AdminLayout,
  components: { BulkBar, BulkCheck, Head, OrderTabs, CustomerRtoBadge, DuplicateOrderWarning, AlertCircle, Search, ChevronLeft, ChevronRight, Phone, Mail, Check, Trash2, Eye, CheckCircle2, ShoppingCart, X },
  props: {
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
      paymentFilter: '',
      counts: this.initialCounts || {},
      isLoading: true,
      showModal: false,
      selectedOrder: null
    };
  },
  computed: {
    bulkActions() {
      return [
        { name: 'confirm_paid', label: 'Confirm paid', confirm: 'Mark these orders as Paid? Pending and confirmed ones also move to Processing.' },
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
        'Due on delivery': r => r.pay_on_delivery_amount,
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
        const response = await axios.get('/admin/orders/incomplete', {
          params: { page, search: this.search, payment_status: this.paymentFilter },
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        this.orders = response.data.orders.data;
        this.pagination = response.data.orders;
        if (response.data.counts) {
          this.counts = response.data.counts;
        }
      } catch (error) {
        console.error("Failed to fetch incomplete orders", error);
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
      this.showModal = true;
    },
    markAsPaid(order) {
      // Orders already further along keep their status.
      const start = ['pending', 'confirmed'].includes(order.status);
      if (confirm(`Mark order #${order.order_number} as Paid${start ? ' and Processing' : ''}?`)) {
        router.put(`/admin/orders/${order.id}`, {
          payment_status: 'paid',
          ...(start ? { status: 'processing' } : {})
        }, {
          preserveScroll: true,
          onSuccess: () => this.fetchOrders(this.pagination.current_page || 1)
        });
      }
    },
    deleteOrder(id) {
      if (confirm('Delete this incomplete order? This cannot be undone.')) {
        router.delete(`/admin/orders/${id}`, {
          preserveScroll: true,
          onSuccess: () => this.fetchOrders(this.pagination.current_page || 1)
        });
      }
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

