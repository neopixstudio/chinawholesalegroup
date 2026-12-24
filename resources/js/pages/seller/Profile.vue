<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import FormField from '@/components/panel/FormField.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import { fieldClass } from '@/components/panel/fieldClass';

const props = defineProps<{ profile: any; payoutMethods: Record<string, string> }>();

const form = useForm({
    name: props.profile.name ?? '', phone: props.profile.phone ?? '', store_name: props.profile.store_name ?? '',
    description: props.profile.description ?? '', payout_method: props.profile.payout_method ?? '', payout_details: props.profile.payout_details ?? '',
    store_logo: null as File | null, _method: 'put',
});
const save = () => form.transform((data) => ({ ...data, payout_method: data.payout_method || null })).post('/seller/profile', { forceFormData: true, preserveScroll: true });

const password = useForm({ current_password: '', password: '', password_confirmation: '' });
const changePassword = () => password.put('/seller/profile/password', { preserveScroll: true, onSuccess: () => password.reset() });
</script>

<template>
    <Head title="Store profile" />
    <PageHeader title="Store profile" :subtitle="`Commission on your sales: ${profile.rate}%`">
        <a v-if="profile.verified && profile.slug" :href="`/store/${profile.slug}`" target="_blank" class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm font-semibold text-gray-700">View store page</a>
    </PageHeader>

    <div class="grid lg:grid-cols-2 gap-6">
        <form class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4" @submit.prevent="save">
            <h2 class="font-bold text-gray-900">Store</h2>
            <div class="flex items-center gap-4">
                <img v-if="profile.store_logo" :src="profile.store_logo" alt="" class="w-16 h-16 rounded-lg object-cover border border-gray-100" />
                <FormField label="Logo" :error="form.errors.store_logo">
                    <input type="file" accept="image/*" class="text-sm" @change="form.store_logo = ($event.target as HTMLInputElement).files?.[0] ?? null" />
                </FormField>
            </div>
            <FormField label="Store name" :error="form.errors.store_name" required><input v-model="form.store_name" :class="fieldClass(form.errors.store_name)" required /></FormField>
            <FormField label="About the store" :error="form.errors.description"><textarea v-model="form.description" rows="3" :class="fieldClass(form.errors.description)" /></FormField>
            <FormField label="Your name" :error="form.errors.name" required><input v-model="form.name" :class="fieldClass(form.errors.name)" required /></FormField>
            <FormField label="Phone" :error="form.errors.phone"><input v-model="form.phone" type="tel" :class="fieldClass(form.errors.phone)" /></FormField>
            <FormField label="Email" hint="Ask the marketplace team to change your sign-in email."><input :value="profile.email" disabled :class="fieldClass()" class="bg-gray-50" /></FormField>

            <h2 class="font-bold text-gray-900 pt-2">Payouts</h2>
            <FormField label="Payout method" :error="form.errors.payout_method">
                <select v-model="form.payout_method" :class="fieldClass(form.errors.payout_method)">
                    <option value="">Choose</option>
                    <option v-for="(label, code) in payoutMethods" :key="code" :value="code">{{ label }}</option>
                </select>
            </FormField>
            <FormField label="Account details" :error="form.errors.payout_details" hint="Account name and number, e.g. bKash personal 017XXXXXXXX.">
                <textarea v-model="form.payout_details" rows="2" :class="fieldClass(form.errors.payout_details)" />
            </FormField>
            <button type="submit" :disabled="form.processing" class="px-5 py-2.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-bold cursor-pointer">Save profile</button>
        </form>

        <form class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4 h-fit" @submit.prevent="changePassword">
            <h2 class="font-bold text-gray-900">Change password</h2>
            <FormField label="Current password" :error="password.errors.current_password" required><input v-model="password.current_password" type="password" :class="fieldClass(password.errors.current_password)" required autocomplete="current-password" /></FormField>
            <FormField label="New password" :error="password.errors.password" required><input v-model="password.password" type="password" :class="fieldClass(password.errors.password)" required autocomplete="new-password" /></FormField>
            <FormField label="Confirm new password" required><input v-model="password.password_confirmation" type="password" :class="fieldClass()" required autocomplete="new-password" /></FormField>
            <button type="submit" :disabled="password.processing" class="px-5 py-2.5 rounded-lg bg-gray-900 text-white text-sm font-bold cursor-pointer">Change password</button>
        </form>
    </div>
</template>
