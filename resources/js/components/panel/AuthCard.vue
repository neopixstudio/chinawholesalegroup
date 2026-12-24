<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

defineProps<{ title: string; subtitle: string; badge: string }>();
</script>

<template>
    <Head :title="title" />
    <div class="flex-1 flex items-center justify-center p-4 py-10">
        <div class="bg-white w-full max-w-md p-8 md:p-10 rounded-2xl shadow-sm border border-gray-100 relative overflow-hidden">
            <div class="absolute top-0 right-0 bg-teal-600 text-white text-[10px] font-bold px-3 py-1 rounded-bl-lg uppercase tracking-wider">{{ badge }}</div>
            <h1 class="text-2xl font-black text-gray-900 mb-1">{{ title }}</h1>
            <p class="text-sm text-gray-600 font-medium mb-6">{{ subtitle }}</p>
            <slot />
            <div class="mt-6 text-center text-sm text-gray-600"><slot name="footer" /></div>
            <div class="mt-3 text-center"><Link href="/" class="text-xs text-gray-400 hover:text-teal-600">Back to the shop</Link></div>
        </div>
    </div>
</template>
