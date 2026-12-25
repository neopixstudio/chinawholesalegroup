<template>
  <div ref="root" class="relative" @focusout="onFocusOut" @keydown.esc.stop="close" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)">
    <button ref="trigger" type="button" aria-haspopup="menu" :aria-expanded="open" :aria-label="label"
      class="h-9 px-3 rounded-lg border bg-white text-sm text-gray-800 flex items-center gap-2 whitespace-nowrap outline-none focus:border-teal-500"
      :class="open ? 'border-teal-500' : 'border-gray-200'" @click="open = !open">
      {{ current?.label || placeholder }}
      <ChevronUp :size="14" class="text-gray-500 transition-transform" :class="{ 'rotate-180': open }" />
    </button>
    <div v-if="open" role="menu" :aria-label="label"
      class="absolute bottom-full left-0 mb-2 min-w-full w-max max-w-[16rem] max-h-72 overflow-y-auto rounded-lg border border-gray-200 bg-white py-1 shadow-xl">
      <button v-for="item in items" :key="item.value" type="button" role="menuitemradio" :aria-checked="item.value === modelValue"
        class="block w-full px-4 py-2 text-left text-sm outline-none hover:bg-gray-100 focus:bg-gray-100"
        :class="[item.danger ? 'text-red-600' : 'text-gray-800', { 'font-semibold': item.value === modelValue }]" @click="choose(item.value)">{{ item.label }}</button>
    </div>
  </div>
</template>

<script>
import { ChevronUp } from '@lucide/vue';

/**
 * A dropdown that opens upwards, for BulkBar. Used instead of <select>, whose native
 * list can open away from the bar at the bottom of the screen.
 */
export default {
  name: 'BulkMenu',
  components: { ChevronUp },
  props: {
    modelValue: { type: [String, Number], default: '' },
    items: { type: Array, required: true }, // { value, label, danger? }
    label: { type: String, required: true },
    placeholder: { type: String, default: 'Choose…' },
  },
  emits: ['update:modelValue'],
  data() {
    return { open: false };
  },
  computed: {
    current() {
      return this.items.find(item => item.value === this.modelValue);
    },
  },
  mounted() {
    document.addEventListener('pointerdown', this.onOutside);
  },
  beforeUnmount() {
    document.removeEventListener('pointerdown', this.onOutside);
  },
  methods: {
    choose(value) {
      this.$emit('update:modelValue', value);
      this.close();
    },
    close() {
      if (!this.open) return;
      this.open = false;
      this.$refs.trigger.focus();
    },
    onOutside(event) {
      if (!this.$refs.root.contains(event.target)) this.open = false;
    },
    // Safari gives no relatedTarget for clicks; onOutside covers those.
    onFocusOut(event) {
      if (event.relatedTarget && !this.$refs.root.contains(event.relatedTarget)) this.open = false;
    },
    async move(step) {
      this.open = true;
      await this.$nextTick();
      const items = [...this.$refs.root.querySelectorAll('[role=menuitemradio]')];
      const at = items.indexOf(document.activeElement);
      items[at < 0 ? (step > 0 ? 0 : items.length - 1) : (at + step + items.length) % items.length]?.focus();
    },
  },
};
</script>
