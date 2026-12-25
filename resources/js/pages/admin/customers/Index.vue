<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { Ban, Trash2, UserCheck, Users, Search, ChevronLeft, ChevronRight } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';

export default {
  layout: AdminLayout,
  components: { BulkBar, BulkCheck, Head, Ban, Trash2, UserCheck, Users, Search, ChevronLeft, ChevronRight },
  data() {
    return {
      picked: [],
      customers: [],
      pagination: {},
      search: '',
      isLoading: true,
      statuses: {
        new: { label: 'New', class: 'bg-blue-50 text-blue-700', hint: 'No orders yet' },
        active: { label: 'Active', class: 'bg-green-50 text-green-700', hint: 'Ordered in the last 90 days' },
        blocked: { label: 'Blocked', class: 'bg-red-50 text-red-700', hint: 'Cannot sign in or order' },
        inactive: { label: 'Inactive', class: 'bg-gray-100 text-gray-600', hint: 'No order in the last 90 days' },
      },
    };
  },
  computed: {
    bulkActions() {
      return [
        { name: 'block', label: 'Block', danger: true, confirm: 'They will be signed out and cannot sign in or order on either site. Their current orders stay as they are.' },
        { name: 'unblock', label: 'Unblock', confirm: 'They will be able to sign in and order again.' },
        { name: 'delete', label: 'Delete', danger: true, confirm: 'Delete these accounts? This cannot be undone. Their orders are kept for your records.' },
      ];
    },
    csvColumns() {
      return {
        'Name': r => r.name,
        'Email': r => r.email,
        'Phone': r => r.phone,
        'District': r => r.district,
        'Orders': r => r.orders_count,
        'Total spent': r => r.total_spent || 0,
        'Last order': r => this.formatDay(r.last_order_at),
        'RTO count': r => r.rto_count,
        'Status': r => this.statuses[r.status].label,
        'Joined': r => this.formatDay(r.created_at),
      };
    },
  },
  mounted() {
    this.fetchCustomers();
  },
  methods: {
    async fetchCustomers(page = 1) {
      this.isLoading = true;
      try {
        const response = await axios.get('/admin/customers', {
          params: { page, search: this.search },
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        this.customers = response.data.customers.data;
        this.pagination = response.data.customers;
      } catch (error) {
        console.error("Failed to fetch customers", error);
      } finally {
        this.isLoading = false;
      }
    },
    handleSearch() {
      this.fetchCustomers(1);
    },
    goToPage(url) {
      if (!url) return;
      const page = new URL(url).searchParams.get('page');
      this.fetchCustomers(page);
    },
    async toggleReminders(customer) {
      const on = Boolean(customer.cart_reminders_off_at);
      const name = customer.name || 'this customer';
      if (!confirm(on ? `Turn cart reminders back on for ${name}? Only do this if they asked for it.` : `Stop all cart reminders to ${name}?`)) return;
      try {
        const { data } = await axios.put(`/admin/customers/${customer.id}/cart-reminders`, { on });
        customer.cart_reminders_off_at = data.cart_reminders_off_at;
      } catch (error) {
        alert('Cart reminders could not be changed. Please try again.');
      }
    },
    async toggleBlocked(customer) {
      const blocked = !customer.blocked_at;
      const name = customer.name || 'this customer';
      if (!confirm(blocked ? `Block ${name}? They will be signed out and cannot sign in or order on either site. Their current orders stay as they are.` : `Unblock ${name}? They will be able to sign in and order again.`)) return;
      try {
        await axios.put(`/admin/customers/${customer.id}/blocked`, { blocked });
        await this.fetchCustomers(this.pagination.current_page);
      } catch (error) {
        alert('The customer could not be updated. Please try again.');
      }
    },
    deleteCustomer(id) {
      if (confirm('Delete this customer\'s account? This cannot be undone. Their orders are kept for your records.')) {
        router.delete(`/admin/customers/${id}`, {
          preserveScroll: true,
          onSuccess: () => this.fetchCustomers()
        });
      }
    },
    formatDay(dateStr) {
      return dateStr ? new Date(dateStr).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) : '';
    },
    formatDate(dateStr) {
      if (!dateStr) return '';
      const date = new Date(dateStr);
      return date.toLocaleDateString('en-US', {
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
  <Head title="Manage Customers" />

  <div class="mb-6 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
    <div>
      <h1 class="text-2xl font-bold text-gray-800">Customers</h1>
      <p class="text-gray-500 text-sm mt-1">Everyone who has registered or placed an order</p>
    </div>
    
    <!-- Search Bar -->
    <div class="relative w-full sm:w-80 group">
      <input 
        v-model="search"
        @keyup.enter="handleSearch"
        type="text" 
        placeholder="Search by name, email or phone..." 
        class="w-full h-10 pl-10 pr-4 rounded-lg border border-gray-200 text-gray-800 outline-none focus:border-teal-500 focus:ring focus:ring-teal-200/50 transition-all text-sm"
      />
      <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400">
        <Search :size="16" />
      </div>
      <button @click="handleSearch" class="absolute right-2 top-1/2 -translate-y-1/2 bg-teal-600 hover:bg-teal-700 text-white px-2.5 py-1 rounded text-xs font-semibold transition">
        Go
      </button>
    </div>
  </div>

  <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col min-h-[500px]">
    <div class="flex-1 overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-gray-50/50 border-b border-gray-100">
            <th class="pl-5 pr-1 py-4 w-10"><BulkCheck v-model="picked" :all="customers.map(r => r.id)" /></th>
            <th class="px-3 py-4 font-semibold text-gray-600 text-sm whitespace-nowrap">Name</th>
            <th class="px-3 py-4 font-semibold text-gray-600 text-sm whitespace-nowrap">Phone</th>
            <th class="px-3 py-4 font-semibold text-gray-600 text-sm whitespace-nowrap">District</th>
            <th class="px-3 py-4 font-semibold text-gray-600 text-sm whitespace-nowrap text-right">Orders</th>
            <th class="px-3 py-4 font-semibold text-gray-600 text-sm whitespace-nowrap text-right">Total spent</th>
            <th class="px-3 py-4 font-semibold text-gray-600 text-sm whitespace-nowrap">Last order</th>
            <th class="px-3 py-4 font-semibold text-gray-600 text-sm whitespace-nowrap text-right">RTO count</th>
            <th class="px-3 py-4 font-semibold text-gray-600 text-sm whitespace-nowrap">Status</th>
            <th class="px-3 py-4 font-semibold text-gray-600 text-sm whitespace-nowrap" title="Cart reminders">Reminders</th>
            <th class="px-3 py-4 font-semibold text-gray-600 text-sm whitespace-nowrap">Joined</th>
            <th class="px-3 py-4 font-semibold text-gray-600 text-sm whitespace-nowrap text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="12" class="p-8 text-center text-gray-400">Loading customers...</td>
          </tr>
          <tr v-else-if="customers.length === 0">
            <td colspan="12" class="p-12 text-center text-gray-400">
              <Users :size="48" class="mx-auto text-gray-300 mb-2" />
              <p>No customers found.</p>
            </td>
          </tr>
          <tr v-else v-for="customer in customers" :key="customer.id" class="border-b border-gray-50 hover:bg-gray-50/50 transition">
            <td class="pl-5 pr-1 py-4" @click.stop><BulkCheck v-model="picked" :id="customer.id" /></td>
            <td class="px-3 py-4 font-medium text-gray-800">
              <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-teal-50 text-teal-700 flex items-center justify-center font-bold text-sm">
                  {{ customer.name ? customer.name[0].toUpperCase() : 'U' }}
                </div>
                <div>
                  <div>{{ customer.name || 'User' }}</div>
                  <div v-if="customer.email" class="text-xs font-normal text-gray-500">{{ customer.email }}</div>
                  <div v-else-if="!customer.has_account" class="text-xs font-normal text-gray-500" title="Has ordered without signing in">No account</div>
                </div>
              </div>
            </td>
            <td class="px-3 py-4 text-gray-600 text-sm whitespace-nowrap">{{ customer.phone || '—' }}</td>
            <td class="px-3 py-4 text-gray-600 text-sm">{{ customer.district || '—' }}</td>
            <td class="px-3 py-4 text-gray-800 text-sm text-right tabular-nums">{{ customer.orders_count }}</td>
            <td class="px-3 py-4 text-gray-800 text-sm text-right tabular-nums whitespace-nowrap">৳{{ Math.round(customer.total_spent || 0).toLocaleString() }}</td>
            <td class="px-3 py-4 text-gray-600 text-sm whitespace-nowrap" :title="formatDate(customer.last_order_at)">{{ formatDay(customer.last_order_at) || '—' }}</td>
            <td class="px-3 py-4 text-sm text-right tabular-nums" :class="customer.rto_count ? 'text-red-600 font-semibold' : 'text-gray-400'">{{ customer.rto_count }}</td>
            <td class="px-3 py-4">
              <span class="px-2 py-0.5 rounded-full text-xs font-semibold" :class="statuses[customer.status].class" :title="customer.blocked_at ? `Blocked since ${formatDate(customer.blocked_at)}. Cannot sign in or order.` : statuses[customer.status].hint">{{ statuses[customer.status].label }}</span>
            </td>
            <td class="px-3 py-4">
              <button type="button" role="switch" :aria-checked="!customer.cart_reminders_off_at" :aria-label="`Cart reminders for ${customer.name || 'this customer'}`" @click="toggleReminders(customer)"
                class="inline-flex items-center gap-2 text-xs text-gray-600" :title="customer.cart_reminders_off_at ? `Off since ${formatDate(customer.cart_reminders_off_at)}` : 'Reminders allowed'">
                <span class="relative w-9 h-5 rounded-full transition" :class="customer.cart_reminders_off_at ? 'bg-gray-300' : 'bg-teal-600'">
                  <span class="absolute top-0.5 left-0.5 w-4 h-4 rounded-full bg-white shadow transition-transform" :class="{ 'translate-x-4': !customer.cart_reminders_off_at }"></span>
                </span>
                {{ customer.cart_reminders_off_at ? 'Off' : 'On' }}
              </button>
            </td>
            <td class="px-3 py-4 text-gray-500 text-xs whitespace-nowrap" :title="formatDate(customer.created_at)">{{ formatDay(customer.created_at) }}</td>
            <td class="px-3 py-4 text-right">
              <div class="flex items-center justify-end gap-1">
                <button @click="toggleBlocked(customer)" class="p-1.5 rounded-lg transition" :class="customer.blocked_at ? 'text-teal-700 hover:bg-teal-50' : 'text-gray-500 hover:bg-gray-100'"
                  :title="customer.blocked_at ? 'Unblock customer' : 'Block customer'" :aria-label="`${customer.blocked_at ? 'Unblock' : 'Block'} ${customer.name || 'this customer'}`">
                  <component :is="customer.blocked_at ? 'UserCheck' : 'Ban'" :size="18" />
                </button>
                <button @click="deleteCustomer(customer.id)" class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg transition" title="Delete Customer">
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

  <BulkBar v-model="picked" :rows="customers" url="/admin/customers/bulk" :actions="bulkActions" :csv="csvColumns" csv-name="customers" :pagination="pagination" @done="fetchCustomers" />
</template>
