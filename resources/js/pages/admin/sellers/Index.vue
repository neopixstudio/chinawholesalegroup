<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { Plus, Search, Edit2, Trash2, ChevronLeft, ChevronRight, Store, Star } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';
import ImageInput from '@/components/admin/media/ImageInput.vue';

export default {
  layout: AdminLayout,
  components: { BulkBar, BulkCheck, Head, Plus, Search, Edit2, Trash2, ChevronLeft, ChevronRight, Store, Star, ImageInput },
  data() {
    return {
      picked: [],
      sellers: [],
      pagination: {},
      search: '',
      isLoading: true,
      showModal: false,
      editMode: false,
      selectedId: null,
      form: useForm({
        name: '',
        email: '',
        password: '',
        store_name: '',
        store_logo: '',
        rating_product: 4.5,
        rating_level: 4.5,
        rating_service: 4.0,
        rating_delivery: 3.5,
        description: '',
        commission_rate: '',
        is_active: true
      })
    };
  },
  computed: {
    bulkActions() {
      return [
        { name: 'activate', label: 'Activate' },
        { name: 'deactivate', label: 'Deactivate', confirm: 'They will not be able to use the seller panel.' },
        { name: 'delete', label: 'Delete', danger: true, confirm: 'Delete the selected sellers? This will clear association with their products.' },
      ];
    },
    csvColumns() {
      return {
        'Store': r => r.store_name,
        'Name': r => r.name,
        'Email': r => r.email,
        'Phone': r => r.phone,
        'Commission %': r => r.commission_rate,
        'Active': r => (r.is_active ? 'Yes' : 'No'),
      };
    },
  },
  mounted() {
    this.fetchSellers();
  },
  methods: {
    async fetchSellers(page = 1) {
      this.isLoading = true;
      try {
        const response = await axios.get('/admin/sellers', {
          params: { page, search: this.search },
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        this.sellers = response.data.sellers.data;
        this.pagination = response.data.sellers;
      } catch (error) {
        console.error("Failed to fetch sellers", error);
      } finally {
        this.isLoading = false;
      }
    },
    handleSearch() {
      this.fetchSellers(1);
    },
    goToPage(url) {
      if (!url) return;
      const page = new URL(url).searchParams.get('page');
      this.fetchSellers(page);
    },
    openCreateModal() {
      this.editMode = false;
      this.selectedId = null;
      this.form.reset();
      this.form.clearErrors();
      this.form.rating_product = 4.5;
      this.form.rating_level = 4.5;
      this.form.rating_service = 4.0;
      this.form.rating_delivery = 3.5;
      this.showModal = true;
    },
    openEditModal(seller) {
      this.editMode = true;
      this.selectedId = seller.id;
      this.form.clearErrors();
      this.form.name = seller.name;
      this.form.email = seller.email;
      this.form.password = '';
      this.form.store_name = seller.store_name;
      this.form.store_logo = seller.store_logo || '';
      this.form.rating_product = seller.rating_product;
      this.form.rating_level = seller.rating_level;
      this.form.rating_service = seller.rating_service;
      this.form.rating_delivery = seller.rating_delivery;
      this.form.description = seller.description || '';
      this.form.commission_rate = seller.commission_rate ?? '';
      this.form.is_active = seller.is_active !== false;
      this.showModal = true;
    },
    submitForm() {
      if (this.editMode) {
        this.form.put(`/admin/sellers/${this.selectedId}`, {
          preserveScroll: true,
          onSuccess: () => {
            this.showModal = false;
            this.fetchSellers(this.pagination.current_page);
          }
        });
      } else {
        this.form.post('/admin/sellers', {
          preserveScroll: true,
          onSuccess: () => {
            this.showModal = false;
            this.fetchSellers(1);
          }
        });
      }
    },
    deleteSeller(id) {
      if (confirm('Are you sure you want to delete this seller? This will clear association with their products.')) {
        router.delete(`/admin/sellers/${id}`, {
          preserveScroll: true,
          onSuccess: () => this.fetchSellers(this.pagination.current_page)
        });
      }
    }
  }
}
</script>

<template>
  <Head title="Seller Accounts Management" />

  <div class="mb-6 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
    <div>
      <h1 class="text-2xl font-bold text-gray-800">Sellers</h1>
      <p class="text-gray-500 text-sm mt-1">Manage authenticable seller profiles and store scores</p>
    </div>
    
    <!-- Actions and Search -->
    <div class="flex flex-wrap items-center gap-3">
      <!-- Search Box -->
      <div class="relative w-64 group">
        <input 
          v-model="search"
          @keyup.enter="handleSearch"
          type="text" 
          placeholder="Search by name, store, email..." 
          class="w-full h-10 pl-10 pr-4 rounded-lg border border-gray-200 text-gray-800 outline-none focus:border-teal-500 focus:ring focus:ring-teal-200/50 transition-all text-sm"
        />
        <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400">
          <Search :size="16" />
        </div>
      </div>
      
      <button @click="openCreateModal" class="h-10 px-4 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-lg shadow transition flex items-center gap-1.5 text-sm cursor-pointer">
        <Plus :size="16" /> Add Seller
      </button>
    </div>
  </div>

  <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col min-h-[500px]">
    <div class="flex-1 overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-gray-50/50 border-b border-gray-100">
            <th class="pl-5 pr-1 py-4 w-10"><BulkCheck v-model="picked" :all="sellers.map(r => r.id)" /></th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm w-64">Store Profile</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Account</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Product score (internal)</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Level</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Service</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Delivery</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="8" class="p-8 text-center text-gray-400">Loading sellers...</td>
          </tr>
          <tr v-else-if="sellers.length === 0">
            <td colspan="8" class="p-12 text-center text-gray-400">
              <Store :size="48" class="mx-auto text-gray-300 mb-2" />
              <p>No seller records found.</p>
            </td>
          </tr>
          <tr v-else v-for="seller in sellers" :key="seller.id" class="border-b border-gray-50 hover:bg-gray-50/50 transition">
            <td class="pl-5 pr-1 py-4" @click.stop><BulkCheck v-model="picked" :id="seller.id" /></td>
            <td class="px-5 py-4 flex items-center gap-3">
              <img :src="seller.store_logo || 'https://placehold.co/40x40?text=Store'" class="w-10 h-10 rounded object-cover border bg-teal-50 flex-shrink-0" />
              <div class="min-w-0">
                <div class="font-bold text-gray-900 text-sm truncate">{{ seller.store_name }}</div>
                <div class="text-xs text-gray-500 truncate">{{ seller.description || 'No description' }}</div>
              </div>
            </td>
            <td class="px-5 py-4">
              <div class="font-semibold text-gray-800 text-sm">{{ seller.name }}</div>
              <div class="text-xs text-gray-500">{{ seller.email }}</div>
            </td>
            <td class="px-5 py-4">
              <div class="flex items-center gap-1 font-semibold text-gray-800 text-sm">
                <Star :size="12" class="text-teal-600" fill="currentColor" />
                <span>{{ seller.rating_product }}</span>
              </div>
            </td>
            <td class="px-5 py-4 font-semibold text-gray-800 text-sm">{{ seller.rating_level }}</td>
            <td class="px-5 py-4 font-semibold text-gray-800 text-sm">{{ seller.rating_service }}</td>
            <td class="px-5 py-4 font-semibold text-gray-800 text-sm">{{ seller.rating_delivery }}</td>
            <td class="px-5 py-4 text-right">
              <div class="flex items-center justify-end gap-2">
                <button @click="openEditModal(seller)" class="p-1.5 text-teal-600 hover:bg-teal-50 rounded-lg transition" title="Edit Seller">
                  <Edit2 :size="16" />
                </button>
                <button @click="deleteSeller(seller.id)" class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg transition" title="Delete Seller">
                  <Trash2 :size="16" />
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

  <!-- Form Modal -->
  <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl overflow-hidden flex flex-col max-h-[95vh]">
      <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
        <h3 class="text-lg font-bold text-gray-800">{{ editMode ? 'Edit Seller Account' : 'Add Seller Account' }}</h3>
        <button @click="showModal = false" class="text-gray-400 hover:text-gray-600 p-1 text-lg leading-none">✕</button>
      </div>

      <form @submit.prevent="submitForm" class="flex-1 overflow-y-auto p-6 space-y-6">
        <!-- Account Info -->
        <div>
          <h4 class="text-xs font-bold text-teal-600 uppercase tracking-wider mb-3">1. Account Authentication Credentials</h4>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Seller Name</label>
              <input v-model="form.name" type="text" required class="w-full h-10 rounded-lg border border-gray-200 text-sm focus:border-teal-500" placeholder="Seller Name" />
              <p v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</p>
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Email Address</label>
              <input v-model="form.email" type="email" required class="w-full h-10 rounded-lg border border-gray-200 text-sm focus:border-teal-500" placeholder="seller@example.com" />
              <p v-if="form.errors.email" class="text-red-500 text-xs mt-1">{{ form.errors.email }}</p>
            </div>
            <div class="md:col-span-2">
              <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Password {{ editMode ? '(Leave blank to keep current)' : '' }}</label>
              <input v-model="form.password" type="password" :required="!editMode" class="w-full h-10 rounded-lg border border-gray-200 text-sm focus:border-teal-500" placeholder="••••••••" />
              <p v-if="form.errors.password" class="text-red-500 text-xs mt-1">{{ form.errors.password }}</p>
            </div>
          </div>
        </div>

        <!-- Store Info -->
        <div>
          <h4 class="text-xs font-bold text-teal-600 uppercase tracking-wider mb-3">2. Store Profile details</h4>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Store Name</label>
              <input v-model="form.store_name" type="text" required class="w-full h-10 rounded-lg border border-gray-200 text-sm focus:border-teal-500" placeholder="E.g., Global Import Hub" />
              <p v-if="form.errors.store_name" class="text-red-500 text-xs mt-1">{{ form.errors.store_name }}</p>
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Store Logo</label>
              <ImageInput v-model="form.store_logo" value-as="url" title="Choose a store logo" preview-class="h-20 w-20" />
              <p v-if="form.errors.store_logo" class="text-red-500 text-xs mt-1">{{ form.errors.store_logo }}</p>
            </div>
            <div class="md:col-span-2">
              <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Store Description</label>
              <textarea v-model="form.description" rows="2" class="w-full rounded-lg border border-gray-200 text-sm focus:border-teal-500" placeholder="Brief description of the store offerings..."></textarea>
              <p v-if="form.errors.description" class="text-red-500 text-xs mt-1">{{ form.errors.description }}</p>
            </div>
          </div>
        </div>

        <!-- Ratings Info -->
        <div>
          <h4 class="text-xs font-bold text-teal-600 uppercase tracking-wider mb-3">3. Internal performance scores (0.00 to 5.00)</h4>
          <p class="text-xs text-gray-500 mb-3">For your team only, never shown to customers. The public store rating is calculated automatically from verified customer reviews of this store's products.</p>
          <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Product Score</label>
              <input v-model="form.rating_product" type="number" step="0.1" min="0" max="5" class="w-full h-10 rounded-lg border border-gray-200 text-sm focus:border-teal-500 text-center" />
              <p v-if="form.errors.rating_product" class="text-red-500 text-xs mt-1">{{ form.errors.rating_product }}</p>
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Level Score</label>
              <input v-model="form.rating_level" type="number" step="0.1" min="0" max="5" class="w-full h-10 rounded-lg border border-gray-200 text-sm focus:border-teal-500 text-center" />
              <p v-if="form.errors.rating_level" class="text-red-500 text-xs mt-1">{{ form.errors.rating_level }}</p>
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Service Score</label>
              <input v-model="form.rating_service" type="number" step="0.1" min="0" max="5" class="w-full h-10 rounded-lg border border-gray-200 text-sm focus:border-teal-500 text-center" />
              <p v-if="form.errors.rating_service" class="text-red-500 text-xs mt-1">{{ form.errors.rating_service }}</p>
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Delivery Score</label>
              <input v-model="form.rating_delivery" type="number" step="0.1" min="0" max="5" class="w-full h-10 rounded-lg border border-gray-200 text-sm focus:border-teal-500 text-center" />
              <p v-if="form.errors.rating_delivery" class="text-red-500 text-xs mt-1">{{ form.errors.rating_delivery }}</p>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4 mt-4">
            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase mb-1.5">Commission rate (%)</label>
              <input v-model="form.commission_rate" type="number" step="0.01" min="0" max="100" placeholder="Default" class="w-full h-10 rounded-lg border border-gray-200 text-sm focus:border-teal-500 px-3" />
              <p class="text-gray-400 text-xs mt-1">Leave empty to use the marketplace default.</p>
              <p v-if="form.errors.commission_rate" class="text-red-500 text-xs mt-1">{{ form.errors.commission_rate }}</p>
            </div>
            <label class="flex items-center gap-2 text-sm font-medium text-gray-700 mt-6">
              <input v-model="form.is_active" type="checkbox" class="rounded border-gray-300 text-teal-600" />
              Can sign in to the seller panel
            </label>
          </div>
        </div>
      </form>

      <div class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex justify-end gap-3">
        <button type="button" @click="showModal = false" class="px-4 py-2 text-gray-700 font-medium hover:bg-gray-200 rounded-lg transition text-sm">Cancel</button>
        <button type="button" @click="submitForm" :disabled="form.processing" class="px-6 py-2 bg-teal-600 text-white font-medium hover:bg-teal-700 rounded-lg shadow-sm transition disabled:opacity-50 text-sm">
          {{ editMode ? 'Save Changes' : 'Create Account' }}
        </button>
      </div>
    </div>
  </div>

  <BulkBar v-model="picked" :rows="sellers" url="/admin/sellers/bulk" :actions="bulkActions" :csv="csvColumns" csv-name="sellers" :pagination="pagination" @done="fetchSellers" />
</template>
