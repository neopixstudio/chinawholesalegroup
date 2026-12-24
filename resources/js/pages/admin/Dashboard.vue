<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import BarChart from '@/components/admin/BarChart.vue';
import CellValue from '@/components/admin/resource/CellValue.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
  TrendingUp, TrendingDown, Minus, Plus, ChartColumn, ChevronRight, CheckCircle2,
  ClipboardList, RotateCcw, Wallet, PackageX, PackageMinus, BadgeDollarSign, Receipt, Star, Headset, UserRoundSearch, Banknote, Building2, MessagesSquare,
} from '@lucide/vue';

export default {
  layout: AdminLayout,
  components: {
    Head, Link, BarChart, CellValue, TrendingUp, TrendingDown, Minus, Plus, ChartColumn, ChevronRight, CheckCircle2,
    ClipboardList, RotateCcw, Wallet, PackageX, PackageMinus, BadgeDollarSign, Receipt, Star, Headset, UserRoundSearch, Banknote, Building2, MessagesSquare,
  },
  props: {
    adminName: String,
    today: Object,
    stats: Object,
    previous: Object,
    series: Array,
    topProducts: Array,
    recentOrders: Array,
    lowStock: Array,
    attention: Array,
  },
  computed: {
    greeting() {
      const hour = new Date().getHours();
      return hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
    },
    todayLabel() {
      return new Date().toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    },
    tiles() {
      return [
        { label: 'Revenue', value: this.money(this.stats.revenue), key: 'revenue' },
        { label: 'Orders', value: this.stats.orders.toLocaleString(), key: 'orders' },
        { label: 'Average order', value: this.money(this.stats.average_order), key: 'average_order' },
        { label: 'New customers', value: this.stats.new_customers.toLocaleString(), key: 'new_customers' },
      ].map(tile => ({ ...tile, change: this.change(this.stats[tile.key], this.previous[tile.key]) }));
    },
    chartPoints() {
      return this.series.map(p => ({ label: p.label, value: p.revenue, note: `${p.orders} ${p.orders === 1 ? 'order' : 'orders'}` }));
    },
    pending() {
      return this.attention.filter(item => item.count > 0);
    },
    topRevenue() {
      return Math.max(...this.topProducts.map(p => p.revenue), 1);
    },
  },
  methods: {
    money(value) {
      return '৳' + Math.round(value).toLocaleString();
    },
    change(current, previous) {
      if (!previous) return current ? { direction: 'up', text: 'New' } : { direction: 'flat', text: 'No change' };
      const pct = ((current - previous) / previous) * 100;
      if (Math.abs(pct) < 0.5) return { direction: 'flat', text: 'No change' };
      return { direction: pct > 0 ? 'up' : 'down', text: `${Math.abs(pct).toFixed(pct > -10 && pct < 10 ? 1 : 0)}%` };
    },
    date(value) {
      return new Date(value).toLocaleDateString(undefined, { day: 'numeric', month: 'short' });
    },
  },
};
</script>

<template>
  <Head title="Dashboard" />

  <!-- Greeting -->
  <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
      <p class="text-sm text-gray-500">{{ todayLabel }}</p>
      <h1 class="text-2xl font-bold text-gray-900">{{ greeting }}, {{ adminName }}</h1>
      <p class="mt-1 text-sm text-gray-600">
        Today so far: <span class="font-semibold text-gray-900 tabular-nums">{{ money(today.revenue) }}</span>
        from <span class="font-semibold text-gray-900 tabular-nums">{{ today.orders }}</span> {{ today.orders === 1 ? 'order' : 'orders' }}.
      </p>
    </div>
    <div class="flex gap-2">
      <Link href="/admin/reports/sales" class="h-10 px-4 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:border-teal-500 hover:text-teal-600 flex items-center gap-2 transition">
        <ChartColumn :size="16" /> Reports
      </Link>
      <Link href="/admin/products/create" class="h-10 px-4 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-medium flex items-center gap-2 transition">
        <Plus :size="16" /> Add product
      </Link>
    </div>
  </div>

  <!-- Key figures: last 30 days against the 30 days before -->
  <div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div v-for="tile in tiles" :key="tile.key" class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
      <div class="text-sm font-medium text-gray-500">{{ tile.label }}</div>
      <div class="mt-1 text-2xl md:text-3xl font-bold text-gray-900 tabular-nums">{{ tile.value }}</div>
      <div class="mt-2 flex items-center gap-1.5 text-xs">
        <span class="inline-flex items-center gap-1 font-semibold rounded-full px-2 py-0.5"
          :class="{ up: 'bg-green-50 text-green-700', down: 'bg-red-50 text-red-600', flat: 'bg-gray-100 text-gray-500' }[tile.change.direction]">
          <TrendingUp v-if="tile.change.direction === 'up'" :size="13" />
          <TrendingDown v-else-if="tile.change.direction === 'down'" :size="13" />
          <Minus v-else :size="13" />
          {{ tile.change.text }}
        </span>
        <span class="text-gray-400">vs previous 30 days</span>
      </div>
    </div>
  </div>

  <div class="grid lg:grid-cols-3 gap-6 mb-6">
    <!-- Revenue chart -->
    <section class="lg:col-span-2 bg-white rounded-xl border border-gray-100 shadow-sm p-5">
      <div class="flex items-center justify-between mb-4">
        <div>
          <h2 class="font-semibold text-gray-800">Revenue</h2>
          <p class="text-xs text-gray-400">Last 30 days, cancelled and returned (RTO) orders excluded</p>
        </div>
        <Link href="/admin/reports/sales" class="text-xs font-medium text-teal-600 hover:text-teal-700">Sales report →</Link>
      </div>
      <BarChart :points="chartPoints" height="15rem" />
    </section>

    <!-- Queues waiting on an admin -->
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex flex-col">
      <div class="flex items-center justify-between mb-3">
        <h2 class="font-semibold text-gray-800">Needs attention</h2>
        <span v-if="pending.length" class="text-xs font-semibold text-amber-700 bg-amber-50 rounded-full px-2 py-0.5">{{ pending.length }}</span>
      </div>

      <div v-if="!pending.length" class="flex-1 flex flex-col items-center justify-center text-center py-8">
        <CheckCircle2 :size="36" class="text-teal-500 mb-2" />
        <p class="font-medium text-gray-800">All caught up</p>
        <p class="text-xs text-gray-400">Nothing is waiting for you right now.</p>
      </div>

      <ul v-else class="-mx-2 space-y-0.5">
        <li v-for="item in pending" :key="item.label">
          <Link :href="item.href" class="flex items-center gap-3 rounded-lg px-2 py-2 hover:bg-gray-50 group">
            <span class="w-8 h-8 shrink-0 rounded-lg bg-gray-100 text-gray-600 flex items-center justify-center group-hover:bg-teal-50 group-hover:text-teal-600 transition">
              <component :is="item.icon" :size="16" />
            </span>
            <span class="flex-1 text-sm text-gray-700">{{ item.label }}</span>
            <span class="text-sm font-bold text-gray-900 tabular-nums">{{ item.count }}</span>
            <ChevronRight :size="16" class="text-gray-300 group-hover:text-teal-600" />
          </Link>
        </li>
      </ul>
    </section>
  </div>

  <div class="grid lg:grid-cols-3 gap-6">
    <!-- Recent orders -->
    <section class="lg:col-span-2 bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
      <div class="flex items-center justify-between px-5 pt-5 pb-3">
        <h2 class="font-semibold text-gray-800">Recent orders</h2>
        <Link href="/admin/orders" class="text-xs font-medium text-teal-600 hover:text-teal-700">All orders →</Link>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="bg-gray-50/50 border-y border-gray-100 text-gray-600 text-left">
              <th class="px-5 py-2.5 font-semibold">Order</th>
              <th class="px-5 py-2.5 font-semibold">Customer</th>
              <th class="px-5 py-2.5 font-semibold">Date</th>
              <th class="px-5 py-2.5 font-semibold text-right">Total</th>
              <th class="px-5 py-2.5 font-semibold">Status</th>
              <th class="px-5 py-2.5 font-semibold">Payment</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!recentOrders.length"><td colspan="6" class="px-5 py-10 text-center text-gray-400">No orders yet.</td></tr>
            <tr v-for="order in recentOrders" :key="order.id" class="border-b border-gray-50 hover:bg-gray-50/50">
              <td class="px-5 py-3 font-mono text-xs font-semibold text-gray-800">
                <Link :href="`/admin/invoices/${order.id}`" class="hover:text-teal-600">{{ order.order_number }}</Link>
              </td>
              <td class="px-5 py-3 text-gray-700">{{ order.customer_name }}</td>
              <td class="px-5 py-3 text-gray-500 whitespace-nowrap">{{ date(order.created_at) }}</td>
              <td class="px-5 py-3 text-right"><CellValue type="money" :value="Math.round(order.total_price)" /></td>
              <td class="px-5 py-3"><CellValue type="badge" :value="order.status" /></td>
              <td class="px-5 py-3"><CellValue type="badge" :value="order.payment_status" /></td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <div class="space-y-6">
      <!-- Best sellers -->
      <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h2 class="font-semibold text-gray-800 mb-4">Top products <span class="text-xs font-normal text-gray-400">· 30 days</span></h2>
        <p v-if="!topProducts.length" class="text-sm text-gray-400">No sales in the last 30 days.</p>
        <ul class="space-y-3">
          <li v-for="product in topProducts" :key="product.id">
            <div class="flex justify-between gap-3 text-sm">
              <span class="truncate text-gray-700" :title="product.title">{{ product.title }}</span>
              <span class="shrink-0 font-semibold text-gray-900 tabular-nums">{{ money(product.revenue) }}</span>
            </div>
            <div class="mt-1 flex items-center gap-2">
              <div class="h-1.5 flex-1 rounded-full bg-gray-100 overflow-hidden">
                <div class="h-full rounded-full bg-teal-500" :style="{ width: `${(product.revenue / topRevenue) * 100}%` }"></div>
              </div>
              <span class="text-[11px] text-gray-400 tabular-nums w-14 text-right">{{ product.quantity }} sold</span>
            </div>
          </li>
        </ul>
      </section>

      <!-- Low stock -->
      <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <div class="flex items-center justify-between mb-3">
          <h2 class="font-semibold text-gray-800">Low stock</h2>
          <Link href="/admin/inventory" class="text-xs font-medium text-teal-600 hover:text-teal-700">Inventory →</Link>
        </div>
        <p v-if="!lowStock.length" class="text-sm text-gray-400">Everything is well stocked.</p>
        <ul class="divide-y divide-gray-50">
          <li v-for="(item, i) in lowStock" :key="i" class="flex items-center justify-between gap-3 py-2 text-sm">
            <span class="min-w-0">
              <span class="block truncate text-gray-700">{{ item.title }}</span>
              <span v-if="item.variant" class="block truncate text-xs text-gray-400">{{ item.variant }}</span>
            </span>
            <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums"
              :class="item.stock <= 0 ? 'bg-red-100 text-red-600' : 'bg-amber-100 text-amber-700'">
              {{ item.stock <= 0 ? 'Out of stock' : `${item.stock} left` }}
            </span>
          </li>
        </ul>
      </section>
    </div>
  </div>
</template>
