<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import CellValue from '@/components/admin/resource/CellValue.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Search, FileText, ChevronLeft, ChevronRight } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';

export default {
  layout: AdminLayout,
  components: { BulkBar, BulkCheck, Head, Link, CellValue, Search, FileText, ChevronLeft, ChevronRight },
  data() {
    return { picked: [], invoices: [], pagination: null, isLoading: true, search: '', paymentStatus: '', page: 1, timer: null };
  },
  computed: {
    bulkActions() {
      return [
        { name: 'payment_status', label: 'Set payment status', options: { unpaid: 'Unpaid', partially_paid: 'Partially paid', paid: 'Paid' }, confirm: 'This records the money as received or refunded in your accounts.' },
      ];
    },
    csvColumns() {
      return {
        'Invoice': r => `INV-${r.order_number}`,
        'Customer': r => r.customer_name,
        'Email': r => r.customer_email,
        'Date': r => this.date(r.created_at),
        'Total': r => r.total_price,
        'Payment': r => r.payment_status,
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
        const res = await axios.get('/admin/invoices', {
          params: { page: this.page, search: this.search || undefined, payment_status: this.paymentStatus || undefined },
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        const { data, ...pagination } = res.data.invoices;
        this.invoices = data;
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
    date(value) {
      return new Date(value).toLocaleDateString(undefined, { day: '2-digit', month: 'short', year: 'numeric' });
    },
  },
};
</script>

<template>
  <Head title="Invoices" />

  <div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Invoices</h1>
    <p class="text-gray-500 text-sm mt-1">An invoice for every order, ready to view and print</p>
  </div>

  <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="flex flex-wrap items-center gap-3 px-5 py-4 border-b border-gray-100">
      <div class="relative w-full sm:w-72">
        <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
        <input v-model="search" @input="onSearch" type="search" placeholder="Order number, customer or email…" class="w-full !pl-9" />
      </div>
      <select v-model="paymentStatus" @change="page = 1; fetch()" class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white">
        <option value="">All payment statuses</option>
        <option value="paid">Paid</option>
        <option value="partially_paid">Partially paid</option>
        <option value="unpaid">Unpaid</option>
      </select>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead>
          <tr class="bg-gray-50/50 border-b border-gray-100 text-gray-600">
            <th class="pl-5 pr-1 py-3 w-10"><BulkCheck v-model="picked" :all="invoices.map(r => r.id)" /></th>
            <th class="px-5 py-3 font-semibold">Invoice</th>
            <th class="px-5 py-3 font-semibold">Customer</th>
            <th class="px-5 py-3 font-semibold">Date</th>
            <th class="px-5 py-3 font-semibold text-right">Total</th>
            <th class="px-5 py-3 font-semibold">Payment</th>
            <th class="px-5 py-3 font-semibold text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading && !invoices.length"><td colspan="7" class="p-8 text-center text-gray-400">Loading…</td></tr>
          <tr v-else-if="!invoices.length">
            <td colspan="7" class="p-12 text-center text-gray-400"><FileText :size="44" class="mx-auto text-gray-300 mb-2" />No invoices found.</td>
          </tr>
          <tr v-for="invoice in invoices" :key="invoice.id" class="border-b border-gray-50 hover:bg-gray-50/50">
            <td class="pl-5 pr-1 py-3" @click.stop><BulkCheck v-model="picked" :id="invoice.id" /></td>
            <td class="px-5 py-3 font-mono font-semibold text-gray-800">INV-{{ invoice.order_number }}</td>
            <td class="px-5 py-3">
              <div class="font-medium text-gray-800">{{ invoice.customer_name }}</div>
              <div class="text-xs text-gray-400">{{ invoice.customer_email }}</div>
            </td>
            <td class="px-5 py-3 text-gray-600">{{ date(invoice.created_at) }}</td>
            <td class="px-5 py-3 text-right"><CellValue type="money" :value="invoice.total_price" /></td>
            <td class="px-5 py-3"><CellValue type="badge" :value="invoice.payment_status" /></td>
            <td class="px-5 py-3 text-right">
              <Link :href="`/admin/invoices/${invoice.id}`" class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-gray-200 text-gray-600 hover:border-teal-500 hover:text-teal-600">View</Link>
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

  <BulkBar v-model="picked" :rows="invoices" url="/admin/orders/bulk" :actions="bulkActions" :csv="csvColumns" csv-name="invoices" :pagination="pagination" @done="goTo" />
</template>
