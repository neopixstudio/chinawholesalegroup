<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AuthCard from '@/components/panel/AuthCard.vue';
import FormField from '@/components/panel/FormField.vue';
import { fieldClass } from '@/components/panel/fieldClass';

const form = useForm({ name: '', email: '', phone: '', website: '', promo_method: '', password: '', password_confirmation: '' });
const submit = () => form.post('/affiliate/register', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <AuthCard title="Join the affiliate programme" subtitle="Share links to our products and earn a commission on every order they bring. We review each application." badge="affiliate">
        <form class="space-y-4" @submit.prevent="submit">
            <FormField label="Your name" :error="form.errors.name" required>
                <input v-model="form.name" type="text" :class="fieldClass(form.errors.name)" required autocomplete="name" />
            </FormField>
            <FormField label="Email address" :error="form.errors.email" required>
                <input v-model="form.email" type="email" :class="fieldClass(form.errors.email)" required autocomplete="email" />
            </FormField>
            <FormField label="Phone" :error="form.errors.phone" required>
                <input v-model="form.phone" type="tel" :class="fieldClass(form.errors.phone)" required autocomplete="tel" />
            </FormField>
            <FormField label="Website or social page" :error="form.errors.website" hint="Optional, e.g. https://facebook.com/yourpage">
                <input v-model="form.website" type="url" :class="fieldClass(form.errors.website)" />
            </FormField>
            <FormField label="How will you promote us?" :error="form.errors.promo_method">
                <textarea v-model="form.promo_method" rows="2" :class="fieldClass(form.errors.promo_method)" />
            </FormField>
            <FormField label="Password" :error="form.errors.password" required>
                <input v-model="form.password" type="password" :class="fieldClass(form.errors.password)" required autocomplete="new-password" />
            </FormField>
            <FormField label="Confirm password" required>
                <input v-model="form.password_confirmation" type="password" :class="fieldClass()" required autocomplete="new-password" />
            </FormField>
            <button type="submit" :disabled="form.processing" class="w-full py-3 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold text-sm disabled:opacity-60 cursor-pointer">Apply</button>
        </form>
        <template #footer>Already an affiliate? <Link href="/affiliate/login" class="font-semibold text-teal-600 hover:underline">Sign in</Link></template>
    </AuthCard>
</template>
