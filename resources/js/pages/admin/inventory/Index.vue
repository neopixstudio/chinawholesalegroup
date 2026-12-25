<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import CellValue from '@/components/admin/resource/CellValue.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Search, SlidersHorizontal, ChevronLeft, ChevronRight, Boxes } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';

export default {
  layout: AdminLayout,
  components: { BulkBar, BulkCheck, Head, Link, CellValue, Search, SlidersHorizontal, ChevronLeft, ChevronRight, Boxes },
  props: {
    warehouses: Array,
    categories: Array,
    reasons: Object,
    directions: Object,
    stockLevels: Object,
  },
  data() {
    const query = new URLSearchParams(window.location.search);

    return {
      picked: [],
      items: [],
      pagination: null,
      isLoading: true,
      search: '',
      category: '',
      stock: query.get('stock') in this.stockLevels ? query.get('stock') : '',
      activeOnly: query.get('active') === '1',
      noCost: query.get('no_cost') === '1',
      page: 1,
      timer: null,
      adjusting: null,
      adjustForm: {},
      errors: {},
      saving: false,
      toast: null,
    };
  },
  computed: {
    bulkActions() {
      return [{ name: 'adjust', label: 'Adjust stock…', run: this.openBulkAdjust }];
    },
    csvColumns() {
      return {
        'Product': r => r.product,
        'Variant': r => r.variant,
        'SKU': r => r.sku,
        'Category': r => r.category,
        ...Object.fromEntries(this.warehouses.map(w => [w.name, r => r.warehouses[w.id]])),
        'Total': r => r.total,
        'Unit cost': r => r.cost,
        'Value': r => r.value,
        'Status': r => r.status,
      };
    },
  },
  mounted() {
    this.fetch();
  },
  methods: {
    async fetch() {
      this.isLoading = true;
      try {
        const res = await axios.get('/admin/inventory', {
          params: {
            page: this.page, search: this.search || undefined, category: this.category || undefined,
            stock: this.stock || undefined, active: this.activeOnly ? 1 : undefined,
            no_cost: this.noCost ? 1 : undefined,
          },
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        const { data, ...pagination } = res.data.items;
        this.items = data;
        this.pagination = pagination;
      } finally {
        this.isLoading = false;
      }
    },
    onSearch() {
      clearTimeout(this.timer);
      this.timer = setTimeout(() => { this.page = 1; this.fetch(); }, 300);
    },
    goTo(page) {
      this.page = page;
      this.fetch();
    },
    openAdjust(item) {
      this.adjusting = item;
      this.adjustForm = { items: [item.key], warehouse_id: this.warehouses[0]?.id, quantity: '', reason: 'count_correction', notes: '' };
      this.errors = {};
    },
    /** The same change for every ticked item, saved as one adjustment. */
    openBulkAdjust(keys) {
      this.openAdjust({ key: null, product: `${keys.length} selected items`, variant: 'the change applies to each one', warehouses: null });
      this.adjustForm.items = keys;
    },
    async submitAdjust() {
      this.saving = true;
      this.errors = {};
      try {
        const res = await axios.post('/admin/inventory/adjust', this.adjustForm);
        this.adjusting = null;
        this.picked = [];
        this.toast = res.data.message;
        setTimeout(() => { this.toast = null; }, 3000);
        this.fetch();
      } catch (e) {
        this.errors = e.response?.data?.errors || { quantity: ['Could not adjust stock.'] };
      } finally {
        this.saving = false;
      }
    },
    money(value) {
      return '৳' + Math.round(value).toLocaleString();
    },
  },
};
</script>

<template>
  <Head title="Stock Overview" />

  <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-gray-800">Stock Overview</h1>
      <p class="text-gray-500 text-sm mt-1">Stock for every product and variant, per warehouse, valued at cost.</p>
    </div>
    <div class="flex gap-2 text-sm">
      <Link href="/admin/inventory/purchase-orders" class="h-10 px-4 rounded-lg border border-gray-200 bg-white font-medium text-gray-700 hover:border-teal-500 hover:text-teal-600 flex items-center">Purchase orders</Link>
      <Link href="/admin/reports/inventory" class="h-10 px-4 rounded-lg border border-gray-200 bg-white font-medium text-gray-700 hover:border-teal-500 hover:text-teal-600 flex items-center">Inventory report</Link>
    </div>
  </div>

  <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="flex flex-wrap items-center gap-3 px-5 py-4 border-b border-gray-100">
      <div class="relative w-full sm:w-72">
        <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
        <input v-model="search" @input="onSearch" type="search" placeholder="Product, variant or SKU…" class="w-full !pl-9" />
      </div>
      <select v-model="category" @change="page = 1; fetch()" class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white">
        <option value="">All categories</option>
        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
      <select v-model="stock" @change="page = 1; fetch()" aria-label="Stock level" class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white">
        <option value="">All stock levels</option>
        <option v-for="(label, value) in stockLevels" :key="value" :value="value">{{ label }}</option>
      </select>
      <label class="flex items-center gap-2 text-sm text-gray-600">
        <input v-model="activeOnly" @change="page = 1; fetch()" type="checkbox" class="accent-teal-600" />
        Active products only
      </label>
      <label class="flex items-center gap-2 text-sm text-gray-600">
        <input v-model="noCost" @change="page = 1; fetch()" type="checkbox" class="accent-teal-600" />
        Missing cost price
      </label>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="bg-gray-50/50 border-b border-gray-100 text-gray-600 text-left">
            <th class="pl-5 pr-1 py-3 w-10"><BulkCheck v-model="picked" :all="items.map(r => r.key)" /></th>
            <th class="px-5 py-3 font-semibold">Product</th>
            <th class="px-5 py-3 font-semibold">SKU</th>
            <th v-for="w in warehouses" :key="w.id" class="px-4 py-3 font-semibold text-right whitespace-nowrap" :title="w.name">{{ w.code }}</th>
            <th class="px-5 py-3 font-semibold text-right">Total</th>
            <th class="px-5 py-3 font-semibold text-right">Unit cost</th>
            <th class="px-5 py-3 font-semibold text-right">Value</th>
            <th class="px-5 py-3 font-semibold">Status</th>
            <th class="px-5 py-3"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading && !items.length"><td :colspan="warehouses.length + 8" class="p-8 text-center text-gray-400">Loading…</td></tr>
          <tr v-else-if="!items.length"><td :colspan="warehouses.length + 8" class="p-12 text-center text-gray-400"><Boxes :size="44" class="mx-auto text-gray-300 mb-2" />No products found.</td></tr>
          <tr v-for="item in items" :key="item.key" class="border-b border-gray-50 hover:bg-gray-50/50">
            <td class="pl-5 pr-1 py-3" @click.stop><BulkCheck v-model="picked" :id="item.key" /></td>
            <td class="px-5 py-3">
              <Link :href="`/admin/products/${item.slug}/edit`" class="font-medium text-gray-900 hover:text-teal-600">{{ item.product }}</Link>
              <div class="text-xs text-gray-400">{{ item.variant || item.category }}</div>
            </td>
            <td class="px-5 py-3 font-mono text-xs text-gray-500">{{ item.sku || '—' }}</td>
            <td v-for="w in warehouses" :key="w.id" class="px-4 py-3 text-right tabular-nums" :class="item.warehouses[w.id] < 0 ? 'text-red-600 font-semibold' : 'text-gray-700'">{{ item.warehouses[w.id] }}</td>
            <td class="px-5 py-3 text-right tabular-nums font-semibold text-gray-900">{{ item.total }}</td>
            <td class="px-5 py-3 text-right tabular-nums text-gray-600"><span v-if="item.cost <= 0" class="text-amber-600 font-medium">Not set</span><template v-else>{{ money(item.cost) }}</template></td>
            <td class="px-5 py-3 text-right tabular-nums font-medium">{{ money(item.value) }}</td>
            <td class="px-5 py-3"><CellValue type="badge" :value="item.status" /></td>
            <td class="px-5 py-3 text-right">
              <button @click="openAdjust(item)" class="px-2.5 py-1 text-xs font-semibold rounded-lg border border-gray-200 text-gray-600 hover:border-teal-500 hover:text-teal-600 inline-flex items-center gap-1">
                <SlidersHorizontal :size="13" /> Adjust
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="pagination && pagination.last_page > 1" class="px-5 py-3 border-t border-gray-100 flex items-center justify-between text-sm text-gray-500">
      <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
      <div class="flex gap-2">
        <button @click="goTo(pagination.current_page - 1)" :disabled="pagination.current_page === 1" class="p-1.5 rounded-lg border border-gray-200 disabled:opacity-40"><ChevronLeft :size="16" /></button>
        <button @click="goTo(pagination.current_page + 1)" :disabled="pagination.current_page === pagination.last_page" class="p-1.5 rounded-lg border border-gray-200 disabled:opacity-40"><ChevronRight :size="16" /></button>
      </div>
    </div>
  </div>

  <!-- Quick adjustment -->
  <div v-if="adjusting" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
    <form @submit.prevent="submitAdjust" class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
      <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
        <h3 class="text-lg font-bold text-gray-800">Adjust stock</h3>
        <p class="text-sm text-gray-500">{{ adjusting.product }}<span v-if="adjusting.variant"> — {{ adjusting.variant }}</span></p>
      </div>
      <div class="p-6 space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Warehouse</label>
          <select v-model="adjustForm.warehouse_id" class="w-full h-10 px-3 rounded-lg border border-gray-200 text-sm bg-white">
            <option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}{{ adjusting.warehouses ? ` (now ${adjusting.warehouses[w.id]})` : '' }}</option>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Change</label>
          <input v-model.number="adjustForm.quantity" type="number" placeholder="e.g. 10 to add, -3 to remove" class="w-full" required />
          <p v-for="(message, key) in errors" :key="key" class="mt-1 text-xs text-red-500">{{ message[0] }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Reason</label>
          <select v-model="adjustForm.reason" class="w-full h-10 px-3 rounded-lg border border-gray-200 text-sm bg-white">
            <option v-for="(label, value) in reasons" :key="value" :value="value">{{ label }}</option>
          </select>
          <p v-if="directions[adjustForm.reason]" class="mt-1 text-xs text-gray-500">
            {{ directions[adjustForm.reason] < 0 ? 'Only removes stock: enter a negative change.' : 'Only adds stock: enter a positive change.' }}
          </p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Note</label>
          <input v-model="adjustForm.notes" type="text" class="w-full" />
        </div>
      </div>
      <div class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex justify-end gap-3">
        <button type="button" @click="adjusting = null" class="px-4 py-2 text-gray-700 font-medium hover:bg-gray-200 rounded-lg">Cancel</button>
        <button type="submit" :disabled="saving" class="px-5 py-2 bg-teal-600 text-white font-medium hover:bg-teal-700 rounded-lg disabled:opacity-50">{{ saving ? 'Saving…' : 'Adjust stock' }}</button>
      </div>
    </form>
  </div>

  <div v-if="toast" class="fixed top-20 right-6 z-[60] px-4 py-3 rounded-lg shadow-lg text-sm font-medium text-white bg-gray-900">{{ toast }}</div>

  <BulkBar v-model="picked" :rows="items" row-key="key"  :actions="bulkActions" :csv="csvColumns" csv-name="stock" :pagination="pagination" @done="goTo" />
</template>
