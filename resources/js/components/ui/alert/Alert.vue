<template>

  <div
    data-slot="alert"
    :class="cn(alertVariants({ variant }), props.class)"
    role="alert"
  >
    <slot />
  </div>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import type { HTMLAttributes } from "vue"
import type { AlertVariants } from "."
import { cn } from "@/lib/utils"
import { alertVariants } from "."


export default /*@__PURE__*/_defineComponent({
  props: {
    class: { type: null, required: false },
    variant: { type: null, required: false }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();

const props = __props

const __returned__ = { props, get cn() { return cn }, get alertVariants() { return alertVariants } }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
