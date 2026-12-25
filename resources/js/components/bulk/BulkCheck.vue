<template>
  <input type="checkbox" :checked="checked" :indeterminate="indeterminate" :aria-label="all ? 'Select all rows on this page' : 'Select this row'"
    class="w-4 h-4 align-middle accent-teal-600 cursor-pointer" @change="toggle($event.target.checked)" @click.stop />
</template>

<script>
/**
 * A selection checkbox. With `id` it ticks one row; with `all` (the ids on this
 * page) it ticks them all. Goes with BulkBar.
 */
export default {
  name: 'BulkCheck',
  props: {
    modelValue: { type: Array, required: true },
    id: { type: [Number, String], default: null },
    all: { type: Array, default: null },
  },
  emits: ['update:modelValue'],
  computed: {
    checked() {
      return this.all ? this.all.length > 0 && this.all.every(id => this.modelValue.includes(id)) : this.modelValue.includes(this.id);
    },
    indeterminate() {
      return Boolean(this.all) && !this.checked && this.modelValue.length > 0;
    },
  },
  methods: {
    toggle(on) {
      if (this.all) this.$emit('update:modelValue', on ? [...this.all] : []);
      else this.$emit('update:modelValue', on ? [...this.modelValue, this.id] : this.modelValue.filter(id => id !== this.id));
    },
  },
};
</script>
