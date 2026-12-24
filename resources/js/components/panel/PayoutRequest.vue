<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { fieldClass } from '@/components/panel/fieldClass';
import { money } from '@/components/panel/format';

const props = defineProps<{
    action: string; available: number; minimum: number; canRequest: boolean; blockedReason: string;
    payout: { method: string | null; details: string | null }; profileHref: string;
}>();

const form = useForm({ amount: '' as number | string });
const submit = () => form.post(props.action, { preserveScroll: true, onSuccess: () => form.reset() });
</script>

<template>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <h2 class="font-bold text-gray-900 mb-1">Request a withdrawal</h2>
        <p class="text-sm text-gray-500 mb-4">You can withdraw up to {{ money(available) }}. The minimum is {{ money(minimum) }}.</p>
        <div v-if="payout.details" class="mb-4 text-sm rounded-lg bg-gray-50 border border-gray-100 p-3">
            <div class="text-xs font-bold text-gray-500 uppercase">Paid to</div>
            <div class="text-gray-800">{{ payout.method }} — {{ payout.details }}</div>
            <Link :href="profileHref" class="text-xs text-teal-600 hover:underline">Change</Link>
        </div>
        <p v-if="!canRequest" class="text-sm text-amber-700">{{ blockedReason }} <Link :href="profileHref" class="font-semibold underline">Open profile</Link></p>
        <form v-else class="flex flex-wrap items-start gap-2" @submit.prevent="submit">
            <div>
                <input v-model="form.amount" type="number" step="0.01" :min="minimum" :max="available" placeholder="Amount (৳)" :class="fieldClass(form.errors.amount)" class="w-44" required />
                <span v-if="form.errors.amount" class="block text-red-500 text-xs mt-1">{{ form.errors.amount }}</span>
            </div>
            <button type="button" class="px-3 py-2.5 rounded-lg border border-gray-200 text-sm" @click="form.amount = available">All</button>
            <button type="submit" :disabled="form.processing || available < minimum" class="px-4 py-2.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-bold disabled:opacity-50 cursor-pointer">Request</button>
        </form>
    </div>
</template>
