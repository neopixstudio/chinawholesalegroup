<template>

    <header
        class="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>
    </header>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';


export default /*@__PURE__*/_defineComponent({
  props: {
    breadcrumbs: { type: Array, required: false, default: () => [] }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();



const __returned__ = { Breadcrumbs, get SidebarTrigger() { return SidebarTrigger } }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
