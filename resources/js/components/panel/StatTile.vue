<script setup lang="ts">
defineProps<{ label: string; value: string | number; hint?: string; accent?: boolean }>();
</script>

<template>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5" :class="accent ? 'ring-1 ring-teal-200' : ''">
        <div class="text-xs font-bold uppercase tracking-wide text-gray-500">{{ label }}</div>
        <div class="mt-1 text-2xl font-black" :class="accent ? 'text-teal-700' : 'text-gray-900'">{{ value }}</div>
        <div v-if="hint" class="mt-1 text-xs text-gray-500">{{ hint }}</div>
    </div>
</template>
