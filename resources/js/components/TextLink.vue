<template>

    <Link
        :href="href"
        :tabindex="tabindex"
        :method="method"
        :as="as"
        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
    >
        <slot />
    </Link>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import type { LinkComponentBaseProps, Method } from '@inertiajs/core';
import { Link } from '@inertiajs/vue3';

type Props = {
    href: LinkComponentBaseProps['href'];
    tabindex?: number;
    method?: Method;
    as?: string;
};


export default /*@__PURE__*/_defineComponent({
  props: {
    href: { type: null, required: true },
    tabindex: { type: Number, required: false },
    method: { type: null, required: false },
    as: { type: String, required: false }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();



const __returned__ = { get Link() { return Link } }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
