<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';
import EmptyState from '@/components/panel/EmptyState.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import Pagination from '@/components/panel/Pagination.vue';
import PayoutRequest from '@/components/panel/PayoutRequest.vue';
import { badgeClass, date, money } from '@/components/panel/format';

defineProps<{ balance: any; minimum: number; payout: any; canRequest: boolean; withdrawals: { data: any[]; links: any[] } }>();
const page = usePage<any>();
const blockedReason = computed(() => page.props.auth?.seller?.verified === false
    ? 'Your store must be verified before you can withdraw.'
    : 'Add your payout details in Store profile first.');

const picked = ref<number[]>([]);
const csvColumns = {
    Requested: (r: any) => date(r.requested_at),
    Amount: (r: any) => r.amount,
    Method: (r: any) => r.method,
    Transaction: (r: any) => r.transaction_id,
    Status: (r: any) => r.status,
    Notes: (r: any) => r.notes,
};
</script>

<template>
    <Head title="Withdrawals" />
    <PageHeader title="Withdrawals" subtitle="Ask for your available earnings to be paid out. An admin pays it and adds the transaction ID." />

    <div class="grid lg:grid-cols-3 gap-6">
        <PayoutRequest action="/seller/withdrawals" :available="balance.available" :minimum="minimum" :can-request="canRequest"
            :blocked-reason="blockedReason" :payout="payout" profile-href="/seller/profile" />

        <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
            <table v-if="withdrawals.data.length" class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs font-bold text-gray-500 uppercase">
                    <tr><th class="p-3 pr-0 w-8"><BulkCheck v-model="picked" :all="withdrawals.data.map((r) => r.id)" /></th><th class="p-3">Requested</th><th class="p-3 text-right">Amount</th><th class="p-3">Method</th><th class="p-3">Transaction</th><th class="p-3">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="row in withdrawals.data" :key="row.id">
                        <td class="p-3 pr-0"><BulkCheck v-model="picked" :id="row.id" /></td>
                        <td class="p-3">{{ date(row.requested_at) }}</td>
                        <td class="p-3 text-right font-semibold">{{ money(row.amount) }}</td>
                        <td class="p-3">{{ row.method ?? '—' }}</td>
                        <td class="p-3 font-mono text-xs">{{ row.transaction_id ?? '—' }}</td>
                        <td class="p-3">
                            <span class="px-2 py-0.5 rounded-full border text-xs font-semibold capitalize" :class="badgeClass(row.status)">{{ row.status }}</span>
                            <div v-if="row.notes" class="text-xs text-gray-500 mt-0.5">{{ row.notes }}</div>
                        </td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-else title="No withdrawals yet" />
        </div>
    </div>
    <Pagination :links="withdrawals.links" />
    <BulkBar v-model="picked" :rows="withdrawals.data" :csv="csvColumns" csv-name="withdrawals" />
</template>
