<template>

  <div
    data-slot="sidebar-menu-skeleton"
    data-sidebar="menu-skeleton"
    :class="cn('flex h-8 items-center gap-2 rounded-md px-2', props.class)"
  >
    <Skeleton
      v-if="showIcon"
      class="size-4 rounded-md"
      data-sidebar="menu-skeleton-icon"
    />

    <Skeleton
      class="h-4 max-w-(--skeleton-width) flex-1"
      data-sidebar="menu-skeleton-text"
      :style="{ '--skeleton-width': width }"
    />
  </div>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import type { HTMLAttributes } from "vue"
import { computed } from "vue"
import { cn } from "@/lib/utils"
import { Skeleton } from '@/components/ui/skeleton'


export default /*@__PURE__*/_defineComponent({
  props: {
    showIcon: { type: Boolean, required: false },
    class: { type: null, required: false }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();

const props = __props

const width = computed(() => {
  return `${Math.floor(Math.random() * 40) + 50}%`
})

const __returned__ = { props, width, get cn() { return cn }, get Skeleton() { return Skeleton } }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
