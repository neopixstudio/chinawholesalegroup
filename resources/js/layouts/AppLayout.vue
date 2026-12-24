<template>

    <AppLayout :breadcrumbs="breadcrumbs">
        <slot />
    </AppLayout>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';


export default /*@__PURE__*/_defineComponent({
  props: {
    breadcrumbs: { type: Array, required: false, default: () => ([]) }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();



const __returned__ = { AppLayout }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
