<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import CopyLink from '@/components/panel/CopyLink.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import { money } from '@/components/panel/format';

defineProps<{ code: string; homeLink: string; approved: boolean }>();

const search = ref('');
const products = ref<{ id: number; title: string; image: string | null; price: number; link: string }[]>([]);
const loading = ref(false);
const find = async () => {
    loading.value = true;
    try {
        const response = await fetch(`/affiliate/links/products?search=${encodeURIComponent(search.value)}`, { headers: { Accept: 'application/json' } });
        products.value = (await response.json()).products ?? [];
    } finally {
        loading.value = false;
    }
};
find();
</script>

<template>
    <Head title="Links" />
    <PageHeader title="Referral links" subtitle="Anyone who opens one of your links and orders within 30 days counts as your referral." />

    <p v-if="!approved" class="mb-5 text-sm text-amber-700">Your links start earning once your account is approved.</p>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 mb-6 space-y-3">
        <div class="text-sm text-gray-600">Your code: <span class="font-mono font-bold text-gray-900">{{ code }}</span>. Add <span class="font-mono">?ref={{ code }}</span> to any page of the shop.</div>
        <div>
            <div class="text-xs font-bold text-gray-500 uppercase mb-1">Home page</div>
            <CopyLink :value="homeLink" />
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <h2 class="font-bold text-gray-900 mb-3">Link to a product</h2>
        <form class="flex gap-2 mb-4" @submit.prevent="find">
            <input v-model="search" type="search" placeholder="Search products" class="flex-1 px-3 py-2 rounded-lg border border-gray-200 text-sm" />
            <button type="submit" class="px-4 py-2 rounded-lg bg-gray-900 text-white text-sm font-bold cursor-pointer">Search</button>
        </form>
        <p v-if="loading" class="text-sm text-gray-500">Searching…</p>
        <div v-else class="divide-y divide-gray-100">
            <div v-for="product in products" :key="product.id" class="py-3 flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex items-center gap-3 sm:w-72 shrink-0">
                    <img v-if="product.image" :src="product.image" alt="" class="w-12 h-12 rounded-lg object-cover border border-gray-100" />
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-gray-900 truncate">{{ product.title }}</div>
                        <div class="text-xs text-gray-500">{{ money(product.price) }}</div>
                    </div>
                </div>
                <CopyLink :value="product.link" class="flex-1" />
            </div>
            <p v-if="!products.length" class="text-sm text-gray-500 py-3">No products found.</p>
        </div>
    </div>
</template>
