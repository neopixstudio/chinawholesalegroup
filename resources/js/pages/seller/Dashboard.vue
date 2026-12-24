<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import BarChart from '@/components/admin/BarChart.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import StatTile from '@/components/panel/StatTile.vue';
import { badgeClass, money } from '@/components/panel/format';

defineProps<{
    stats: { available: number; upcoming: number; lifetime: number; open_lines: number; live_products: number; pending_products: number; rate: number };
    chart: { label: string; value: number }[];
    recent: any[];
}>();
</script>

<template>
    <Head title="Dashboard" />
    <PageHeader title="Dashboard" :subtitle="`You keep what you sell less the marketplace's ${stats.rate}% commission.`" />

    <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4 mb-6">
        <StatTile label="Available to withdraw" :value="money(stats.available)" accent hint="Delivered orders past the hold period" />
        <StatTile label="On its way" :value="money(stats.upcoming)" hint="Orders not yet delivered or still on hold" />
        <StatTile label="Earned in total" :value="money(stats.lifetime)" />
        <StatTile label="Lines to send" :value="stats.open_lines" hint="Not dispatched yet" />
        <StatTile label="Live products" :value="stats.live_products" />
        <StatTile label="Waiting for review" :value="stats.pending_products" />
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 mb-6">
        <h2 class="font-bold text-gray-900 mb-4">Earnings, last 30 days</h2>
        <BarChart :points="chart" format="money" height="14rem" />
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm">
        <div class="flex items-center justify-between p-5 border-b border-gray-100">
            <h2 class="font-bold text-gray-900">Latest order lines</h2>
            <Link href="/seller/orders" class="text-sm font-semibold text-teal-600">All orders</Link>
        </div>
        <div v-for="line in recent" :key="line.id" class="flex items-center justify-between gap-4 px-5 py-3 border-b border-gray-50 last:border-0 text-sm">
            <div class="min-w-0">
                <div class="font-semibold text-gray-900 truncate">{{ line.product_title }} × {{ line.quantity }}</div>
                <div class="text-xs text-gray-500">{{ line.order_number }} · {{ line.customer_name }}<span v-if="line.city">, {{ line.city }}</span></div>
            </div>
            <div class="text-right shrink-0">
                <div class="font-semibold">{{ money(line.net) }}</div>
                <span class="px-2 py-0.5 rounded-full border text-xs font-semibold" :class="badgeClass(line.fulfilment_status)">{{ line.fulfilment_status }}</span>
            </div>
        </div>
        <p v-if="!recent.length" class="p-5 text-sm text-gray-500">No orders yet. Orders for your live products appear here.</p>
    </div>
</template>
