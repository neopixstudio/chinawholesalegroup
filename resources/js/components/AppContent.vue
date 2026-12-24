<template>

    <SidebarInset v-if="props.variant === 'sidebar'" :class="className">
        <slot />
    </SidebarInset>
    <main
        v-else
        class="mx-auto flex h-full w-full max-w-7xl flex-1 flex-col gap-4 rounded-xl"
        :class="className"
    >
        <slot />
    </main>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import { computed } from 'vue';
import { SidebarInset } from '@/components/ui/sidebar';
import type { AppVariant } from '@/types';

type Props = {
    variant?: AppVariant;
    class?: string;
};


export default /*@__PURE__*/_defineComponent({
  props: {
    variant: { type: null, required: false, default: 'sidebar' },
    class: { type: String, required: false }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();

const props = __props;
const className = computed(() => props.class);

const __returned__ = { props, className, get SidebarInset() { return SidebarInset } }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
