<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import BarChart from '@/components/admin/BarChart.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import StatTile from '@/components/panel/StatTile.vue';
import { money } from '@/components/panel/format';

defineProps<{
    stats: { clicks: number; orders: number; conversion: number; available: number; upcoming: number; lifetime: number; rate: number };
    chart: { label: string; value: number; note: string }[];
}>();
</script>

<template>
    <Head title="Dashboard" />
    <PageHeader title="Dashboard" :subtitle="`You earn ${stats.rate}% of every order placed through your links.`">
        <Link href="/affiliate/links" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-bold">Get links</Link>
    </PageHeader>

    <div class="grid sm:grid-cols-3 gap-4 mb-4">
        <StatTile label="Clicks (30 days)" :value="stats.clicks" />
        <StatTile label="Orders (30 days)" :value="stats.orders" />
        <StatTile label="Conversion" :value="`${stats.conversion}%`" hint="Orders per click" />
    </div>
    <div class="grid sm:grid-cols-3 gap-4 mb-6">
        <StatTile label="Available to withdraw" :value="money(stats.available)" accent />
        <StatTile label="On its way" :value="money(stats.upcoming)" hint="Orders not yet delivered or still on hold" />
        <StatTile label="Earned in total" :value="money(stats.lifetime)" />
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <h2 class="font-bold text-gray-900 mb-4">Clicks, last 30 days</h2>
        <BarChart :points="chart" format="number" height="14rem" />
    </div>
</template>
