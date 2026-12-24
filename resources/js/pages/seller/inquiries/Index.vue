<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Bell, Check, CheckCheck, Lock, Mail, Phone, User } from '@lucide/vue';
import EmptyState from '@/components/panel/EmptyState.vue';
import PageHeader from '@/components/panel/PageHeader.vue';

type Inquiry = {
    id: number; customer_name: string; customer_email: string | null; customer_phone: string | null;
    status: string; product_title: string; claimed_by: string | null; claimed_by_me: boolean;
};
defineProps<{ notifications: { id: number; title: string; message: string; time: string; inquiry: Inquiry | null }[] }>();

const claim = (inquiry: Inquiry) => {
    if (confirm('Claim this customer inquiry? Other sellers of this product will see that you claimed it.')) {
        router.post(`/seller/inquiries/${inquiry.id}/claim`, {}, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Inquiries" />
    <PageHeader title="Inquiries" subtitle="Customers asking about your products. Claim one to see their contact details." />

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm divide-y divide-gray-100">
        <div v-for="notif in notifications" :key="notif.id" class="p-5 flex flex-col md:flex-row justify-between gap-5">
            <div class="flex gap-4 items-start flex-1 min-w-0">
                <div class="w-10 h-10 rounded-full flex items-center justify-center bg-teal-50 text-teal-600 shrink-0"><Bell :size="20" /></div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-bold text-gray-900 text-sm">{{ notif.title }}</h2>
                        <span class="text-xs text-gray-400 font-semibold">{{ notif.time }}</span>
                    </div>
                    <p class="text-xs text-gray-600 mt-1">{{ notif.message }}</p>
                    <div v-if="notif.inquiry" class="mt-4 border border-gray-100 bg-gray-50/50 rounded-xl p-3.5 space-y-2 max-w-lg text-xs">
                        <div class="flex items-center gap-2 font-semibold text-gray-800"><User :size="13" class="text-gray-400" /> {{ notif.inquiry.customer_name }}</div>
                        <div v-if="notif.inquiry.customer_email" class="flex items-center gap-2">
                            <Mail :size="13" class="text-gray-400" />
                            <a :href="`mailto:${notif.inquiry.customer_email}`" class="text-teal-600 hover:underline">{{ notif.inquiry.customer_email }}</a>
                        </div>
                        <div v-else-if="notif.inquiry.status === 'pending'" class="flex items-center gap-2 text-gray-500">
                            <Lock :size="13" class="text-gray-400" /> Claim this inquiry to see the customer's email and phone.
                        </div>
                        <div v-if="notif.inquiry.customer_phone" class="flex items-center gap-2 text-gray-700"><Phone :size="13" class="text-gray-400" /> {{ notif.inquiry.customer_phone }}</div>
                        <div class="pt-1 border-t border-gray-100 text-gray-500">Product: <span class="font-bold text-gray-800">{{ notif.inquiry.product_title }}</span></div>
                    </div>
                </div>
            </div>
            <div v-if="notif.inquiry" class="shrink-0 self-start md:self-center">
                <button v-if="notif.inquiry.status === 'pending'" type="button" class="px-5 py-2 bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs rounded-lg flex items-center gap-1.5 cursor-pointer" @click="claim(notif.inquiry)">
                    <Check :size="14" /> Claim &amp; respond
                </button>
                <span v-else-if="notif.inquiry.claimed_by_me" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-green-50 border border-green-200 text-green-700 text-xs font-bold">
                    <CheckCheck :size="14" /> Claimed by you
                </span>
                <span v-else class="inline-flex px-3 py-1.5 rounded-lg bg-gray-100 border border-gray-200 text-gray-500 text-xs font-bold">Claimed by {{ notif.inquiry.claimed_by }}</span>
            </div>
        </div>
        <EmptyState v-if="!notifications.length" title="No inquiries yet" text="When customers ask about your products, their requests appear here." />
    </div>
</template>
