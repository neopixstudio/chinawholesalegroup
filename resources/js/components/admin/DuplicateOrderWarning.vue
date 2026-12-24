<template>
  <div
    v-if="orders.length"
    class="mt-1 flex items-start gap-1 text-xs font-semibold text-amber-700"
    title="Orders with the same phone number placed within 24 hours of this one"
  >
    <TriangleAlert :size="14" class="mt-px shrink-0" />
    <span>Possible duplicate: {{ orders.join(', ') }}</span>
  </div>
</template>

<script>
import { TriangleAlert } from '@lucide/vue';

export default {
  components: { TriangleAlert },
  props: {
    /** Order numbers. */
    orders: { type: Array, default: () => [] },
  },
};
</script>
