<template>

    <AppShell variant="header">
        <AppHeader :breadcrumbs="breadcrumbs" />
        <AppContent variant="header">
            <slot />
        </AppContent>
        <Toaster />
    </AppShell>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import AppContent from '@/components/AppContent.vue';
import AppHeader from '@/components/AppHeader.vue';
import AppShell from '@/components/AppShell.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};


export default /*@__PURE__*/_defineComponent({
  props: {
    breadcrumbs: { type: Array, required: false, default: () => [] }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();



const __returned__ = { AppContent, AppHeader, AppShell, get Toaster() { return Toaster } }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
