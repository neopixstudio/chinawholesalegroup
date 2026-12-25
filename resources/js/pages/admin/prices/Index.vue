<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Search, Check, ChevronLeft, ChevronRight } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';

export default {
  layout: AdminLayout,
  components: { BulkBar, BulkCheck, Head, Search, Check, ChevronLeft, ChevronRight },
  data() {
    return { picked: [], products: [], pagination: null, isLoading: true, search: '', page: 1, timer: null, saving: null, saved: null, errors: {} };
  },
  computed: {
    bulkActions() {
      return [
        { name: 'change_price', label: 'Change price by %', input: 'number', placeholder: 'e.g. 10 or -5', confirm: 'Selling prices of the products and all their variants change by this percentage. Compare-at prices stay the same.' },
      ];
    },
    csvColumns() {
      return {
        'Product': r => r.title,
        'Category': r => r.category?.name,
        'Selling price': r => r.base_price,
        'Compare-at price': r => r.original_price,
        'Variants': r => r.variants.map(v => `${v.name}: ${v.price}`).join('; '),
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
        const res = await axios.get('/admin/product-prices', {
          params: { page: this.page, search: this.search || undefined },
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        const { data, ...pagination } = res.data.products;
        // Keep the last saved values so unchanged rows don't hit the server.
        this.products = data.map(p => ({ ...p, _saved: this.snapshot(p), variants: p.variants.map(v => ({ ...v, _saved: this.snapshot(v, true) })) }));
        this.pagination = pagination;
      } finally {
        this.isLoading = false;
      }
    },
    snapshot(row, variant = false) {
      return `${variant ? row.price : row.base_price}|${row.original_price ?? ''}`;
    },
    onSearch() {
      clearTimeout(this.timer);
      this.timer = setTimeout(() => { this.page = 1; this.fetch(); }, 300);
    },
    goTo(page) {
      this.page = page;
      this.fetch();
    },
    async save(row, variant = false) {
      if (this.snapshot(row, variant) === row._saved) return;
      const key = `${variant ? 'v' : 'p'}${row.id}`;
      this.saving = key;
      delete this.errors[key];
      try {
        await axios.patch(`/admin/product-prices/${variant ? 'variant' : 'product'}/${row.id}`, {
          base_price: variant ? row.price : row.base_price,
          original_price: row.original_price === '' ? null : row.original_price,
        });
        row._saved = this.snapshot(row, variant);
        this.saved = key;
        setTimeout(() => { if (this.saved === key) this.saved = null; }, 1500);
      } catch (e) {
        this.errors[key] = Object.values(e.response?.data?.errors || {})[0]?.[0] || 'Could not save.';
      } finally {
        this.saving = null;
      }
    },
  },
};
</script>

<template>
  <Head title="Product Prices" />

  <div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Product Prices</h1>
    <p class="text-gray-500 text-sm mt-1">Edit selling and compare-at prices in place. Changes save when you leave a field.</p>
  </div>

  <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100">
      <div class="relative w-full sm:w-72">
        <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
        <input v-model="search" @input="onSearch" type="search" placeholder="Search products…" class="w-full !pl-9" />
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead>
          <tr class="bg-gray-50/50 border-b border-gray-100 text-gray-600">
            <th class="pl-5 pr-1 py-3 w-10"><BulkCheck v-model="picked" :all="products.map(r => r.id)" /></th>
            <th class="px-5 py-3 font-semibold">Product / variant</th>
            <th class="px-5 py-3 font-semibold w-44">Selling price (৳)</th>
            <th class="px-5 py-3 font-semibold w-44">Compare-at price (৳)</th>
            <th class="px-5 py-3 w-48"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading && !products.length"><td colspan="5" class="p-8 text-center text-gray-400">Loading…</td></tr>
          <tr v-else-if="!products.length"><td colspan="5" class="p-10 text-center text-gray-400">No products found.</td></tr>
          <template v-for="product in products" :key="product.id">
            <tr class="border-b border-gray-50 bg-white">
              <td class="pl-5 pr-1 py-3" @click.stop><BulkCheck v-model="picked" :id="product.id" /></td>
              <td class="px-5 py-3">
                <div class="font-medium text-gray-900">{{ product.title }}</div>
                <div class="text-xs text-gray-400">{{ product.category?.name }}<span v-if="product.variants.length"> · {{ product.variants.length }} variants</span></div>
              </td>
              <td class="px-5 py-3"><input v-model="product.base_price" @blur="save(product)" @keyup.enter="$event.target.blur()" type="number" step="0.01" min="0" class="w-full" /></td>
              <td class="px-5 py-3"><input v-model="product.original_price" @blur="save(product)" @keyup.enter="$event.target.blur()" type="number" step="0.01" min="0" placeholder="—" class="w-full" /></td>
              <td class="px-5 py-3 text-xs">
                <span v-if="saving === `p${product.id}`" class="text-gray-400">Saving…</span>
                <span v-else-if="saved === `p${product.id}`" class="text-teal-600 flex items-center gap-1"><Check :size="14" /> Saved</span>
                <span v-else-if="errors[`p${product.id}`]" class="text-red-500">{{ errors[`p${product.id}`] }}</span>
              </td>
            </tr>
            <tr v-for="variant in product.variants" :key="`v${variant.id}`" class="border-b border-gray-50 bg-gray-50/40">
              <td></td>
              <td class="pl-10 pr-5 py-2">
                <div class="text-gray-700">{{ variant.name }}</div>
                <div v-if="variant.sku" class="text-[11px] font-mono text-gray-400">{{ variant.sku }}</div>
              </td>
              <td class="px-5 py-2"><input v-model="variant.price" @blur="save(variant, true)" @keyup.enter="$event.target.blur()" type="number" step="0.01" min="0" class="w-full" /></td>
              <td class="px-5 py-2"><input v-model="variant.original_price" @blur="save(variant, true)" @keyup.enter="$event.target.blur()" type="number" step="0.01" min="0" placeholder="—" class="w-full" /></td>
              <td class="px-5 py-2 text-xs">
                <span v-if="saving === `v${variant.id}`" class="text-gray-400">Saving…</span>
                <span v-else-if="saved === `v${variant.id}`" class="text-teal-600 flex items-center gap-1"><Check :size="14" /> Saved</span>
                <span v-else-if="errors[`v${variant.id}`]" class="text-red-500">{{ errors[`v${variant.id}`] }}</span>
              </td>
            </tr>
          </template>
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

  <BulkBar v-model="picked" :rows="products" url="/admin/product-prices/bulk" :actions="bulkActions" :csv="csvColumns" csv-name="product-prices" :pagination="pagination" @done="goTo" />
</template>
