<template>

  <div
    data-slot="input-otp-separator"
    role="separator"
    v-bind="forwarded"
  >
    <slot>
      <MinusIcon />
    </slot>
  </div>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import type { HTMLAttributes } from "vue"
import { MinusIcon } from "@lucide/vue"
import { useForwardProps } from "reka-ui"


export default /*@__PURE__*/_defineComponent({
  props: {
    class: { type: null, required: false }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();

const props = __props

const forwarded = useForwardProps(props)

const __returned__ = { props, forwarded, get MinusIcon() { return MinusIcon } }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
