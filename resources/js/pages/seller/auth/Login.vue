<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AuthCard from '@/components/panel/AuthCard.vue';
import FormField from '@/components/panel/FormField.vue';
import { fieldClass } from '@/components/panel/fieldClass';

defineProps<{ status?: string | null }>();

const form = useForm({ email: '', password: '', remember: false });
const submit = () => form.post('/seller/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <AuthCard title="Seller sign in" subtitle="Manage your products, orders and earnings" badge="seller">
        <div v-if="status" class="mb-4 text-sm font-medium text-green-600">{{ status }}</div>
        <form class="space-y-4" @submit.prevent="submit">
            <FormField label="Email address" :error="form.errors.email" required>
                <input v-model="form.email" type="email" :class="fieldClass(form.errors.email)" required autofocus autocomplete="email" />
            </FormField>
            <FormField label="Password" :error="form.errors.password" required>
                <input v-model="form.password" type="password" :class="fieldClass(form.errors.password)" required autocomplete="current-password" />
            </FormField>
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input v-model="form.remember" type="checkbox" class="rounded border-gray-300 text-teal-600" /> Keep me signed in
            </label>
            <button type="submit" :disabled="form.processing" class="w-full py-3 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold text-sm disabled:opacity-60 cursor-pointer">Sign in</button>
        </form>
        <template #footer>New seller? <Link href="/seller/register" class="font-semibold text-teal-600 hover:underline">Sign up</Link></template>
    </AuthCard>
</template>
