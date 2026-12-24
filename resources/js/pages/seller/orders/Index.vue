<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import EmptyState from '@/components/panel/EmptyState.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import Pagination from '@/components/panel/Pagination.vue';
import { fieldClass } from '@/components/panel/fieldClass';
import { badgeClass, date, money } from '@/components/panel/format';

const props = defineProps<{ lines: { data: any[]; links: any[] }; filters: { status?: string; search?: string }; fulfilment: Record<string, string> }>();

const filters = reactive({ status: props.filters.status ?? '', search: props.filters.search ?? '' });
const apply = () => router.get('/seller/orders', filters, { preserveState: true, replace: true });

const steps = Object.keys(props.fulfilment);
const editing = ref<number | null>(null);
const form = useForm({ fulfilment_status: '', fulfilment_tracking: '', fulfilment_note: '' });
const open = (line: any) => {
    editing.value = line.id;
    form.clearErrors();
    form.fulfilment_status = line.fulfilment_status;
    form.fulfilment_tracking = line.fulfilment_tracking ?? '';
    form.fulfilment_note = line.fulfilment_note ?? '';
};
const save = (line: any) => form.patch(`/seller/orders/items/${line.id}`, { preserveScroll: true, onSuccess: () => (editing.value = null) });
const nextSteps = (line: any) => steps.filter((step) => steps.indexOf(step) >= steps.indexOf(line.fulfilment_status));
</script>

<template>
    <Head title="Orders" />
    <PageHeader title="Orders" subtitle="Lines of customer orders for your products. Mark each one as you prepare and send it to our warehouse." />

    <div class="flex flex-wrap gap-2 mb-4">
        <input v-model="filters.search" type="search" placeholder="Order number" class="px-3 py-2 rounded-lg border border-gray-200 text-sm w-56" @keyup.enter="apply" />
        <select v-model="filters.status" class="px-3 py-2 rounded-lg border border-gray-200 text-sm" @change="apply">
            <option value="">All lines</option>
            <option v-for="(label, key) in fulfilment" :key="key" :value="key">{{ label }}</option>
        </select>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm divide-y divide-gray-100">
        <div v-for="line in lines.data" :key="line.id" class="p-5">
            <div class="flex flex-col md:flex-row md:items-center gap-4">
                <img v-if="line.image" :src="line.image" alt="" class="w-14 h-14 rounded-lg object-cover border border-gray-100" />
                <div class="flex-1 min-w-0">
                    <div class="font-semibold text-gray-900">{{ line.product_title }} <span class="text-gray-500 font-normal">× {{ line.quantity }}</span></div>
                    <div v-if="line.options" class="text-xs text-gray-500">{{ Object.entries(line.options).map(([k, v]) => `${k}: ${v}`).join(' · ') }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">
                        {{ line.order_number }} · {{ date(line.ordered_at) }} · {{ line.customer_name }}<span v-if="line.city">, {{ line.city }}</span> · Order {{ line.order_status_label }}
                    </div>
                </div>
                <div class="text-sm text-right">
                    <div>{{ money(line.subtotal) }}</div>
                    <div class="text-xs text-gray-500">You earn {{ money(line.net) }}</div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-full border text-xs font-semibold" :class="badgeClass(line.fulfilment_status)">{{ fulfilment[line.fulfilment_status] }}</span>
                    <button v-if="!line.is_void && line.fulfilment_status !== 'dispatched'" type="button" class="text-sm font-semibold text-teal-600" @click="open(line)">Update</button>
                    <span v-if="line.is_void" class="text-xs font-semibold text-red-600">Cancelled</span>
                </div>
            </div>
            <p v-if="line.fulfilment_tracking || line.fulfilment_note" class="text-xs text-gray-500 mt-2">
                <span v-if="line.fulfilment_tracking">Tracking {{ line.fulfilment_tracking }}. </span>{{ line.fulfilment_note }}
            </p>

            <form v-if="editing === line.id" class="mt-4 grid sm:grid-cols-4 gap-3 items-start bg-gray-50 rounded-xl p-4" @submit.prevent="save(line)">
                <select v-model="form.fulfilment_status" :class="fieldClass(form.errors.fulfilment_status)">
                    <option v-for="step in nextSteps(line)" :key="step" :value="step">{{ fulfilment[step] }}</option>
                </select>
                <input v-model="form.fulfilment_tracking" type="text" placeholder="Tracking number (optional)" :class="fieldClass(form.errors.fulfilment_tracking)" />
                <input v-model="form.fulfilment_note" type="text" placeholder="Note (optional)" :class="fieldClass(form.errors.fulfilment_note)" />
                <div class="flex gap-2">
                    <button type="submit" :disabled="form.processing" class="px-4 py-2.5 rounded-lg bg-teal-600 text-white text-sm font-bold cursor-pointer">Save</button>
                    <button type="button" class="px-3 py-2.5 text-sm text-gray-600" @click="editing = null">Cancel</button>
                </div>
                <p v-if="form.errors.fulfilment_status" class="sm:col-span-4 text-xs text-red-500">{{ form.errors.fulfilment_status }}</p>
            </form>
        </div>
        <EmptyState v-if="!lines.data.length" title="No orders yet" text="When customers order your live products, the lines appear here." />
    </div>
    <Pagination :links="lines.links" />
</template>
