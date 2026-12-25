<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import CellValue from '@/components/admin/resource/CellValue.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Search, ChevronLeft, ChevronRight, Check, Warehouse } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';

export default {
  layout: AdminLayout,
  components: { BulkBar, BulkCheck, Head, Link, CellValue, Search, ChevronLeft, ChevronRight, Check, Warehouse },
  props: {
    warehouses: Array,
    warehouseId: Number,
    categories: Array,
  },
  data() {
    return { picked: [], selected: this.warehouseId, items: [], pagination: null, isLoading: true, search: '', category: '', page: 1, timer: null, saved: null };
  },
  computed: {
    bulkActions() {
      return [
        { name: 'reorder_level', label: 'Set reorder level', input: 'number', placeholder: 'e.g. 10' },
        { name: 'bin_location', label: 'Set bin', input: 'text', placeholder: 'e.g. A-03 (blank clears)', optional: true },
      ];
    },
    csvColumns() {
      return {
        'Product': r => r.product,
        'Variant': r => r.variant,
        'SKU': r => r.sku,
        'On hand': r => r.quantity,
        'Reorder at': r => r.reorder_level,
        'Bin': r => r.bin_location,
        'Value': r => r.value,
        'Status': r => r.status,
      };
    },
    current() {
      return this.warehouses.find(w => w.id === this.selected);
    },
  },
  mounted() {
    if (this.selected) this.fetch();
  },
  methods: {
    async fetch() {
      this.isLoading = true;
      try {
        const res = await axios.get('/admin/warehouses/stock', {
          params: { warehouse: this.selected, page: this.page, search: this.search || undefined, category: this.category || undefined },
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        const { data, ...pagination } = res.data.items;
        this.items = data.map(item => ({ ...item, _saved: `${item.reorder_level}|${item.bin_location ?? ''}` }));
        this.pagination = pagination;
      } finally {
        this.isLoading = false;
      }
    },
    switchWarehouse() {
      this.page = 1;
      this.picked = []; // the same items are listed for every warehouse
      window.history.replaceState({}, '', `/admin/warehouses/stock?warehouse=${this.selected}`);
      this.fetch();
    },
    onSearch() {
      clearTimeout(this.timer);
      this.timer = setTimeout(() => { this.page = 1; this.fetch(); }, 300);
    },
    goTo(page) {
      this.page = page;
      this.fetch();
    },
    async save(item) {
      const snapshot = `${item.reorder_level}|${item.bin_location ?? ''}`;
      if (snapshot === item._saved) return;
      await axios.post(`/admin/warehouses/${this.selected}/stock`, {
        item: item.key, reorder_level: Number(item.reorder_level) || 0, bin_location: item.bin_location || null,
      });
      item._saved = snapshot;
      this.saved = item.key;
      setTimeout(() => { if (this.saved === item.key) this.saved = null; }, 1500);
      const quantity = item.quantity;
      const reorder = Number(item.reorder_level) || 0;
      item.status = quantity <= 0 ? 'out_of_stock' : (reorder > 0 && quantity <= reorder ? 'reorder' : 'in_stock');
    },
    money(value) {
      return '৳' + Math.round(value).toLocaleString();
    },
  },
};
</script>

<template>
  <Head title="Warehouse Stock" />

  <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-gray-800">Warehouse Stock</h1>
      <p class="text-gray-500 text-sm mt-1">Stock held in one warehouse. Set a reorder level to flag items that need restocking, and a bin to find them on the shelf.</p>
    </div>
    <div class="flex gap-2 text-sm">
      <Link href="/admin/warehouses/transfers" class="h-10 px-4 rounded-lg border border-gray-200 bg-white font-medium text-gray-700 hover:border-teal-500 hover:text-teal-600 flex items-center">Transfers</Link>
      <Link href="/admin/warehouses" class="h-10 px-4 rounded-lg border border-gray-200 bg-white font-medium text-gray-700 hover:border-teal-500 hover:text-teal-600 flex items-center">Manage warehouses</Link>
    </div>
  </div>

  <div v-if="!warehouses.length" class="bg-white rounded-xl border border-gray-100 p-12 text-center text-gray-400">
    <Warehouse :size="44" class="mx-auto text-gray-300 mb-2" />No warehouses yet.
  </div>

  <div v-else class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="flex flex-wrap items-center gap-3 px-5 py-4 border-b border-gray-100">
      <select v-model="selected" @change="switchWarehouse" class="h-10 px-3 rounded-lg border border-gray-200 text-sm font-medium outline-none focus:border-teal-500 bg-white">
        <option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}{{ w.is_default ? ' (default)' : '' }}{{ w.is_active ? '' : ' — inactive' }}</option>
      </select>
      <div class="relative w-full sm:w-64">
        <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
        <input v-model="search" @input="onSearch" type="search" placeholder="Product, variant or SKU…" class="w-full !pl-9" />
      </div>
      <select v-model="category" @change="page = 1; fetch()" class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white">
        <option value="">All categories</option>
        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="bg-gray-50/50 border-b border-gray-100 text-gray-600 text-left">
            <th class="pl-5 pr-1 py-3 w-10"><BulkCheck v-model="picked" :all="items.map(r => r.key)" /></th>
            <th class="px-5 py-3 font-semibold">Product</th>
            <th class="px-5 py-3 font-semibold">SKU</th>
            <th class="px-5 py-3 font-semibold text-right">On hand</th>
            <th class="px-5 py-3 font-semibold w-32">Reorder at</th>
            <th class="px-5 py-3 font-semibold w-36">Bin</th>
            <th class="px-5 py-3 font-semibold text-right">Value</th>
            <th class="px-5 py-3 font-semibold">Status</th>
            <th class="w-16"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading && !items.length"><td colspan="9" class="p-8 text-center text-gray-400">Loading…</td></tr>
          <tr v-else-if="!items.length"><td colspan="9" class="p-10 text-center text-gray-400">No products found.</td></tr>
          <tr v-for="item in items" :key="item.key" class="border-b border-gray-50 hover:bg-gray-50/50">
            <td class="pl-5 pr-1 py-2.5" @click.stop><BulkCheck v-model="picked" :id="item.key" /></td>
            <td class="px-5 py-2.5">
              <div class="font-medium text-gray-900">{{ item.product }}</div>
              <div class="text-xs text-gray-400">{{ item.variant || item.category }}</div>
            </td>
            <td class="px-5 py-2.5 font-mono text-xs text-gray-500">{{ item.sku || '—' }}</td>
            <td class="px-5 py-2.5 text-right tabular-nums font-semibold" :class="item.quantity < 0 ? 'text-red-600' : 'text-gray-900'">{{ item.quantity }}</td>
            <td class="px-5 py-2.5"><input v-model="item.reorder_level" @blur="save(item)" @keyup.enter="$event.target.blur()" type="number" min="0" class="w-full !py-1.5" /></td>
            <td class="px-5 py-2.5"><input v-model="item.bin_location" @blur="save(item)" @keyup.enter="$event.target.blur()" type="text" placeholder="e.g. A-03" class="w-full !py-1.5" /></td>
            <td class="px-5 py-2.5 text-right tabular-nums">{{ money(item.value) }}</td>
            <td class="px-5 py-2.5"><CellValue type="badge" :value="item.status" /></td>
            <td class="px-3 py-2.5 text-teal-600"><Check v-if="saved === item.key" :size="16" /></td>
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

  <BulkBar v-model="picked" :rows="items" row-key="key" :url="`/admin/warehouses/${selected}/stock/bulk`" :actions="bulkActions" :csv="csvColumns" csv-name="warehouse-stock" :pagination="pagination" @done="goTo" />
</template>
