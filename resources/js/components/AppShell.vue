<template>

    <div v-if="variant === 'header'" class="flex min-h-screen w-full flex-col">
        <slot />
    </div>
    <SidebarProvider v-else :default-open="isOpen">
        <slot />
    </SidebarProvider>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import { usePage } from '@inertiajs/vue3';
import { SidebarProvider } from '@/components/ui/sidebar';
import type { AppVariant } from '@/types';

type Props = {
    variant?: AppVariant;
};


export default /*@__PURE__*/_defineComponent({
  props: {
    variant: { type: null, required: false, default: 'sidebar' }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();



const isOpen = usePage().props.sidebarOpen;

const __returned__ = { isOpen, get SidebarProvider() { return SidebarProvider } }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
