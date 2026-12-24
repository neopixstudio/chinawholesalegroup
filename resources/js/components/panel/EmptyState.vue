<script setup lang="ts">
defineProps<{ title: string; text?: string }>();
</script>

<template>
    <div class="flex flex-col items-center justify-center py-16 px-4 text-center">
        <h2 class="text-base font-bold text-gray-800 mb-1">{{ title }}</h2>
        <p v-if="text" class="text-sm text-gray-500 max-w-sm">{{ text }}</p>
        <slot />
    </div>
</template>
