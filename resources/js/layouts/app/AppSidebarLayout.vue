<template>

    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <slot />
        </AppContent>
        <Toaster />
    </AppShell>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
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



const __returned__ = { AppContent, AppShell, AppSidebar, AppSidebarHeader, get Toaster() { return Toaster } }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
