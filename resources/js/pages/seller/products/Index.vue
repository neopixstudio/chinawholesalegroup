<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, Pencil, Trash2 } from '@lucide/vue';
import { reactive, ref } from 'vue';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';
import EmptyState from '@/components/panel/EmptyState.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import Pagination from '@/components/panel/Pagination.vue';
import { badgeClass, money } from '@/components/panel/format';

type Row = { id: number; title: string; slug: string; image: string | null; base_price: number; stock: number; sold: number; is_active: boolean; review_status: string; review_note: string | null };
const props = defineProps<{ products: { data: Row[]; links: any[] }; filters: { status?: string; search?: string }; statuses: Record<string, string> }>();

const filters = reactive({ status: props.filters.status ?? '', search: props.filters.search ?? '' });
const apply = () => router.get('/seller/products', filters, { preserveState: true, replace: true });

const editingStock = ref<number | null>(null);
const stockValue = ref(0);
const startStock = (row: Row) => { editingStock.value = row.id; stockValue.value = row.stock; };
const saveStock = (row: Row) => router.patch(`/seller/products/${row.id}/stock`, { stock: stockValue.value }, {
    preserveScroll: true, onSuccess: () => (editingStock.value = null),
});
const remove = (row: Row) => confirm(`Remove "${row.title}" from your products?`) && router.delete(`/seller/products/${row.id}`, { preserveScroll: true });

const picked = ref<number[]>([]);
const reload = (page: number) => router.reload({ data: { page }, only: ['products'] });
const bulkActions = [{ name: 'delete', label: 'Remove', danger: true, confirm: 'Remove these products from your store?' }];
const csvColumns = {
    Product: (r: Row) => r.title,
    Price: (r: Row) => r.base_price,
    Stock: (r: Row) => r.stock,
    Sold: (r: Row) => r.sold,
    Status: (r: Row) => props.statuses[r.review_status] ?? r.review_status,
};
</script>

<template>
    <Head title="Products" />
    <PageHeader title="Products" subtitle="New products and edits go live once an admin approves them. Stock changes apply straight away.">
        <Link href="/seller/products/create" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-bold"><Plus :size="16" /> Add product</Link>
    </PageHeader>

    <div class="flex flex-wrap gap-2 mb-4">
        <input v-model="filters.search" type="search" placeholder="Search products" class="px-3 py-2 rounded-lg border border-gray-200 text-sm w-64" @keyup.enter="apply" />
        <select v-model="filters.status" class="px-3 py-2 rounded-lg border border-gray-200 text-sm" @change="apply">
            <option value="">All statuses</option>
            <option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option>
        </select>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
        <table v-if="products.data.length" class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs font-bold text-gray-500 uppercase">
                <tr><th class="p-3 pr-0 w-8"><BulkCheck v-model="picked" :all="products.data.map((r) => r.id)" /></th><th class="p-3">Product</th><th class="p-3">Price</th><th class="p-3">Stock</th><th class="p-3">Sold</th><th class="p-3">Status</th><th class="p-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <tr v-for="row in products.data" :key="row.id">
                    <td class="p-3 pr-0"><BulkCheck v-model="picked" :id="row.id" /></td>
                    <td class="p-3">
                        <div class="flex items-center gap-3">
                            <img v-if="row.image" :src="row.image" alt="" class="w-12 h-12 rounded-lg object-cover border border-gray-100" />
                            <div v-else class="w-12 h-12 rounded-lg bg-gray-100" />
                            <div class="min-w-0">
                                <a v-if="row.is_active" :href="`/product/${row.slug}`" target="_blank" class="font-semibold text-gray-900 hover:text-teal-600">{{ row.title }}</a>
                                <span v-else class="font-semibold text-gray-900">{{ row.title }}</span>
                                <p v-if="row.review_status === 'rejected' && row.review_note" class="text-xs text-red-600 mt-0.5">{{ row.review_note }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="p-3 whitespace-nowrap">{{ money(row.base_price) }}</td>
                    <td class="p-3">
                        <div v-if="editingStock === row.id" class="flex items-center gap-1">
                            <input v-model.number="stockValue" type="number" min="0" class="w-20 px-2 py-1 rounded border border-gray-200" @keyup.enter="saveStock(row)" />
                            <button type="button" class="text-xs font-bold text-teal-600" @click="saveStock(row)">Save</button>
                        </div>
                        <button v-else type="button" class="underline decoration-dotted text-gray-800" title="Change stock" @click="startStock(row)">{{ row.stock }}</button>
                    </td>
                    <td class="p-3">{{ row.sold }}</td>
                    <td class="p-3"><span class="px-2 py-0.5 rounded-full border text-xs font-semibold" :class="badgeClass(row.review_status)">{{ statuses[row.review_status] ?? row.review_status }}</span></td>
                    <td class="p-3 text-right whitespace-nowrap">
                        <Link :href="`/seller/products/${row.id}/edit`" class="inline-flex p-1.5 text-gray-500 hover:text-teal-600" title="Edit"><Pencil :size="16" /></Link>
                        <button type="button" class="inline-flex p-1.5 text-gray-500 hover:text-red-600" title="Remove" @click="remove(row)"><Trash2 :size="16" /></button>
                    </td>
                </tr>
            </tbody>
        </table>
        <EmptyState v-else title="No products yet" text="Add your first product. An admin reviews it before it appears in the shop." />
    </div>
    <Pagination :links="products.links" />
    <BulkBar v-model="picked" :rows="products.data" url="/seller/products/bulk" :actions="bulkActions" :pagination="products" @done="reload" :csv="csvColumns" csv-name="products" />
</template>
