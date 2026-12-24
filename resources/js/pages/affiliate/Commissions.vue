<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import EmptyState from '@/components/panel/EmptyState.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import Pagination from '@/components/panel/Pagination.vue';
import StatTile from '@/components/panel/StatTile.vue';
import { badgeClass, date, money } from '@/components/panel/format';

defineProps<{ balance: any; rate: number; commissions: { data: any[]; links: any[] } }>();
</script>

<template>
    <Head title="Commissions" />
    <PageHeader title="Commissions" :subtitle="`${rate}% of each referred order's products, after discounts. Available once the order is delivered and the hold period has passed.`" />

    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <StatTile label="Available" :value="money(balance.available)" accent />
        <StatTile label="On its way" :value="money(balance.upcoming)" />
        <StatTile label="Requested" :value="money(balance.requested)" />
        <StatTile label="Paid out" :value="money(balance.paid)" />
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
        <table v-if="commissions.data.length" class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs font-bold text-gray-500 uppercase">
                <tr><th class="p-3">Order</th><th class="p-3">Date</th><th class="p-3 text-right">Order value</th><th class="p-3 text-right">Commission</th><th class="p-3">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <tr v-for="row in commissions.data" :key="row.id">
                    <td class="p-3 font-mono">{{ row.order_ref }}</td>
                    <td class="p-3">{{ date(row.ordered_at) }}</td>
                    <td class="p-3 text-right">{{ money(row.base) }}</td>
                    <td class="p-3 text-right font-semibold">{{ money(row.amount) }} <span class="text-xs text-gray-500 font-normal">({{ row.rate }}%)</span></td>
                    <td class="p-3">
                        <span class="px-2 py-0.5 rounded-full border text-xs font-semibold capitalize" :class="badgeClass(row.status)">{{ row.status }}</span>
                        <div v-if="row.status === 'pending' && row.available_at" class="text-xs text-gray-500 mt-0.5">from {{ date(row.available_at) }}</div>
                    </td>
                </tr>
            </tbody>
        </table>
        <EmptyState v-else title="No commissions yet" text="Share your links. Orders placed through them appear here." />
    </div>
    <Pagination :links="commissions.links" />
</template>
