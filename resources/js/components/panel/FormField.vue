<script setup lang="ts">
defineProps<{ label: string; error?: string; required?: boolean; hint?: string }>();
</script>

<template>
    <label class="block">
        <span class="block text-xs font-bold text-gray-800 mb-1.5"><span v-if="required" class="text-red-500">*</span> {{ label }}</span>
        <slot />
        <span v-if="hint && !error" class="block text-xs text-gray-500 mt-1">{{ hint }}</span>
        <span v-if="error" class="block text-red-500 text-xs mt-1 font-medium">{{ error }}</span>
    </label>
</template>
