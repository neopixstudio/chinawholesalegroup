<template>

    <svg
        class="absolute inset-0 size-full stroke-neutral-900/20 dark:stroke-neutral-100/20"
        fill="none"
    >
        <defs>
            <pattern
                :id="patternId"
                x="0"
                y="0"
                width="8"
                height="8"
                patternUnits="userSpaceOnUse"
            >
                <path d="M-1 5L5 -1M3 9L8.5 3.5" stroke-width="0.5"></path>
            </pattern>
        </defs>
        <rect
            stroke="none"
            :fill="`url(#${patternId})`"
            width="100%"
            height="100%"
        ></rect>
    </svg>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import { useId } from 'vue';


export default /*@__PURE__*/_defineComponent({
  setup(__props, { expose: __expose }) {
  __expose();

const patternId = `pattern-${useId()}`;

const __returned__ = { patternId }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
