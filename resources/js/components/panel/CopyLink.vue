<script setup lang="ts">
import { Check, Copy } from '@lucide/vue';
import { ref } from 'vue';

const props = defineProps<{ value: string }>();
const copied = ref(false);
const copy = async () => {
    await navigator.clipboard.writeText(props.value);
    copied.value = true;
    setTimeout(() => (copied.value = false), 1500);
};
</script>

<template>
    <div class="flex items-stretch gap-2">
        <input :value="value" readonly class="flex-1 min-w-0 px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 text-sm font-mono" @focus="($event.target as HTMLInputElement).select()" />
        <button type="button" class="px-3 rounded-lg border text-sm font-semibold flex items-center gap-1 cursor-pointer"
            :class="copied ? 'border-teal-500 text-teal-700 bg-teal-50' : 'border-gray-200 text-gray-700 hover:border-teal-500'" @click="copy">
            <Check v-if="copied" :size="14" /><Copy v-else :size="14" /> {{ copied ? 'Copied' : 'Copy' }}
        </button>
    </div>
</template>
