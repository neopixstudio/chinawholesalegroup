<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Search, ShoppingCart, ChevronDown, Trash2, X, ChevronLeft, ChevronRight } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';

export default {
  layout: AdminLayout,
  components: { BulkBar, BulkCheck, Head, Search, ShoppingCart, ChevronDown, Trash2, X, ChevronLeft, ChevronRight },
  data() {
    return { picked: [], carts: [], summary: null, pagination: null, isLoading: true, search: '', page: 1, timer: null, open: {}, toast: null };
  },
  computed: {
    bulkActions() {
      return [{ name: 'clear', label: 'Empty carts', danger: true, confirm: 'Remove everything from the selected carts? This cannot be undone.' }];
    },
    csvColumns() {
      return {
        'Customer': r => r.name,
        'Email': r => r.email,
        'Items': r => r.quantity,
        'Products': r => r.items.map(i => `${i.title}${i.variant ? ` (${i.variant})` : ''} x${i.quantity}`).join('; '),
        'Total': r => r.total,
        'Last updated': r => r.updated_at,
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
        const res = await axios.get('/admin/customer-carts', {
          params: { page: this.page, search: this.search || undefined },
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        const { data, ...pagination } = res.data.carts;
        this.carts = data;
        this.summary = res.data.summary;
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
    async clearCart(cart) {
      if (!confirm(`Empty ${cart.name}'s cart?`)) return;
      await this.send(axios.delete(`/admin/customer-carts/${cart.id}`));
    },
    async removeItem(item) {
      await this.send(axios.delete(`/admin/customer-carts/items/${item.id}`));
    },
    async send(request) {
      try {
        const res = await request;
        this.toast = res.data.message;
        setTimeout(() => { this.toast = null; }, 3000);
        this.fetch();
      } catch (e) {
        alert('The action failed.');
      }
    },
    money(value) {
      return '৳' + Math.round(value).toLocaleString();
    },
    ago(value) {
      const minutes = Math.round((Date.now() - new Date(value)) / 60000);
      if (minutes < 60) return `${Math.max(minutes, 1)} min ago`;
      if (minutes < 1440) return `${Math.round(minutes / 60)} h ago`;
      return `${Math.round(minutes / 1440)} days ago`;
    },
  },
};
</script>

<template>
  <Head title="Customer Carts" />

  <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-gray-800">Customer Carts</h1>
      <p class="text-gray-500 text-sm mt-1">What customers have in their carts right now. Useful for following up on abandoned carts.</p>
    </div>
    <div v-if="summary" class="flex gap-6 text-sm">
      <div><span class="text-gray-500">Active carts</span> <span class="ml-1 font-bold text-gray-900 tabular-nums">{{ summary.carts }}</span></div>
      <div><span class="text-gray-500">Items</span> <span class="ml-1 font-bold text-gray-900 tabular-nums">{{ summary.items }}</span></div>
    </div>
  </div>

  <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100">
      <div class="relative w-full sm:w-72">
        <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
        <input v-model="search" @input="onSearch" type="search" placeholder="Customer name or email…" class="w-full !pl-9" />
      </div>
    </div>

    <div v-if="isLoading && !carts.length" class="p-8 text-center text-gray-400">Loading…</div>
    <div v-else-if="!carts.length" class="p-12 text-center text-gray-400"><ShoppingCart :size="44" class="mx-auto text-gray-300 mb-2" />No customer has items in their cart.</div>

    <label v-if="carts.length" class="flex items-center gap-4 px-5 py-2.5 border-b border-gray-100 bg-gray-50/50 text-xs font-medium text-gray-500">
      <BulkCheck v-model="picked" :all="carts.map(r => r.id)" /> Select all
    </label>
    <div v-for="cart in carts" :key="cart.id" class="border-b border-gray-50">
      <div class="flex flex-wrap items-center gap-4 px-5 py-3.5 hover:bg-gray-50/50 cursor-pointer" @click="open[cart.id] = !open[cart.id]">
        <BulkCheck v-model="picked" :id="cart.id" />
        <ChevronDown :size="16" class="text-gray-400 transition-transform" :class="{ 'rotate-180': open[cart.id] }" />
        <div class="min-w-0 flex-1">
          <div class="font-medium text-gray-900">{{ cart.name }}</div>
          <div class="text-xs text-gray-400">{{ cart.email }}</div>
        </div>
        <div class="text-sm text-gray-500 w-24">{{ cart.quantity }} {{ cart.quantity === 1 ? 'item' : 'items' }}</div>
        <div class="text-sm font-semibold text-gray-900 w-28 text-right tabular-nums">{{ money(cart.total) }}</div>
        <div class="text-xs text-gray-400 w-24 text-right">{{ ago(cart.updated_at) }}</div>
        <button @click.stop="clearCart(cart)" class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg" title="Empty cart"><Trash2 :size="17" /></button>
      </div>

      <div v-if="open[cart.id]" class="bg-gray-50/60 px-5 pb-3">
        <table class="w-full text-sm">
          <thead class="text-xs text-gray-400">
            <tr><th class="py-2 pl-8 text-left font-medium">Product</th><th class="py-2 text-left font-medium">Shipping</th><th class="py-2 text-right font-medium">Qty</th><th class="py-2 text-right font-medium">Unit</th><th class="py-2 text-right font-medium">Subtotal</th><th></th></tr>
          </thead>
          <tbody>
            <tr v-for="item in cart.items" :key="item.id" class="border-t border-gray-100">
              <td class="py-2 pl-8">
                <div class="text-gray-800">{{ item.title }}</div>
                <div v-if="item.variant" class="text-xs text-gray-400">{{ item.variant }}</div>
              </td>
              <td class="py-2 capitalize text-gray-500">{{ item.shipping_method }}</td>
              <td class="py-2 text-right tabular-nums">{{ item.quantity }}</td>
              <td class="py-2 text-right tabular-nums">{{ money(item.unit_price) }}</td>
              <td class="py-2 text-right tabular-nums font-medium">{{ money(item.subtotal) }}</td>
              <td class="py-2 text-right w-10"><button @click="removeItem(item)" class="p-1 text-gray-400 hover:text-red-500" title="Remove item"><X :size="15" /></button></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div v-if="pagination && pagination.last_page > 1" class="px-5 py-3 flex items-center justify-between text-sm text-gray-500">
      <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
      <div class="flex gap-2">
        <button @click="goTo(pagination.current_page - 1)" :disabled="pagination.current_page === 1" class="p-1.5 rounded-lg border border-gray-200 disabled:opacity-40"><ChevronLeft :size="16" /></button>
        <button @click="goTo(pagination.current_page + 1)" :disabled="pagination.current_page === pagination.last_page" class="p-1.5 rounded-lg border border-gray-200 disabled:opacity-40"><ChevronRight :size="16" /></button>
      </div>
    </div>
  </div>

  <div v-if="toast" class="fixed top-20 right-6 z-[60] px-4 py-3 rounded-lg shadow-lg text-sm font-medium text-white bg-gray-900">{{ toast }}</div>

  <BulkBar v-model="picked" :rows="carts" url="/admin/customer-carts/bulk" :actions="bulkActions" :csv="csvColumns" csv-name="customer-carts" :pagination="pagination" @done="goTo" />
</template>
