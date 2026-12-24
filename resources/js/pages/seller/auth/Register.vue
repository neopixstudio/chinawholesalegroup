<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AuthCard from '@/components/panel/AuthCard.vue';
import FormField from '@/components/panel/FormField.vue';
import { fieldClass } from '@/components/panel/fieldClass';

const form = useForm({ name: '', email: '', phone: '', store_name: '', password: '', password_confirmation: '' });
const submit = () => form.post('/seller/register', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <AuthCard title="Become a seller" subtitle="List your products in our shop. An admin reviews every new store before it goes live." badge="seller">
        <form class="space-y-4" @submit.prevent="submit">
            <FormField label="Your name" :error="form.errors.name" required>
                <input v-model="form.name" type="text" :class="fieldClass(form.errors.name)" required autocomplete="name" />
            </FormField>
            <FormField label="Store name" :error="form.errors.store_name" required>
                <input v-model="form.store_name" type="text" :class="fieldClass(form.errors.store_name)" required />
            </FormField>
            <FormField label="Email address" :error="form.errors.email" required>
                <input v-model="form.email" type="email" :class="fieldClass(form.errors.email)" required autocomplete="email" />
            </FormField>
            <FormField label="Phone" :error="form.errors.phone" required>
                <input v-model="form.phone" type="tel" :class="fieldClass(form.errors.phone)" required autocomplete="tel" />
            </FormField>
            <FormField label="Password" :error="form.errors.password" required>
                <input v-model="form.password" type="password" :class="fieldClass(form.errors.password)" required autocomplete="new-password" />
            </FormField>
            <FormField label="Confirm password" required>
                <input v-model="form.password_confirmation" type="password" :class="fieldClass()" required autocomplete="new-password" />
            </FormField>
            <button type="submit" :disabled="form.processing" class="w-full py-3 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold text-sm disabled:opacity-60 cursor-pointer">Create seller account</button>
        </form>
        <template #footer>Already a seller? <Link href="/seller/login" class="font-semibold text-teal-600 hover:underline">Sign in</Link></template>
    </AuthCard>
</template>
