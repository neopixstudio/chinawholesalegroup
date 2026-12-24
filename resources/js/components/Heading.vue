<template>

    <header :class="variant === 'small' ? '' : 'mb-8 space-y-0.5'">
        <h2
            :class="
                variant === 'small'
                    ? 'mb-0.5 text-base font-medium'
                    : 'text-xl font-semibold tracking-tight'
            "
        >
            {{ title }}
        </h2>
        <p v-if="description" class="text-sm text-muted-foreground">
            {{ description }}
        </p>
    </header>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
};


export default /*@__PURE__*/_defineComponent({
  props: {
    title: { type: String, required: true },
    description: { type: String, required: false },
    variant: { type: String, required: false, default: 'default' }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();



const __returned__ = {  }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
