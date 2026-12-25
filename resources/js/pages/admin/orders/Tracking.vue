<template>
  <Head title="Order Tracking | Order Management" />

  <div>
    <OrderTabs 
      title="Order Tracking" 
      subtitle="Monitor cross-border shipments, assign couriers, and update delivery milestones"
      :counts="counts"
    >
      <template #actions>
        <div class="flex flex-wrap items-center gap-3">
          <!-- Milestone Filter -->
          <select 
            v-model="trackingFilter" 
            @change="handleSearch"
            class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white transition"
          >
            <option value="">All Tracking Stages</option>
            <option value="order_placed">Order Placed</option>
            <option value="processing">Processing</option>
            <option value="in_transit">In Transit (China to BD)</option>
            <option value="customs">Customs Clearance</option>
            <option value="out_for_delivery">Out for Delivery</option>
            <option value="delivered">Delivered</option>
          </select>

          <!-- Search Box -->
          <div class="relative group w-80">
            <input 
              v-model="search"
              @keyup.enter="handleSearch"
              type="text" 
              placeholder="Order #, tracking #, phone, courier..." 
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

    <!-- Orders Table Container -->
    <div class="bg-white rounded-xl shadow-xs border border-gray-100 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="bg-gray-50/50 border-b border-gray-100 text-gray-500 font-semibold text-xs uppercase tracking-wider">
              <th class="pl-6 pr-1 py-4 w-10"><BulkCheck v-model="picked" :all="orders.map(r => r.id)" /></th>
              <th class="p-4 pl-6">Order #</th>
              <th class="p-4">Customer</th>
              <th class="p-4">Courier / Waybill</th>
              <th class="p-4">Tracking Status</th>
              <th class="p-4">Est. Delivery</th>
              <th class="p-4">Amount</th>
              <th class="p-4 text-right pr-6">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr v-if="isLoading">
              <td colspan="8" class="p-12 text-center text-gray-400">
                <div class="inline-flex items-center gap-2">
                  <span class="w-2 h-2 rounded-full bg-teal-500 animate-ping"></span>
                  Loading tracking details...
                </div>
              </td>
            </tr>
            <tr v-else-if="orders.length === 0">
              <td colspan="8" class="p-12 text-center text-gray-400">
                <Truck :size="36" class="mx-auto text-gray-300 mb-2" />
                <p class="font-medium text-gray-600">No shipments found</p>
                <p class="text-xs text-gray-400 mt-1">Try broadening your search or filter criteria.</p>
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
                <div v-if="order.tracking_number" class="flex flex-col gap-0.5">
                  <span class="inline-flex items-center gap-1 font-mono font-bold text-xs text-gray-800 bg-gray-100 px-2 py-0.5 rounded w-max">
                    <Truck :size="12" class="text-teal-600" />
                    {{ order.tracking_number }}
                  </span>
                  <span class="text-xs text-gray-500">{{ order.courier_name || 'Carrier Unspecified' }}</span>
                </div>
                <span v-else class="inline-flex items-center text-xs text-amber-600 bg-amber-50 px-2 py-1 rounded">
                  No tracking assigned
                </span>
              </td>
              <td class="p-4">
                <span 
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold capitalize"
                  :class="getTrackingBadgeClass(order.tracking_status || 'order_placed')"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="getTrackingDotClass(order.tracking_status || 'order_placed')"></span>
                  {{ formatTrackingStatus(order.tracking_status || 'order_placed') }}
                </span>
              </td>
              <td class="p-4 text-xs text-gray-600">
                {{ order.estimated_delivery || 'Not estimated' }}
              </td>
              <td class="p-4 font-bold text-gray-800">
                ৳{{ Number(order.total_price).toLocaleString() }}
              </td>
              <td class="p-4 text-right pr-6">
                <button 
                  @click="openTrackingModal(order)"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-teal-50 text-teal-700 hover:bg-teal-100 font-semibold text-xs transition"
                >
                  <Navigation :size="14" />
                  <span>Update Tracking</span>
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

    <!-- Tracking Modal -->
    <div v-if="showModal && selectedOrder" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
      <div class="bg-white rounded-2xl max-w-lg w-full shadow-xl overflow-hidden border border-gray-100 animate-in fade-in zoom-in-95 duration-150">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
          <div>
            <h3 class="font-bold text-gray-900 text-lg">Update Tracking Details</h3>
            <p class="text-xs text-gray-500">Order #{{ selectedOrder.order_number }} &bull; {{ selectedOrder.customer_name }}</p>
          </div>
          <button @click="showModal = false" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg">
            <X :size="20" />
          </button>
        </div>

        <form @submit.prevent="submitTrackingUpdate" class="p-6 space-y-4">
          <div>
            <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1">Carrier / Courier Name</label>
            <input 
              type="text"
              v-model="trackingForm.courier_name"
              list="courier-names"
              placeholder="Choose or type, e.g. Pathao, Steadfast, RedX"
              class="w-full h-10 px-3 text-sm rounded-lg border border-gray-200 focus:border-teal-500 outline-none"
            />
            <datalist id="courier-names">
              <option v-for="name in couriers" :key="name" :value="name" />
            </datalist>
          </div>

          <div>
            <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1">Waybill / Tracking Number</label>
            <input 
              type="text"
              v-model="trackingForm.tracking_number"
              placeholder="e.g. CN-BD-893049103"
              class="w-full h-10 px-3 text-sm font-mono rounded-lg border border-gray-200 focus:border-teal-500 outline-none"
            />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1">Tracking Stage</label>
              <select 
                v-model="trackingForm.tracking_status"
                class="w-full h-10 px-3 text-sm rounded-lg border border-gray-200 focus:border-teal-500 outline-none bg-white"
              >
                <option value="order_placed">Order Placed</option>
                <option value="processing">Processing in Warehouse</option>
                <option value="in_transit">In Transit (Cross-Border)</option>
                <option value="customs">Customs Clearance</option>
                <option value="out_for_delivery">Out for Delivery</option>
                <option value="delivered">Delivered</option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1">Estimated Delivery</label>
              <input 
                type="text"
                v-model="trackingForm.estimated_delivery"
                placeholder="e.g. 5-7 Business Days"
                class="w-full h-10 px-3 text-sm rounded-lg border border-gray-200 focus:border-teal-500 outline-none"
              />
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1">Internal Tracking Notes</label>
            <textarea 
              v-model="trackingForm.tracking_notes"
              rows="3"
              placeholder="Add shipment milestones, container number, or flight details..."
              class="w-full p-3 text-sm rounded-lg border border-gray-200 focus:border-teal-500 outline-none resize-none"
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
              :disabled="trackingForm.processing"
              class="px-5 py-2 text-sm font-bold bg-teal-600 hover:bg-teal-700 text-white rounded-lg transition shadow-sm"
            >
              Save Tracking Info
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <BulkBar v-model="picked" :rows="orders" url="/admin/orders/bulk" :actions="bulkActions" :csv="csvColumns" csv-name="tracking" :pagination="pagination" @done="fetchOrders" />
</template>

<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import OrderTabs from '@/components/admin/OrderTabs.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Truck, Search, ChevronLeft, ChevronRight, Navigation, X } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';

export default {
  layout: AdminLayout,
  components: { BulkBar, BulkCheck, Head, OrderTabs, Truck, Search, ChevronLeft, ChevronRight, Navigation, X },
  props: {
    couriers: { type: Array, default: () => [] },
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
      trackingFilter: '',
      counts: this.initialCounts || {},
      isLoading: true,
      showModal: false,
      selectedOrder: null,
      trackingForm: useForm({
        courier_name: '',
        tracking_number: '',
        tracking_status: 'order_placed',
        estimated_delivery: '',
        tracking_notes: ''
      })
    };
  },
  computed: {
    bulkActions() {
      return [
        { name: 'tracking_status', label: 'Set tracking status', confirm: 'Orders move to Shipped or Delivered to match. Cancelled and returned orders keep their status.', options: Object.fromEntries(['order_placed', 'processing', 'in_transit', 'customs', 'out_for_delivery', 'delivered'].map(s => [s, this.formatTrackingStatus(s)])) },
      ];
    },
    csvColumns() {
      return {
        'Order': r => r.order_number,
        'Date': r => this.formatDate(r.created_at),
        'Customer': r => r.customer_name,
        'Email': r => r.customer_email,
        'Phone': r => r.customer_phone,
        'Courier': r => r.courier_name,
        'Tracking number': r => r.tracking_number,
        'Tracking status': r => this.formatTrackingStatus(r.tracking_status || 'order_placed'),
        'Estimated delivery': r => r.estimated_delivery,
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
        const response = await axios.get('/admin/orders/tracking', {
          params: { page, search: this.search, tracking_status: this.trackingFilter },
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        this.orders = response.data.orders.data;
        this.pagination = response.data.orders;
        if (response.data.counts) {
          this.counts = response.data.counts;
        }
      } catch (error) {
        console.error("Failed to fetch order tracking list", error);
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
    openTrackingModal(order) {
      this.selectedOrder = order;
      this.trackingForm.courier_name = order.courier_name || '';
      this.trackingForm.tracking_number = order.tracking_number || '';
      this.trackingForm.tracking_status = order.tracking_status || 'order_placed';
      this.trackingForm.estimated_delivery = order.estimated_delivery || '';
      this.trackingForm.tracking_notes = order.tracking_notes || '';
      this.showModal = true;
    },
    submitTrackingUpdate() {
      this.trackingForm.put(`/admin/orders/${this.selectedOrder.id}/tracking`, {
        preserveScroll: true,
        onSuccess: () => {
          this.showModal = false;
          this.fetchOrders(this.pagination.current_page || 1);
        }
      });
    },
    formatTrackingStatus(status) {
      const labels = {
        order_placed: 'Order Placed',
        processing: 'Processing',
        in_transit: 'In Transit',
        customs: 'Customs Clearance',
        out_for_delivery: 'Out for Delivery',
        delivered: 'Delivered'
      };
      return labels[status] || status;
    },
    getTrackingBadgeClass(status) {
      const classes = {
        order_placed: 'bg-gray-100 text-gray-700',
        processing: 'bg-blue-100 text-blue-800',
        in_transit: 'bg-indigo-100 text-indigo-800',
        customs: 'bg-purple-100 text-purple-800',
        out_for_delivery: 'bg-amber-100 text-amber-800',
        delivered: 'bg-green-100 text-green-800'
      };
      return classes[status] || 'bg-gray-100 text-gray-700';
    },
    getTrackingDotClass(status) {
      const dots = {
        order_placed: 'bg-gray-500',
        processing: 'bg-blue-500',
        in_transit: 'bg-indigo-500',
        customs: 'bg-purple-500',
        out_for_delivery: 'bg-amber-500',
        delivered: 'bg-green-500'
      };
      return dots[status] || 'bg-gray-500';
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

