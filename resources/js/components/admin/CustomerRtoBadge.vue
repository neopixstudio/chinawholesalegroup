<template>
  <span
    v-if="count > 0"
    class="ml-1 inline-block px-2 py-0.5 rounded-full bg-red-100 text-red-700 text-[10px] font-bold whitespace-nowrap"
    :title="`Other orders by this customer that came back undelivered (RTO): ${count}`"
  >Returned {{ count }}x</span>
</template>

<script>
export default {
  props: {
    count: { type: Number, default: 0 },
  },
};
</script>
