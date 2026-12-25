<template>
  <div v-if="modelValue.length" role="region" aria-label="Bulk actions"
    class="fixed bottom-6 left-1/2 -translate-x-1/2 z-40 max-w-[calc(100vw-2rem)] flex flex-wrap items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-3 shadow-xl text-sm">
    <span class="font-semibold text-gray-800 whitespace-nowrap mr-1">{{ modelValue.length }} selected</span>

    <form v-if="actions.length" class="flex flex-wrap items-center gap-2" @submit.prevent="apply">
      <select v-model="name" aria-label="Bulk action" class="!w-auto h-9 !py-0 px-3 rounded-lg border border-gray-200 bg-white text-sm outline-none focus:border-teal-500" @change="value = ''">
        <option value="">Bulk actions…</option>
        <option v-for="a in actions" :key="a.name" :value="a.name">{{ a.label }}</option>
      </select>
      <select v-if="action?.options" v-model="value" required :aria-label="action.label" class="!w-auto h-9 !py-0 px-3 rounded-lg border border-gray-200 bg-white text-sm outline-none focus:border-teal-500">
        <option value="" disabled>Choose…</option>
        <option v-for="(label, key) in action.options" :key="key" :value="key">{{ label }}</option>
      </select>
      <input v-else-if="action?.input" v-model="value" :type="action.input" step="any" :required="!action.optional" :placeholder="action.placeholder" :aria-label="action.label" class="!w-40 !h-9" />
      <button type="submit" :disabled="!action || busy" class="h-9 px-4 rounded-lg font-semibold text-white transition disabled:opacity-40"
        :class="action?.danger ? 'bg-red-600 hover:bg-red-700' : 'bg-teal-600 hover:bg-teal-700'">{{ busy ? 'Working…' : 'Apply' }}</button>
    </form>

    <button v-if="csv" type="button" class="h-9 px-3 rounded-lg border border-gray-200 font-medium text-gray-700 hover:border-teal-500 hover:text-teal-600 whitespace-nowrap" @click="exportCsv">Export CSV</button>
    <button type="button" class="h-9 px-2 text-gray-500 hover:text-gray-800" @click="$emit('update:modelValue', [])">Clear</button>
  </div>

  <div v-if="toast" role="status" class="fixed top-20 right-6 z-[60] max-w-sm px-4 py-3 rounded-lg shadow-lg text-sm font-medium text-white" :class="toast.error ? 'bg-red-600' : 'bg-gray-900'">
    {{ toast.message }}
  </div>
</template>

<script>
import axios from 'axios';
import { downloadCsv } from './csv';

/**
 * Appears once rows are ticked (see BulkCheck). Each action is
 * { name, label, confirm?, danger?, options? | input? } and is posted to `url` as
 * { action, ids, value }; an action with `run` calls that function with the ids instead.
 * "done" asks the table to load again, with the page to show when `pagination` is given.
 */
export default {
  name: 'BulkBar',
  props: {
    modelValue: { type: Array, required: true },
    rows: { type: Array, required: true },
    rowKey: { type: String, default: 'id' },
    url: { type: String, default: '' },
    actions: { type: Array, default: () => [] },
    pagination: { type: Object, default: null },
    csv: { type: Object, default: null },
    csvName: { type: String, default: 'export' },
  },
  emits: ['update:modelValue', 'done'],
  data() {
    return { name: '', value: '', busy: false, toast: null, toastTimer: null };
  },
  computed: {
    action() {
      return this.actions.find(a => a.name === this.name) || null;
    },
  },
  watch: {
    // Only rows on screen stay selected.
    rows(rows) {
      const kept = this.modelValue.filter(id => rows.some(row => row[this.rowKey] === id));
      if (kept.length !== this.modelValue.length) this.$emit('update:modelValue', kept);
    },
    // Everything on the last page is gone: step back to the new last page.
    pagination(page) {
      if (page?.current_page > page?.last_page) this.$emit('done', page.last_page);
    },
  },
  beforeUnmount() {
    clearTimeout(this.toastTimer);
  },
  methods: {
    async apply() {
      const { action, value } = this;
      const ids = [...this.modelValue];
      if (!action || this.busy) return;
      if (action.run) {
        action.run(ids);
        this.name = '';
        return;
      }
      const target = action.options ? ` "${action.options[value]}"` : action.input && value !== '' ? ` ${value}` : '';
      if (!confirm(`${action.label}${target}: ${ids.length} selected.\n\n${action.confirm || 'Continue?'}`)) return;

      this.busy = true;
      try {
        const { data } = await axios.post(this.url, { action: action.name, ids, value: value === '' ? null : value });
        this.notify(data.message, data.done === 0);
        this.$emit('update:modelValue', []);
        this.name = '';
        this.value = '';
        this.$emit('done', this.pagination?.current_page);
      } catch (e) {
        this.notify(e.response?.data?.message || 'The bulk action failed. Please try again.', true);
      } finally {
        this.busy = false;
      }
    },
    exportCsv() {
      downloadCsv(this.csvName, this.csv, this.rows.filter(row => this.modelValue.includes(row[this.rowKey])));
    },
    notify(message, error) {
      clearTimeout(this.toastTimer);
      this.toast = { message, error };
      this.toastTimer = setTimeout(() => { this.toast = null; }, error || message.includes('skipped') ? 8000 : 4000);
    },
  },
};
</script>
