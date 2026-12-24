<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{ links: { url: string | null; label: string; active: boolean }[] }>();
</script>

<template>
    <nav v-if="links.length > 3" class="flex flex-wrap gap-1 mt-4">
        <template v-for="link in links" :key="link.label">
            <Link v-if="link.url" :href="link.url" preserve-scroll class="px-3 py-1.5 rounded-lg text-sm border"
                :class="link.active ? 'bg-teal-600 text-white border-teal-600' : 'bg-white text-gray-700 border-gray-200 hover:border-teal-500'">
                <span v-html="link.label" />
            </Link>
            <span v-else class="px-3 py-1.5 rounded-lg text-sm border border-gray-100 text-gray-300" v-html="link.label" />
        </template>
    </nav>
</template>
