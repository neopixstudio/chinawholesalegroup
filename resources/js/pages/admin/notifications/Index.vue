<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, useForm, router, Link } from '@inertiajs/vue3';
import { Plus, Search, Trash2, ChevronLeft, ChevronRight, Bell, Tag, Package, AlertCircle, Info, ArrowRight, ShieldAlert, Send } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';

export default {
  layout: AdminLayout,
  components: { BulkBar, BulkCheck, Head, Plus, Search, Trash2, ChevronLeft, ChevronRight, Bell, Tag, Package, AlertCircle, Info, ArrowRight, ShieldAlert, Send, Link },
  props: {
    users: {
      type: Array,
      default: () => []
    },
    initialAdminAlerts: {
      type: Array,
      default: () => []
    }
  },
  data() {
    return {
      picked: [],
      activeTab: 'admin_alerts', // 'admin_alerts' | 'broadcasts'
      adminAlerts: this.initialAdminAlerts || [],
      notifications: [],
      pagination: {},
      search: '',
      isLoading: false,
      showModal: false,
      themePreset: 'teal',
      form: useForm({
        user_id: '', // Empty means broadcast to all
        title: '',
        message: '',
        icon: 'Bell',
        color: 'text-teal-600',
        bg: 'bg-teal-50'
      })
    };
  },
  computed: {
    bulkActions() {
      return [
        { name: 'delete', label: 'Delete', danger: true, confirm: 'They will be removed from the inboxes of the users who received them.' },
      ];
    },
    csvColumns() {
      return {
        'Sent': r => this.formatDate(r.created_at),
        'Recipient': r => r.user?.name || 'All users',
        'Title': r => r.title,
        'Message': r => r.message,
      };
    },
  },
  mounted() {
    this.fetchNotifications();
  },
  watch: {
    themePreset(val) {
      const presets = {
        teal: { text: 'text-teal-600', bg: 'bg-teal-50' },
        green: { text: 'text-green-600', bg: 'bg-green-50' },
        blue: { text: 'text-blue-600', bg: 'bg-blue-50' },
        pink: { text: 'text-pink-600', bg: 'bg-pink-50' },
        orange: { text: 'text-orange-600', bg: 'bg-orange-50' }
      };
      const p = presets[val] || presets.teal;
      this.form.color = p.text;
      this.form.bg = p.bg;
    }
  },
  methods: {
    async fetchNotifications(page = 1) {
      this.isLoading = true;
      try {
        const response = await axios.get('/admin/notifications', {
          params: { page, search: this.search },
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        this.notifications = response.data.notifications.data;
        this.pagination = response.data.notifications;
        if (response.data.adminAlerts) {
          this.adminAlerts = response.data.adminAlerts;
        }
      } catch (error) {
        console.error("Failed to fetch notifications", error);
      } finally {
        this.isLoading = false;
      }
    },
    handleSearch() {
      this.fetchNotifications(1);
    },
    goToPage(url) {
      if (!url) return;
      const page = new URL(url).searchParams.get('page');
      this.fetchNotifications(page);
    },
    openCreateModal() {
      this.form.reset();
      this.form.clearErrors();
      this.themePreset = 'teal';
      this.showModal = true;
    },
    submitForm() {
      this.form.post('/admin/notifications', {
        preserveScroll: true,
        onSuccess: () => {
          this.showModal = false;
          this.fetchNotifications(1);
        }
      });
    },
    deleteNotification(id) {
      if (confirm('Are you sure you want to delete this broadcast? It will be removed from all users inboxes.')) {
        router.delete(`/admin/notifications/${id}`, {
          preserveScroll: true,
          onSuccess: () => this.fetchNotifications(this.pagination.current_page)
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

<template>
  <Head title="Admin Notifications & Alerts Panel" />

  <div class="mb-6 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
    <div>
      <h1 class="text-2xl font-bold text-gray-800">Notifications & Alerts</h1>
      <p class="text-gray-500 text-sm mt-1">Manage admin system activity alerts and broadcast push notifications to customers</p>
    </div>
    
    <!-- Actions and Search (visible on broadcasts tab) -->
    <div v-if="activeTab === 'broadcasts'" class="flex flex-wrap items-center gap-3">
      <!-- Search Box -->
      <div class="relative w-64 group">
        <input 
          v-model="search"
          @keyup.enter="handleSearch"
          type="text" 
          placeholder="Search broadcasts..." 
          class="w-full h-10 pl-10 pr-4 rounded-lg border border-gray-200 text-gray-800 outline-none focus:border-teal-500 focus:ring focus:ring-teal-200/50 transition-all text-sm"
        />
        <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400">
          <Search :size="16" />
        </div>
      </div>
      
      <button @click="openCreateModal" class="h-10 px-4 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-lg shadow transition flex items-center gap-1.5 text-sm cursor-pointer">
        <Plus :size="16" /> Send Broadcast
      </button>
    </div>
  </div>

  <!-- Navigation Tabs -->
  <div class="flex items-center gap-2 border-b border-gray-200 pb-2 mb-6">
    <button
      type="button"
      @click="activeTab = 'admin_alerts'"
      class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition cursor-pointer"
      :class="activeTab === 'admin_alerts' ? 'bg-teal-600 text-white shadow-sm' : 'bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 shadow-2xs'"
    >
      <ShieldAlert :size="16" />
      <span>Admin System Alerts</span>
      <span
        v-if="adminAlerts.length > 0"
        class="text-[10px] px-1.5 py-0.5 rounded-full font-mono font-bold"
        :class="activeTab === 'admin_alerts' ? 'bg-teal-800 text-teal-100' : 'bg-amber-100 text-amber-800'"
      >
        {{ adminAlerts.length }}
      </span>
    </button>

    <button
      type="button"
      @click="activeTab = 'broadcasts'"
      class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition cursor-pointer"
      :class="activeTab === 'broadcasts' ? 'bg-teal-600 text-white shadow-sm' : 'bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 shadow-2xs'"
    >
      <Send :size="15" />
      <span>Customer Broadcasts (Outbox)</span>
      <span
        class="text-[10px] px-1.5 py-0.5 rounded-full font-mono font-bold"
        :class="activeTab === 'broadcasts' ? 'bg-teal-800 text-teal-100' : 'bg-gray-100 text-gray-600'"
      >
        {{ pagination.total || notifications.length }}
      </span>
    </button>
  </div>

  <!-- TAB 1: Admin System Alerts -->
  <div v-if="activeTab === 'admin_alerts'" class="space-y-3">
    <div v-if="adminAlerts.length === 0" class="bg-white rounded-2xl p-12 text-center border border-gray-100 shadow-sm">
      <div class="w-12 h-12 rounded-full bg-teal-50 text-teal-600 flex items-center justify-center mx-auto mb-3">
        <Bell :size="24" />
      </div>
      <h3 class="text-base font-bold text-gray-800">All Caught Up!</h3>
      <p class="text-xs text-gray-500 mt-1 max-w-sm mx-auto">No pending orders, stock alerts, or unread customer inquiries require immediate admin attention.</p>
    </div>

    <div
      v-else
      v-for="alert in adminAlerts"
      :key="alert.id"
      class="bg-white rounded-xl p-4 sm:p-5 border border-gray-100 hover:border-gray-200 shadow-sm transition flex flex-col sm:flex-row sm:items-center justify-between gap-4"
    >
      <div class="flex items-start gap-3.5 min-w-0">
        <div :class="['w-10 h-10 rounded-xl flex items-center justify-center shrink-0 border border-white/50 shadow-2xs', alert.bg, alert.color]">
          <Package v-if="alert.icon === 'Package'" :size="18" />
          <AlertCircle v-else-if="alert.icon === 'AlertCircle'" :size="18" />
          <Bell v-else :size="18" />
        </div>
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <span
              class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider"
              :class="alert.category === 'Orders' ? 'bg-amber-100 text-amber-800' : (alert.category === 'Inventory' ? 'bg-red-100 text-red-800' : 'bg-teal-100 text-teal-800')"
            >
              {{ alert.category }}
            </span>
            <span class="text-sm font-bold text-gray-900">{{ alert.title }}</span>
          </div>
          <p class="text-xs text-gray-600 mt-1">{{ alert.message }}</p>
          <span class="text-[11px] text-gray-400 mt-1 inline-block">{{ formatDate(alert.created_at) }}</span>
        </div>
      </div>

      <div class="shrink-0 self-end sm:self-center">
        <Link
          :href="alert.link"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-teal-50 hover:bg-teal-100 text-teal-700 text-xs font-semibold border border-teal-200 transition"
        >
          <span>{{ alert.link_text }}</span>
          <ArrowRight :size="13" />
        </Link>
      </div>
    </div>
  </div>

  <!-- TAB 2: Customer Broadcasts / Outbox -->
  <div v-else class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col min-h-[500px]">
    <div class="flex-1 overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-gray-50/50 border-b border-gray-100">
            <th class="pl-5 pr-1 py-4 w-10"><BulkCheck v-model="picked" :all="notifications.map(r => r.id)" /></th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm w-16">Icon</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm w-48">Recipient</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Alert Title &amp; Details</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm w-44">Sent Date</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="6" class="p-8 text-center text-gray-400">Loading broadcasts history...</td>
          </tr>
          <tr v-else-if="notifications.length === 0">
            <td colspan="6" class="p-12 text-center text-gray-400">
              <Bell :size="48" class="mx-auto text-gray-300 mb-2" />
              <p>No customer broadcast history found.</p>
              <button @click="openCreateModal" class="mt-3 text-xs text-teal-600 font-semibold hover:underline">Send your first broadcast</button>
            </td>
          </tr>
          <tr v-else v-for="notif in notifications" :key="notif.id" class="border-b border-gray-50 hover:bg-gray-50/50 transition">
            <td class="pl-5 pr-1 py-4" @click.stop><BulkCheck v-model="picked" :id="notif.id" /></td>
            <td class="px-5 py-4">
              <div :class="['w-9 h-9 rounded-full flex items-center justify-center border border-white/50 shadow-sm', notif.bg, notif.color]">
                <Package v-if="notif.icon === 'Package'" :size="16" />
                <Tag v-else-if="notif.icon === 'Tag'" :size="16" />
                <AlertCircle v-else-if="notif.icon === 'AlertCircle'" :size="16" />
                <Info v-else-if="notif.icon === 'Info'" :size="16" />
                <Bell v-else :size="16" />
              </div>
            </td>
            <td class="px-5 py-4">
              <span v-if="!notif.user" class="px-2 py-0.5 rounded bg-teal-50 text-teal-700 font-bold border border-teal-100 text-[10px]">
                BROADCAST (ALL USERS)
              </span>
              <div v-else class="min-w-0">
                <div class="font-bold text-gray-900 text-xs truncate max-w-[150px]">{{ notif.user.name }}</div>
                <div class="text-[10px] text-gray-500 truncate max-w-[150px]">{{ notif.user.email }}</div>
              </div>
            </td>
            <td class="px-5 py-4">
              <div class="font-bold text-gray-800 text-sm">{{ notif.title }}</div>
              <div class="text-xs text-gray-500 mt-0.5 line-clamp-1 max-w-lg">{{ notif.message }}</div>
            </td>
            <td class="px-5 py-4 text-xs text-gray-400">
              {{ formatDate(notif.created_at) }}
            </td>
            <td class="px-5 py-4 text-right">
              <button @click="deleteNotification(notif.id)" class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg transition cursor-pointer" title="Delete Broadcast">
                <Trash2 :size="16" />
              </button>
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

  <!-- Create Modal -->
  <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-xl overflow-hidden flex flex-col max-h-[90vh]">
      <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
        <h3 class="text-lg font-bold text-gray-800">Dispatch Push Alert</h3>
        <button @click="showModal = false" class="text-gray-400 hover:text-gray-600 p-1 text-lg leading-none">✕</button>
      </div>

      <form @submit.prevent="submitForm" class="flex-1 overflow-y-auto p-6 space-y-5">
        <!-- Target Recipient -->
        <div>
          <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Target Recipient</label>
          <select v-model="form.user_id" class="w-full h-10 border-gray-200 rounded-lg text-sm focus:border-teal-500">
            <option value="">Broadcast to All Customers</option>
            <option v-for="user in users" :key="user.id" :value="user.id">
              {{ user.name }} ({{ user.email }})
            </option>
          </select>
          <p class="text-[10px] text-gray-400 mt-1">If blank, it is dispatched to all logged-in/guest platform viewers.</p>
        </div>

        <!-- Alert Title -->
        <div>
          <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Alert Title</label>
          <input v-model="form.title" type="text" required class="w-full h-10 rounded-lg border border-gray-200 text-sm focus:border-teal-500" placeholder="E.g., System Maintenance Schedule" />
          <p v-if="form.errors.title" class="text-red-500 text-xs mt-1">{{ form.errors.title }}</p>
        </div>

        <!-- Message Body -->
        <div>
          <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Message Details</label>
          <textarea v-model="form.message" rows="3" required class="w-full rounded-lg border border-gray-200 text-sm focus:border-teal-500" placeholder="Details of the push notification..."></textarea>
          <p v-if="form.errors.message" class="text-red-500 text-xs mt-1">{{ form.errors.message }}</p>
        </div>

        <!-- Styling & Icon configuration -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Icon Style</label>
            <select v-model="form.icon" class="w-full h-10 border-gray-200 rounded-lg text-sm focus:border-teal-500">
              <option value="Bell">Bell (General)</option>
              <option value="Package">Package (Orders)</option>
              <option value="Tag">Tag (Promos/Coupons)</option>
              <option value="AlertCircle">Alert (Security)</option>
              <option value="Info">Info (Updates)</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Theme Palette</label>
            <select v-model="themePreset" class="w-full h-10 border-gray-200 rounded-lg text-sm focus:border-teal-500">
              <option value="teal">Teal (Primary)</option>
              <option value="green">Green (Success)</option>
              <option value="blue">Blue (Info)</option>
              <option value="pink">Pink (Sale/Promo)</option>
              <option value="orange">Orange (Warning)</option>
            </select>
          </div>
        </div>
      </form>

      <div class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex justify-end gap-3">
        <button type="button" @click="showModal = false" class="px-4 py-2 text-gray-700 font-medium hover:bg-gray-200 rounded-lg transition text-sm">Cancel</button>
        <button type="button" @click="submitForm" :disabled="form.processing" class="px-6 py-2 bg-teal-600 text-white font-medium hover:bg-teal-700 rounded-lg shadow-sm transition disabled:opacity-50 text-sm">
          Dispatch Alert
        </button>
      </div>
    </div>
  </div>

  <BulkBar v-if="activeTab === 'broadcasts'" v-model="picked" :rows="notifications" url="/admin/notifications/bulk" :actions="bulkActions" :csv="csvColumns" csv-name="notifications" :pagination="pagination" @done="fetchNotifications" />
</template>
