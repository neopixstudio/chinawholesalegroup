<template>
  <Head title="Order Returns | Order Management" />

  <div>
    <OrderTabs 
      title="Order Returns & Refunds" 
      subtitle="Process customer return requests, inspect return reasons, and issue refunds"
      :counts="counts"
    >
      <template #actions>
        <div class="flex flex-wrap items-center gap-3">
          <!-- Return Status Filter -->
          <select 
            v-model="returnFilter" 
            @change="handleSearch"
            class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white transition"
          >
            <option value="">All Return Requests</option>
            <option value="requested">Pending Review (Requested)</option>
            <option value="approved">Approved</option>
            <option value="refunded">Refunded / Completed</option>
            <option value="rejected">Rejected</option>
          </select>

          <!-- Search Box -->
          <div class="relative group w-80">
            <input 
              v-model="search"
              @keyup.enter="handleSearch"
              type="text" 
              placeholder="Order #, client, phone, tracking #, reason..." 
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

    <!-- Returns Table -->
    <div class="bg-white rounded-xl shadow-xs border border-gray-100 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="bg-gray-50/50 border-b border-gray-100 text-gray-500 font-semibold text-xs uppercase tracking-wider">
              <th class="pl-6 pr-1 py-4 w-10"><BulkCheck v-model="picked" :all="orders.map(r => r.id)" /></th>
              <th class="p-4 pl-6">Order #</th>
              <th class="p-4">Customer</th>
              <th class="p-4">Return Status</th>
              <th class="p-4">Reason / Notes</th>
              <th class="p-4">Total Amount</th>
              <th class="p-4 text-right pr-6">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr v-if="isLoading">
              <td colspan="7" class="p-12 text-center text-gray-400">
                <div class="inline-flex items-center gap-2">
                  <span class="w-2 h-2 rounded-full bg-teal-500 animate-ping"></span>
                  Loading return requests...
                </div>
              </td>
            </tr>
            <tr v-else-if="orders.length === 0">
              <td colspan="7" class="p-12 text-center text-gray-400">
                <RotateCcw :size="36" class="mx-auto text-gray-300 mb-2" />
                <p class="font-medium text-gray-600">No return requests found</p>
                <p class="text-xs text-gray-400 mt-1">There are currently no returns matching this filter.</p>
              </td>
            </tr>
            <tr v-else v-for="order in orders" :key="order.id" class="hover:bg-gray-50/60 transition">
              <td class="pl-6 pr-1 py-4" @click.stop><BulkCheck v-model="picked" :id="order.id" /></td>
              <td class="p-4 pl-6 font-semibold text-gray-800">
                <span class="font-mono text-teal-700 font-bold">#{{ order.order_number }}</span>
                <span class="block text-xs font-normal text-gray-400 mt-0.5">{{ formatDate(order.created_at) }}</span>
              </td>
              <td class="p-4">
                <div class="font-medium text-gray-800">{{ order.customer_name }}</div>
                <div class="text-xs text-gray-500">{{ order.customer_phone || order.customer_email }}</div>
              </td>
              <td class="p-4">
                <span 
                  class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold capitalize"
                  :class="getReturnBadgeClass(returnState(order))"
                >
                  {{ formatReturnStatus(returnState(order)) }}
                </span>
              </td>
              <td class="p-4 max-w-xs">
                <div class="text-xs font-medium text-gray-800 line-clamp-1">
                  {{ order.return_reason || (['cancelled', 'rto'].includes(returnState(order)) ? '—' : 'Customer requested return / refund') }}
                </div>
                <div v-if="order.return_notes" class="text-xs text-gray-400 line-clamp-1 mt-0.5">
                  Resolution: {{ order.return_notes }}
                </div>
              </td>
              <td class="p-4 font-bold text-gray-800">
                ৳{{ Number(order.total_price).toLocaleString() }}
              </td>
              <td class="p-4 text-right pr-6">
                <button 
                  @click="openReturnModal(order)"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-orange-50 text-orange-700 hover:bg-orange-100 font-semibold text-xs transition"
                >
                  <RotateCcw :size="14" />
                  <span>Manage Return</span>
                </button>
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

    <!-- Return Modal -->
    <div v-if="showModal && selectedOrder" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
      <div class="bg-white rounded-2xl max-w-lg w-full shadow-xl overflow-hidden border border-gray-100 animate-in fade-in zoom-in-95 duration-150">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
          <div>
            <h3 class="font-bold text-gray-900 text-lg">Process Return & Refund</h3>
            <p class="text-xs text-gray-500">Order #{{ selectedOrder.order_number }} &bull; Total: ৳{{ Number(selectedOrder.total_price).toLocaleString() }}</p>
          </div>
          <button @click="showModal = false" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg">
            <X :size="20" />
          </button>
        </div>

        <form @submit.prevent="submitReturnUpdate" class="p-6 space-y-4">
          <div>
            <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1">Return Decision / Status</label>
            <select 
              v-model="returnForm.return_status"
              class="w-full h-10 px-3 text-sm rounded-lg border border-gray-200 focus:border-orange-500 outline-none bg-white font-medium"
            >
              <option value="requested">Pending Review (Requested)</option>
              <option value="approved">Approve Return (Awaiting Item Return)</option>
              <option value="refunded">Refund Issued (Complete &amp; Cancel)</option>
              <option value="rejected">Reject Return Request</option>
              <option value="none">Clear Return Status</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1">Return Reason / Client Complaint</label>
            <input 
              type="text"
              v-model="returnForm.return_reason"
              placeholder="e.g. Defective item, size mismatch, damaged packaging"
              class="w-full h-10 px-3 text-sm rounded-lg border border-gray-200 focus:border-orange-500 outline-none"
            />
          </div>

          <div>
            <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1">Resolution &amp; Refund Notes</label>
            <textarea 
              v-model="returnForm.return_notes"
              rows="3"
              placeholder="Enter resolution notes, refund transaction id, or return parcel tracking..."
              class="w-full p-3 text-sm rounded-lg border border-gray-200 focus:border-orange-500 outline-none resize-none"
            ></textarea>
          </div>

          <div class="pt-4 flex items-center justify-end gap-3 border-t border-gray-100">
            <button 
              type="button" 
              @click="showModal = false"
              class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition"
            >
              Cancel
            </button>
            <button 
              type="submit"
              :disabled="returnForm.processing"
              class="px-5 py-2 text-sm font-bold bg-orange-600 hover:bg-orange-700 text-white rounded-lg transition shadow-sm"
            >
              Update Return Status
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <BulkBar v-model="picked" :rows="orders" url="/admin/orders/bulk" :actions="bulkActions" :csv="csvColumns" csv-name="returns" :pagination="pagination" @done="fetchOrders" />
</template>

<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import OrderTabs from '@/components/admin/OrderTabs.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { RotateCcw, Search, ChevronLeft, ChevronRight, X } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';

export default {
  layout: AdminLayout,
  components: { BulkBar, BulkCheck, Head, OrderTabs, RotateCcw, Search, ChevronLeft, ChevronRight, X },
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
      returnFilter: '',
      counts: this.initialCounts || {},
      isLoading: true,
      showModal: false,
      selectedOrder: null,
      returnForm: useForm({
        return_status: 'requested',
        return_reason: '',
        return_notes: ''
      })
    };
  },
  computed: {
    bulkActions() {
      return [
        { name: 'return_status', label: 'Set return status', confirm: 'Refunded also cancels the order, returns the goods to stock and marks it unpaid.', options: Object.fromEntries(['requested', 'approved', 'rejected', 'refunded'].map(s => [s, this.formatReturnStatus(s)])) },
      ];
    },
    csvColumns() {
      return {
        'Order': r => r.order_number,
        'Date': r => this.formatDate(r.created_at),
        'Customer': r => r.customer_name,
        'Email': r => r.customer_email,
        'Phone': r => r.customer_phone,
        'Return status': r => this.formatReturnStatus(this.returnState(r)),
        'Return reason': r => r.return_reason,
        'Return notes': r => r.return_notes,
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
        const response = await axios.get('/admin/orders/returns', {
          params: { page, search: this.search, return_status: this.returnFilter },
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        this.orders = response.data.orders.data;
        this.pagination = response.data.orders;
        if (response.data.counts) {
          this.counts = response.data.counts;
        }
      } catch (error) {
        console.error("Failed to fetch return requests", error);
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
    openReturnModal(order) {
      this.selectedOrder = order;
      this.returnForm.return_status = order.return_status || (order.status === 'cancelled' ? 'refunded' : 'requested');
      this.returnForm.return_reason = order.return_reason || '';
      this.returnForm.return_notes = order.return_notes || '';
      this.showModal = true;
    },
    submitReturnUpdate() {
      this.returnForm.put(`/admin/orders/${this.selectedOrder.id}/returns`, {
        preserveScroll: true,
        onSuccess: () => {
          this.showModal = false;
          this.fetchOrders(this.pagination.current_page || 1);
        }
      });
    },
    // Cancelled and returned-to-origin orders are listed too, without a return request.
    returnState(order) {
      if (order.return_status && order.return_status !== 'none') return order.return_status;
      return ['cancelled', 'rto'].includes(order.status) ? order.status : 'requested';
    },
    formatReturnStatus(status) {
      const labels = {
        requested: 'Return Requested',
        approved: 'Return Approved',
        refunded: 'Refunded',
        rejected: 'Return Rejected',
        cancelled: 'Order Cancelled',
        rto: 'Returned to Origin',
        none: 'No Return'
      };
      return labels[status] || status;
    },
    getReturnBadgeClass(status) {
      const classes = {
        requested: 'bg-amber-100 text-amber-800',
        approved: 'bg-blue-100 text-blue-800',
        refunded: 'bg-green-100 text-green-800',
        rejected: 'bg-red-100 text-red-800',
        cancelled: 'bg-gray-100 text-gray-700',
        rto: 'bg-orange-100 text-orange-800'
      };
      return classes[status] || 'bg-amber-100 text-amber-800';
    },
    formatDate(dateStr) {
      if (!dateStr) return '';
      return new Date(dateStr).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
      });
    }
  }
}
</script>

