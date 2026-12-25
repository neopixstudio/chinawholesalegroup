<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';
import EmptyState from '@/components/panel/EmptyState.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import Pagination from '@/components/panel/Pagination.vue';
import StatTile from '@/components/panel/StatTile.vue';
import { badgeClass, date, money } from '@/components/panel/format';

const props = defineProps<{ balance: any; rate: number; earnings: { data: any[]; links: any[] }; filters: { status?: string } }>();
const status = ref(props.filters.status ?? '');
const apply = () => router.get('/seller/earnings', status.value ? { status: status.value } : {}, { preserveState: true, replace: true });

const picked = ref<number[]>([]);
const csvColumns = {
    Order: (r: any) => r.order_number,
    Date: (r: any) => date(r.ordered_at),
    Product: (r: any) => r.product_title,
    Quantity: (r: any) => r.quantity,
    Sale: (r: any) => r.gross,
    Commission: (r: any) => r.commission,
    'You earn': (r: any) => r.net,
    Status: (r: any) => r.status,
};
</script>

<template>
    <Head title="Earnings" />
    <PageHeader title="Earnings" :subtitle="`Each order line earns its total less the ${rate}% commission. It becomes available once the order is delivered and the hold period has passed.`" />

    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <StatTile label="Available" :value="money(balance.available)" accent />
        <StatTile label="On its way" :value="money(balance.upcoming)" />
        <StatTile label="Requested" :value="money(balance.requested)" hint="Withdrawals being processed" />
        <StatTile label="Paid out" :value="money(balance.paid)" />
    </div>

    <select v-model="status" class="mb-4 px-3 py-2 rounded-lg border border-gray-200 text-sm" @change="apply">
        <option value="">All earnings</option>
        <option value="available">Available</option>
        <option value="pending">On its way</option>
        <option value="cancelled">Cancelled</option>
    </select>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
        <table v-if="earnings.data.length" class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs font-bold text-gray-500 uppercase">
                <tr><th class="p-3 pr-0 w-8"><BulkCheck v-model="picked" :all="earnings.data.map((r) => r.id)" /></th><th class="p-3">Order</th><th class="p-3">Product</th><th class="p-3 text-right">Sale</th><th class="p-3 text-right">Commission</th><th class="p-3 text-right">You earn</th><th class="p-3">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <tr v-for="row in earnings.data" :key="row.id">
                    <td class="p-3 pr-0"><BulkCheck v-model="picked" :id="row.id" /></td>
                    <td class="p-3"><div class="font-semibold">{{ row.order_number }}</div><div class="text-xs text-gray-500">{{ date(row.ordered_at) }}</div></td>
                    <td class="p-3">{{ row.product_title }} × {{ row.quantity }}</td>
                    <td class="p-3 text-right">{{ money(row.gross) }}</td>
                    <td class="p-3 text-right text-gray-500">{{ money(row.commission) }} ({{ row.rate }}%)</td>
                    <td class="p-3 text-right font-semibold">{{ money(row.net) }}</td>
                    <td class="p-3">
                        <span class="px-2 py-0.5 rounded-full border text-xs font-semibold capitalize" :class="badgeClass(row.status)">{{ row.status }}</span>
                        <div v-if="row.status === 'pending' && row.available_at" class="text-xs text-gray-500 mt-0.5">from {{ date(row.available_at) }}</div>
                    </td>
                </tr>
            </tbody>
        </table>
        <EmptyState v-else title="No earnings yet" />
    </div>
    <Pagination :links="earnings.links" />
    <BulkBar v-model="picked" :rows="earnings.data" :csv="csvColumns" csv-name="earnings" />
</template>
