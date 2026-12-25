<script>
import { Head, Link } from '@inertiajs/vue3';
import { Package, Plus, Search, Edit, Trash2, Upload, Download, X, FileSpreadsheet, Loader2, AlertTriangle, RotateCw, CloudDownload, Undo2, ExternalLink, Copy } from '@lucide/vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';

const blankFilters = () => ({ search: '', category_id: '', sub_category_id: '', status: '', stock: '', brand_id: '', tag_id: '', price_min: '', price_max: '' });

export default {
  layout: AdminLayout,
  components: {
    BulkBar, BulkCheck, Head, Link,
    Package, Plus, Search, Edit, Trash2, Upload, Download, X, FileSpreadsheet, Loader2, AlertTriangle, RotateCw, CloudDownload, Undo2, ExternalLink, Copy
  },
  props: {
    trashDays: { type: Number, default: 30 },
    filterOptions: { type: Object, required: true },
  },
  data() {
    return {
      picked: [],
      products: { data: [] },
      isLoading: true,
      currentUrl: '/admin/products',
      trash: false,
      filters: blankFilters(),
      filterTimer: null,
      deletingSlug: null,
      restoringId: null,
      clearingTrash: false,
      duplicatingId: null,
      importOpen: false,
      importFile: null,
      importing: false,
      importResult: null, // { ok: bool, message: string, errors: [] }
      pollTimer: null,
      retrying: {},
      syncOpen: false,
      syncLoading: false,
      syncConfigured: false,
      syncCategories: [],
      syncCategoryId: '',
      syncIds: '',
      syncing: false,
      syncResult: null, // { ok, message, synced: [], errors: [] }
    }
  },
  computed: {
    bulkActions() {
      return this.trash ? [{ name: 'restore', label: 'Restore' }] : [
        { name: 'activate', label: 'Activate', confirm: 'They will be visible in the store.' },
        { name: 'deactivate', label: 'Deactivate', confirm: 'They will be hidden from the store.' },
        { name: 'draft', label: 'Move to drafts', confirm: 'They will be hidden from the store.' },
        { name: 'trash', label: 'Move to Trash', danger: true, confirm: `They will be hidden from the store, and you can restore them for ${this.trashDays} days.` },
      ];
    },
    csvColumns() {
      return {
        'ID': r => r.id,
        'Product': r => r.title,
        'Category': r => r.category?.name,
        'Subcategory': r => r.sub_category?.name,
        'Price': r => r.base_price,
        'Stock': r => this.stockOf(r),
        'Status': r => (r.is_active ? 'Active' : r.is_draft ? 'Draft' : 'Inactive'),
      };
    },
    filtering() {
      return Object.values(this.filters).some(value => value !== '');
    },
    // Subcategories of the chosen category, or all of them under their category names.
    subCategoryGroups() {
      return this.filterOptions.categories.filter(c => c.sub_categories.length && (!this.filters.category_id || c.id === this.filters.category_id));
    },
  },
  mounted() {
    this.fetchProducts();
  },
  beforeUnmount() {
    clearTimeout(this.pollTimer);
    clearTimeout(this.filterTimer);
  },
  methods: {
    async fetchProducts(url = '/admin/products', silent = false) {
      this.currentUrl = url;
      if (!silent) this.isLoading = true;
      try {
        const response = await axios.get(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (url !== this.currentUrl) return; // a newer search has started
        this.products = response.data.products;
      } catch (error) {
        console.error("Failed to fetch products:", error);
      } finally {
        if (url === this.currentUrl) {
          this.isLoading = false;
          this.schedulePoll();
        }
      }
    },
    // While Google Drive images are downloading, refresh quietly so thumbnails/status update.
    schedulePoll() {
      clearTimeout(this.pollTimer);
      const busy = (this.products.data || []).some((p) => this.imageBusy(p));
      if (busy) {
        this.pollTimer = setTimeout(() => this.fetchProducts(this.currentUrl, true), 10000);
      }
    },
    imageStatus(product) {
      return product.latest_image_import?.status || null;
    },
    imageBusy(product) {
      return ['pending', 'processing'].includes(this.imageStatus(product));
    },
    thumb(product) {
      return product.images?.[0]?.image_url || null;
    },
    async retryImages(product) {
      this.retrying = { ...this.retrying, [product.id]: true };
      try {
        await axios.post(`/admin/products/${product.slug}/retry-images`, {}, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        await this.fetchProducts(this.currentUrl, true);
      } catch (e) {
        alert(e.response?.data?.message || 'Could not restart the image download.');
      } finally {
        this.retrying = { ...this.retrying, [product.id]: false };
      }
    },
    async openSync() {
      this.syncOpen = true;
      this.syncResult = null;
      this.syncLoading = true;
      try {
        const { data } = await axios.get('/admin/products/1688/options', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        this.syncConfigured = !!data.configured;
        this.syncCategories = data.categories || [];
        if (!this.syncCategoryId && this.syncCategories.length) this.syncCategoryId = this.syncCategories[0].id;
      } catch (e) {
        this.syncResult = { ok: false, message: 'Could not load the sync settings.', synced: [], errors: [] };
      } finally {
        this.syncLoading = false;
      }
    },
    closeSync() {
      if (this.syncing) return;
      this.syncOpen = false;
    },
    async submitSync() {
      if (!this.syncIds.trim() || !this.syncCategoryId) return;
      this.syncing = true;
      this.syncResult = null;
      try {
        const { data } = await axios.post('/admin/products/1688/sync', {
          ids: this.syncIds,
          category_id: this.syncCategoryId,
        }, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        this.syncResult = { ok: true, message: data.message, synced: data.synced || [], errors: data.errors || [] };
        this.showTrash(false);
      } catch (error) {
        const res = error.response?.data || {};
        let errors = res.errors && !Array.isArray(res.errors) ? Object.values(res.errors).flat() : (res.errors || []);
        this.syncResult = {
          ok: false,
          message: res.message || errors[0] || 'Sync failed.',
          synced: res.synced || [],
          errors,
        };
      } finally {
        this.syncing = false;
      }
    },
    openImport() {
      this.importOpen = true;
      this.importFile = null;
      this.importResult = null;
    },
    closeImport() {
      if (this.importing) return;
      this.importOpen = false;
    },
    onImportFile(e) {
      this.importFile = e.target.files[0] || null;
      this.importResult = null;
    },
    async submitImport() {
      if (!this.importFile) return;
      this.importing = true;
      this.importResult = null;
      const data = new FormData();
      data.append('file', this.importFile);
      try {
        const { data: res } = await axios.post('/admin/products/import', data, {
          headers: { 'Content-Type': 'multipart/form-data', 'X-Requested-With': 'XMLHttpRequest' },
        });
        this.importResult = { ok: true, message: res.message, errors: [] };
        this.importFile = null;
        if (this.$refs.importInput) this.$refs.importInput.value = '';
        this.showTrash(false);
      } catch (error) {
        const res = error.response?.data || {};
        let errors = res.errors || [];
        // Laravel validation format ({ file: [..] }) -> flat list
        if (!Array.isArray(errors)) {
          errors = Object.values(errors).flat().map((m) => ({ row: null, message: m }));
        }
        this.importResult = {
          ok: false,
          message: res.message || 'Import failed. Please check the file and try again.',
          errors,
        };
      } finally {
        this.importing = false;
      }
    },
    showTrash(trash) {
      this.trash = trash;
      this.filters = blankFilters();
      this.products = { data: [] };
      this.applyFilters();
    },
    applyFilters() {
      clearTimeout(this.filterTimer);
      const params = new URLSearchParams(this.trash ? { trash: 1 } : {});
      for (const [name, value] of Object.entries(this.filters)) {
        if (value !== '' && value !== null) params.set(name, value);
      }
      this.fetchProducts(params.size ? `/admin/products?${params}` : '/admin/products');
    },
    // Typed filters wait for a pause; selects apply at once.
    applyFiltersSoon() {
      clearTimeout(this.filterTimer);
      this.filterTimer = setTimeout(() => this.applyFilters(), 300);
    },
    onCategory() {
      this.filters.sub_category_id = '';
      this.applyFilters();
    },
    clearFilters() {
      this.filters = blankFilters();
      this.applyFilters();
    },
    stockOf(product) {
      return Number(product.variants_stock ?? product.stock);
    },
    // Reload after a row leaves the list, going back a page if this one is now empty.
    reloadAfterRemoval() {
      const onlyOneLeft = (this.products.data || []).length <= 1;
      const prev = this.products.prev_page_url;
      this.fetchProducts(onlyOneLeft && prev ? prev : this.currentUrl);
    },
    loadPage(page) {
      const url = new URL(this.currentUrl, window.location.origin);
      url.searchParams.set('page', page);
      this.fetchProducts(url.pathname + url.search);
    },
    trashNote(product) {
      if (product.has_orders) return 'Kept for order history';
      const days = Math.ceil((new Date(product.deleted_at).getTime() + this.trashDays * 86400000 - Date.now()) / 86400000);
      return days > 0 ? `Deleted forever in ${days} ${days === 1 ? 'day' : 'days'}` : 'Deleted forever today';
    },
    restoreProduct(product) {
      this.restoringId = product.id;
      this.$inertia.post(`/admin/products/${product.id}/restore`, {}, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => this.reloadAfterRemoval(),
        onError: () => alert('Could not restore this product. Please try again.'),
        onFinish: () => { this.restoringId = null; },
      });
    },
    /** Deletes in batches, so a full Trash takes several requests. */
    async clearTrash() {
      if (!confirm('Permanently delete everything in Trash, including photos? This cannot be undone.\n\nProducts that were ever ordered are kept for order history.')) return;
      this.clearingTrash = true;
      let deleted = 0;
      try {
        let data;
        do {
          ({ data } = await axios.post('/admin/products/clear-trash'));
          deleted += data.deleted;
        } while (data.remaining > 0 && data.deleted > 0);
        const kept = data.kept ? ` ${data.kept} kept for order history.` : '';
        this.$refs.bulkBar.notify(`${deleted} ${deleted === 1 ? 'product' : 'products'} permanently deleted.${kept}`, false);
      } catch {
        this.$refs.bulkBar.notify(`Could not finish clearing Trash (${deleted} deleted so far). Please try again.`, true);
      } finally {
        this.clearingTrash = false;
        if (this.trash) this.applyFilters();
      }
    },
    /** The server opens the new draft for editing. */
    duplicateProduct(product) {
      this.duplicatingId = product.id;
      this.$inertia.post(`/admin/products/${product.slug}/duplicate`, {}, {
        onError: () => alert('Could not duplicate this product. Please try again.'),
        onFinish: () => { this.duplicatingId = null; },
      });
    },
    deleteProduct(slug) {
      if (confirm(`Move this product to Trash? It will be hidden from the store, and you can restore it for ${this.trashDays} days.`)) {
        this.deletingSlug = slug;
        this.$inertia.delete(`/admin/products/${slug}`, {
          preserveScroll: true,
          // Inertia keeps this component mounted after a delete, so reload the
          // axios-loaded list ourselves.
          onSuccess: () => this.reloadAfterRemoval(),
          onError: () => alert('Could not delete this product. Please try again.'),
          onFinish: () => { this.deletingSlug = null; },
        });
      }
    }
  }
}
</script>

<template>
  <div>
    <Head title="Products" />
    
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
        <Package class="text-teal-600" />
        Products
      </h1>
      
      <div class="flex items-center gap-2">
      <button
        type="button"
        @click="openSync"
        class="bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition flex items-center gap-2"
      >
        <CloudDownload :size="16" />
        Sync 1688
      </button>
      <button
        type="button"
        @click="openImport"
        class="bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition flex items-center gap-2"
      >
        <Upload :size="16" />
        Import
      </button>
      <Link 
        href="/admin/products/create" 
        class="bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition flex items-center gap-2"
      >
        <Plus :size="16" />
        Add Product
      </Link>
      </div>
    </div>

    <!-- Stats/Filters Card -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 space-y-4">
      <div class="flex flex-col sm:flex-row justify-between gap-4">
      <div class="relative w-full sm:w-96">
        <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" :size="18" />
        <input 
          v-model="filters.search"
          @input="applyFiltersSoon"
          type="search" 
          placeholder="Search by name, SKU or 1688 ID..." 
          class="w-full pl-10 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
        >
      </div>
      <div class="flex flex-wrap items-center gap-3 self-start">
      <button v-if="trash" type="button" @click="clearTrash" :disabled="clearingTrash || isLoading || (!products.data.length && !filtering)"
        class="px-4 py-2 rounded-lg border border-red-200 text-sm font-medium text-red-600 hover:bg-red-50 transition flex items-center gap-1.5 disabled:opacity-40 disabled:pointer-events-none">
        <Loader2 v-if="clearingTrash" :size="14" class="animate-spin" /><Trash2 v-else :size="14" /> {{ clearingTrash ? 'Clearing…' : 'Clear Trash' }}
      </button>
      <div class="flex rounded-lg border border-gray-200 overflow-hidden text-sm font-medium">
        <button type="button" @click="showTrash(false)" class="px-4 py-2 transition" :class="!trash ? 'bg-teal-600 text-white' : 'text-gray-600 hover:bg-gray-50'">Products</button>
        <button type="button" @click="showTrash(true)" class="px-4 py-2 transition flex items-center gap-1.5" :class="trash ? 'bg-teal-600 text-white' : 'text-gray-600 hover:bg-gray-50'"><Trash2 :size="14" /> Trash</button>
      </div>
      </div>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <select v-model="filters.category_id" @change="onCategory" aria-label="Category" class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white max-w-[12rem]">
          <option value="">All categories</option>
          <option v-for="c in filterOptions.categories" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
        <select v-model="filters.sub_category_id" @change="applyFilters" aria-label="Subcategory" class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white max-w-[12rem]">
          <option value="">All subcategories</option>
          <optgroup v-for="c in subCategoryGroups" :key="c.id" :label="c.name">
            <option v-for="s in c.sub_categories" :key="s.id" :value="s.id">{{ s.name }}</option>
          </optgroup>
        </select>
        <select v-model="filters.status" @change="applyFilters" aria-label="Status" class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white max-w-[12rem]">
          <option value="">All statuses</option>
          <option v-for="(label, value) in filterOptions.statuses" :key="value" :value="value">{{ label }}</option>
        </select>
        <select v-model="filters.stock" @change="applyFilters" aria-label="Stock" class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white max-w-[12rem]">
          <option value="">Any stock</option>
          <option v-for="(label, value) in filterOptions.stock" :key="value" :value="value">{{ label }}</option>
        </select>
        <select v-model="filters.brand_id" @change="applyFilters" aria-label="Brand" class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white max-w-[12rem]">
          <option value="">All brands</option>
          <option v-for="b in filterOptions.brands" :key="b.id" :value="b.id">{{ b.name }}</option>
        </select>
        <select v-model="filters.tag_id" @change="applyFilters" aria-label="Tag" class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white max-w-[12rem]">
          <option value="">All tags</option>
          <option v-for="t in filterOptions.tags" :key="t.id" :value="t.id">{{ t.name }}</option>
        </select>
        <div class="flex items-center gap-2 text-sm text-gray-400">
          <input v-model="filters.price_min" @input="applyFiltersSoon" type="number" min="0" step="any" placeholder="Min ৳" aria-label="Lowest price" class="!w-24 h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white" />
          –
          <input v-model="filters.price_max" @input="applyFiltersSoon" type="number" min="0" step="any" placeholder="Max ৳" aria-label="Highest price" class="!w-24 h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white" />
        </div>
        <button v-if="filtering" type="button" @click="clearFilters" class="text-sm font-medium text-teal-600 hover:underline">Clear filters</button>
      </div>
    </div>

    <!-- Products Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-gray-50 border-b border-gray-100 text-gray-500 uppercase text-xs font-semibold">
            <tr>
              <th class="pl-6 pr-1 py-4 w-10"><BulkCheck v-model="picked" :all="products.data.map(r => r.id)" /></th>
              <th class="px-6 py-4">Product</th>
              <th class="px-6 py-4">Category</th>
              <th class="px-6 py-4">Price</th>
              <th class="px-6 py-4">Stock</th>
              <th class="px-6 py-4">Status</th>
              <th class="px-6 py-4 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-if="isLoading">
              <td colspan="7" class="px-6 py-8 text-center text-gray-400">
                <div class="animate-pulse flex flex-col items-center">
                  <div class="w-8 h-8 bg-gray-200 rounded-full mb-2"></div>
                  <div class="h-4 bg-gray-200 rounded w-32"></div>
                </div>
              </td>
            </tr>
            <tr v-else-if="products.data.length === 0">
              <td colspan="7" class="px-6 py-8 text-center text-gray-400">
                <Package class="mx-auto mb-2 opacity-50" :size="32" />
                {{ filtering ? 'No products match these filters.' : trash ? 'Trash is empty.' : 'No products found.' }}
              </td>
            </tr>
            <tr v-else v-for="product in products.data" :key="product.id" class="hover:bg-gray-50 transition">
              <td class="pl-6 pr-1 py-4" @click.stop><BulkCheck v-model="picked" :id="product.id" /></td>
              <td class="px-6 py-4">
                <div class="flex items-center gap-3">
                  <img v-if="thumb(product)" :src="thumb(product)" :alt="product.title" class="w-10 h-10 rounded object-cover bg-gray-100 shrink-0" loading="lazy" />
                  <div v-else class="w-10 h-10 rounded bg-gray-100 flex items-center justify-center shrink-0">
                    <Loader2 v-if="imageBusy(product)" class="text-teal-500 animate-spin" :size="18" />
                    <Package v-else class="text-gray-400" :size="20" />
                  </div>
                  <div class="min-w-0">
                    <div class="font-medium text-gray-800 line-clamp-1">{{ product.title }}</div>
                    <div v-if="trash" class="text-[11px] text-gray-500 mt-0.5">{{ trashNote(product) }}</div>
                    <div v-else-if="imageBusy(product)" class="text-[11px] text-teal-600 mt-0.5 flex items-center gap-1">
                      <Loader2 :size="11" class="animate-spin" /> Downloading images from Google Drive…
                    </div>
                    <div
                      v-else-if="['failed', 'partial'].includes(imageStatus(product))"
                      class="text-[11px] mt-0.5 flex items-center gap-1.5"
                      :class="imageStatus(product) === 'failed' ? 'text-red-600' : 'text-amber-600'"
                      :title="product.latest_image_import.error"
                    >
                      <AlertTriangle :size="11" class="shrink-0" />
                      <span class="truncate max-w-[260px]">
                        {{ imageStatus(product) === 'failed' ? 'Images failed' : 'Some images failed' }}:
                        {{ (product.latest_image_import.error || '').split('\n')[0] }}
                      </span>
                      <button
                        type="button"
                        @click="retryImages(product)"
                        :disabled="retrying[product.id]"
                        class="shrink-0 inline-flex items-center gap-0.5 font-semibold underline disabled:opacity-50"
                      >
                        <RotateCw :size="10" :class="{ 'animate-spin': retrying[product.id] }" /> Retry
                      </button>
                    </div>
                  </div>
                </div>
              </td>
              <td class="px-6 py-4 text-gray-600">
                {{ product.category?.name }}
                <span v-if="product.sub_category" class="text-gray-400 text-xs block">
                  ↳ {{ product.sub_category.name }}
                </span>
              </td>
              <td class="px-6 py-4 font-medium text-gray-800">
                ৳{{ product.base_price }}
              </td>
              <td class="px-6 py-4">
                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium" 
                  :class="stockOf(product) > 0 ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'">
                  {{ stockOf(product) > 0 ? stockOf(product) + ' in stock' : 'Out of stock' }}
                </span>
              </td>
              <td class="px-6 py-4">
                <span class="inline-flex items-center px-2 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider"
                  :class="product.is_active ? 'bg-green-100 text-green-700' : product.is_draft ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-600'">
                  {{ product.is_active ? 'Active' : product.is_draft ? 'Draft' : 'Inactive' }}
                </span>
              </td>
              <td class="px-6 py-4 text-right">
                <button v-if="trash" @click="restoreProduct(product)" :disabled="restoringId === product.id"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border border-gray-200 text-gray-700 hover:border-teal-500 hover:text-teal-600 transition disabled:opacity-40">
                  <Undo2 :size="14" /> Restore
                </button>
                <div v-else class="flex items-center justify-end gap-2">
                  <a
                    :href="`/product/${product.slug}`"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="p-1.5 text-teal-600 hover:bg-teal-50 rounded transition"
                    title="View on storefront"
                    :aria-label="`View ${product.title} on the storefront (opens in a new tab)`"
                  >
                    <ExternalLink :size="16" />
                  </a>
                  <Link 
                    :href="`/admin/products/${product.slug}/edit`" 
                    class="p-1.5 text-blue-600 hover:bg-blue-50 rounded transition"
                    title="Edit"
                  >
                    <Edit :size="16" />
                  </Link>
                  <button
                    type="button"
                    @click="duplicateProduct(product)"
                    :disabled="duplicatingId !== null"
                    class="p-1.5 text-gray-600 hover:bg-gray-100 rounded transition disabled:opacity-40"
                    title="Duplicate as a new draft"
                    :aria-label="`Duplicate ${product.title}`"
                  >
                    <Copy :size="16" />
                  </button>
                  <button 
                    @click="deleteProduct(product.slug)" 
                    :disabled="deletingSlug === product.slug"
                    class="p-1.5 text-red-600 hover:bg-red-50 rounded transition disabled:opacity-40"
                    title="Move to Trash"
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
      <div v-if="!isLoading && products.links && products.links.length > 3" class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex items-center justify-between">
        <span class="text-sm text-gray-500">
          Showing {{ products.from }} to {{ products.to }} of {{ products.total }} results
        </span>
        <div class="flex gap-1">
          <button 
            v-for="(link, index) in products.links" 
            :key="index"
            @click="link.url ? fetchProducts(link.url) : null"
            v-html="link.label"
            class="px-3 py-1 rounded text-sm transition"
            :class="[
              link.active ? 'bg-teal-600 text-white font-medium' : 'text-gray-600 hover:bg-gray-200',
              !link.url ? 'opacity-50 cursor-not-allowed' : ''
            ]"
            :disabled="!link.url"
          ></button>
        </div>
      </div>
    </div>
    <!-- Bulk Import Modal -->
    <div v-if="importOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40" @click.self="closeImport">
      <div class="bg-white w-full max-w-2xl rounded-xl shadow-xl max-h-[90vh] flex flex-col">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
          <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
            <FileSpreadsheet :size="20" class="text-teal-600" />
            Bulk Import Products
          </h2>
          <button type="button" @click="closeImport" class="p-1 text-gray-400 hover:text-gray-600"><X :size="20" /></button>
        </div>

        <div class="p-6 space-y-5 overflow-y-auto">
          <!-- Step 1 -->
          <div>
            <p class="text-sm font-semibold text-gray-800 mb-1">1. Download the template</p>
            <p class="text-xs text-gray-500 mb-3">
              Fill one row per product in Excel or Google Sheets and save as <strong>CSV</strong>.
              Use names exactly as they appear in admin (category, brand, tags…). Separate multiple tags/labels/sellers with <code>|</code>.
              For variants, repeat the product title on extra rows and fill the <code>variant_*</code> columns.
            </p>
            <div class="flex flex-wrap gap-2">
              <a href="/admin/products/import/template" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium rounded-lg bg-teal-600 hover:bg-teal-700 text-white transition">
                <Download :size="16" /> Template (CSV)
              </a>
              <a href="/admin/products/import/reference" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 transition">
                <Download :size="16" /> Field guide &amp; valid names
              </a>
            </div>
          </div>

          <!-- Step 2 -->
          <div>
            <p class="text-sm font-semibold text-gray-800 mb-2">2. Upload the filled file</p>
            <input
              ref="importInput"
              type="file"
              accept=".csv,text/csv"
              @change="onImportFile"
              class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200"
            />
            <p class="text-xs text-gray-500 mt-2">
              The whole file is checked first. If any row has a problem, nothing is imported, so you can fix it and upload again.
            </p>
          </div>

          <!-- Step 3 -->
          <div class="text-xs text-gray-500 bg-gray-50 border border-gray-100 rounded-lg p-3">
            <strong class="text-gray-700">3. Images (optional):</strong> put a Google Drive image link in <code>product_image_link</code> and a Drive folder link in <code>gallery_link</code>.
            Both must be shared as <em>"Anyone with the link"</em>. Images download in the background after import; progress and any failures show in the product list.
          </div>

          <!-- Result -->
          <div v-if="importResult" :class="importResult.ok ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800'" class="border rounded-lg p-4 text-sm">
            <p class="font-medium">{{ importResult.message }}</p>
            <ul v-if="importResult.errors.length" class="mt-3 max-h-60 overflow-y-auto space-y-1 text-xs">
              <li v-for="(err, i) in importResult.errors" :key="i" class="flex gap-2">
                <span v-if="err.row" class="shrink-0 font-mono font-semibold">Row {{ err.row }}:</span>
                <span>{{ err.message }}</span>
              </li>
            </ul>
          </div>
        </div>

        <div class="px-6 py-4 border-t border-gray-100 flex justify-end gap-2">
          <button type="button" @click="closeImport" :disabled="importing" class="px-4 py-2 text-sm font-medium text-gray-700 rounded-lg hover:bg-gray-100">Close</button>
          <button
            type="button"
            @click="submitImport"
            :disabled="!importFile || importing"
            class="px-4 py-2 text-sm font-medium rounded-lg bg-gray-900 hover:bg-black text-white disabled:opacity-50 disabled:cursor-not-allowed"
          >
            {{ importing ? 'Importing…' : 'Import Products' }}
          </button>
        </div>
      </div>
    </div>

    <!-- 1688 Sync Modal -->
    <div v-if="syncOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40" @click.self="closeSync">
      <div class="bg-white w-full max-w-2xl rounded-xl shadow-xl max-h-[90vh] flex flex-col">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
          <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
            <CloudDownload :size="20" class="text-teal-600" />
            Sync products from 1688
          </h2>
          <button type="button" @click="closeSync" class="p-1 text-gray-400 hover:text-gray-600"><X :size="20" /></button>
        </div>

        <div class="p-6 space-y-5 overflow-y-auto">
          <p v-if="syncLoading" class="text-sm text-gray-500">Loading…</p>

          <div v-else-if="!syncConfigured" class="bg-amber-50 border border-amber-200 text-amber-900 rounded-lg p-4 text-sm space-y-2">
            <p class="font-semibold">1688 API keys are missing.</p>
            <p>Create an app on open.1688.com. Then save its app key, app secret and access token in
              <a href="/admin/system-settings" class="font-semibold underline">Settings → System → 1688 product sync</a>.
            </p>
            <p>Come back here and open this window again after you save.</p>
          </div>

          <template v-else>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Import into category <span class="text-red-500">*</span></label>
              <select v-model="syncCategoryId" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500">
                <option v-for="cat in syncCategories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
              </select>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">1688 product IDs <span class="text-red-500">*</span></label>
              <textarea
                v-model="syncIds"
                rows="4"
                placeholder="584051070147, 587845210963&#10;One ID per line, or separated by commas"
                class="w-full px-3 py-2 border border-gray-300 rounded-md font-mono text-sm focus:outline-none focus:border-teal-500"
              ></textarea>
              <p class="text-xs text-gray-500 mt-1">
                Copy the number from the 1688 product link (<code>detail.1688.com/offer/<strong>ID</strong>.html</code>).
                Up to 50 IDs per run. The token only reads products from the account that granted it.
              </p>
            </div>

            <div v-if="syncResult" :class="syncResult.ok && !syncResult.errors.length ? 'bg-green-50 border-green-200 text-green-800' : 'bg-amber-50 border-amber-200 text-amber-900'" class="border rounded-lg p-4 text-sm space-y-2">
              <p class="font-medium">{{ syncResult.message }}</p>
              <ul v-if="syncResult.synced.length" class="text-xs space-y-0.5">
                <li v-for="item in syncResult.synced" :key="item.id">
                  <span class="font-mono">{{ item.id }}</span> — {{ item.title }}
                  <span class="text-gray-500">({{ item.created ? 'created' : 'updated' }})</span>
                </li>
              </ul>
              <ul v-if="syncResult.errors.length" class="text-xs space-y-0.5 text-red-700">
                <li v-for="(err, i) in syncResult.errors" :key="i">
                  <span v-if="err.id" class="font-mono">{{ err.id }}</span>
                  <span>{{ err.message || err }}</span>
                </li>
              </ul>
            </div>
          </template>
        </div>

        <div class="px-6 py-4 border-t border-gray-100 flex justify-end gap-2">
          <button type="button" @click="closeSync" :disabled="syncing" class="px-4 py-2 text-sm font-medium text-gray-700 rounded-lg hover:bg-gray-100">Close</button>
          <button
            type="button"
            @click="submitSync"
            :disabled="!syncConfigured || syncing || !syncIds.trim() || !syncCategoryId"
            class="px-4 py-2 text-sm font-medium rounded-lg bg-gray-900 hover:bg-black text-white disabled:opacity-50 disabled:cursor-not-allowed"
          >
            {{ syncing ? 'Syncing…' : 'Sync products' }}
          </button>
        </div>
      </div>
    </div>

    <BulkBar ref="bulkBar" v-model="picked" :rows="products.data" url="/admin/products/bulk" :actions="bulkActions" :csv="csvColumns" csv-name="products" :pagination="products" @done="loadPage" />
  </div>
</template>
