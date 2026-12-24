<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import FormField from '@/components/panel/FormField.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import { fieldClass } from '@/components/panel/fieldClass';

const props = defineProps<{ profile: any; payoutMethods: Record<string, string> }>();

const form = useForm({
    name: props.profile.name ?? '', phone: props.profile.phone ?? '', website: props.profile.website ?? '', promo_method: props.profile.promo_method ?? '',
    payout_method: props.profile.payout_method ?? '', payout_details: props.profile.payout_details ?? '',
});
const save = () => form.transform((data) => ({ ...data, payout_method: data.payout_method || null, website: data.website || null })).put('/affiliate/profile', { preserveScroll: true });

const password = useForm({ current_password: '', password: '', password_confirmation: '' });
const changePassword = () => password.put('/affiliate/profile/password', { preserveScroll: true, onSuccess: () => password.reset() });
</script>

<template>
    <Head title="Profile" />
    <PageHeader title="Profile" :subtitle="`Code ${profile.code} · commission ${profile.rate}% · ${profile.status}`" />

    <div class="grid lg:grid-cols-2 gap-6">
        <form class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4" @submit.prevent="save">
            <h2 class="font-bold text-gray-900">About you</h2>
            <FormField label="Name" :error="form.errors.name" required><input v-model="form.name" :class="fieldClass(form.errors.name)" required /></FormField>
            <FormField label="Phone" :error="form.errors.phone"><input v-model="form.phone" type="tel" :class="fieldClass(form.errors.phone)" /></FormField>
            <FormField label="Email" hint="Ask the marketplace team to change your sign-in email."><input :value="profile.email" disabled :class="fieldClass()" class="bg-gray-50" /></FormField>
            <FormField label="Website or social page" :error="form.errors.website"><input v-model="form.website" type="url" :class="fieldClass(form.errors.website)" /></FormField>
            <FormField label="How you promote us" :error="form.errors.promo_method"><textarea v-model="form.promo_method" rows="2" :class="fieldClass(form.errors.promo_method)" /></FormField>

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
