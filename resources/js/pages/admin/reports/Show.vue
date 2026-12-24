<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import BarChart from '@/components/admin/BarChart.vue';
import CartReminderDialog from '@/components/admin/CartReminderDialog.vue';
import CellValue from '@/components/admin/resource/CellValue.vue';
import { Head, router } from '@inertiajs/vue3';
import { Download, ArrowUp, ArrowDown, ChevronLeft, ChevronRight, Calendar, Send } from '@lucide/vue';

const PAGE_SIZE = 25;
const iso = date => {
  const d = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
  return d.toISOString().slice(0, 10);
};

export default {
  layout: AdminLayout,
  components: { Head, BarChart, CartReminderDialog, CellValue, Send, Download, ArrowUp, ArrowDown, ChevronLeft, ChevronRight, Calendar },
  props: {
    report: Object,
    query: Object,
    groups: Object,
    data: Object,
  },
  data() {
    return {
      form: { ...this.query },
      // Per-table sort and page, keyed by table index.
      sort: {},
      page: {},
      // Abandoned carts: ticked customer IDs, and the rows the open dialog is for.
      selected: [],
      reminding: null,
    };
  },
  computed: {
    presets() {
      const today = new Date();
      const daysAgo = n => { const d = new Date(today); d.setDate(d.getDate() - n); return d; };
      const y = today.getFullYear();
      const m = today.getMonth();
      return [
        { label: 'Today', from: today, to: today },
        { label: '7 days', from: daysAgo(6), to: today },
        { label: '30 days', from: daysAgo(29), to: today },
        { label: '90 days', from: daysAgo(89), to: today },
        { label: 'This month', from: new Date(y, m, 1), to: today },
        { label: 'Last month', from: new Date(y, m - 1, 1), to: new Date(y, m, 0) },
        { label: 'This year', from: new Date(y, 0, 1), to: today },
      ].map(p => ({ label: p.label, from: iso(p.from), to: iso(p.to) }));
    },
    exports() {
      return [['csv', 'CSV'], ['xlsx', 'Excel'], ['pdf', 'PDF']].map(([format, label]) => ({
        label,
        url: `/admin/reports/${this.report.slug}/export?` + new URLSearchParams({ ...this.cleanQuery(this.query), format }).toString(),
      }));
    },
  },
  watch: {
    query(value) {
      this.form = { ...value };
      this.page = {};
      this.selected = [];
    },
  },
  methods: {
    cleanQuery(query) {
      const clean = Object.fromEntries(Object.entries(query).filter(([, v]) => v !== '' && v !== null && v !== undefined));
      if (!this.report.dateRange) { delete clean.from; delete clean.to; delete clean.group; }
      if (this.report.asOf) delete clean.from;
      if (!this.report.groupable) delete clean.group;
      return clean;
    },
    apply(changes = {}) {
      Object.assign(this.form, changes);
      router.get(`/admin/reports/${this.report.slug}`, this.cleanQuery(this.form), { preserveScroll: true, preserveState: true });
    },
    applyPreset(preset) {
      // Let the server pick a suitable grouping for the new range.
      this.apply({ from: preset.from, to: preset.to, group: '' });
    },
    isPreset(preset) {
      return preset.from === this.query.from && preset.to === this.query.to;
    },
    sortedRows(table, index) {
      const sort = this.sort[index];
      if (!sort) return table.rows;
      const dir = sort.dir === 'asc' ? 1 : -1;
      return [...table.rows].sort((a, b) => {
        const x = a[sort.key], y = b[sort.key];
        if (x === y) return 0;
        if (x === null || x === undefined) return 1;
        if (y === null || y === undefined) return -1;
        return (typeof x === 'number' && typeof y === 'number' ? x - y : String(x).localeCompare(String(y))) * dir;
      });
    },
    pageRows(table, index) {
      const page = this.page[index] || 1;
      return this.sortedRows(table, index).slice((page - 1) * PAGE_SIZE, page * PAGE_SIZE);
    },
    pages(table) {
      return Math.max(1, Math.ceil(table.rows.length / PAGE_SIZE));
    },
    toggleSort(index, column) {
      const current = this.sort[index];
      const numeric = ['number', 'money', 'percent'].includes(column.format);
      const dir = current?.key === column.key ? (current.dir === 'asc' ? 'desc' : 'asc') : (numeric ? 'desc' : 'asc');
      this.sort[index] = { key: column.key, dir };
      this.page[index] = 1;
    },
    selectedRows(table) {
      return table.rows.filter(row => this.selected.includes(row.id));
    },
    toggleAll(table, checked) {
      this.selected = checked ? table.rows.map(row => row.id) : [];
    },
    reloadRows() {
      router.reload({ only: ['data'] });
    },
    rangeLabel({ from, to }) {
      const fmt = value => new Date(value + 'T00:00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
      return from === to ? fmt(from) : `${fmt(from)} – ${fmt(to)}`;
    },
    changeLabel(tile) {
      if (!tile.change) return 'No change';
      const size = Math.abs(tile.change);
      const text = tile.changeFormat === 'points' ? `${size.toLocaleString()} pts` : this.formatValue(size, tile.changeFormat);
      return (tile.change > 0 ? '+' : '−') + text;
    },
    tileValue(tile) {
      return this.formatValue(tile.value, tile.format);
    },
    formatValue(value, format) {
      if (value === null || value === undefined || value === '') return '—';
      if (format === 'money') return '৳' + Math.round(value).toLocaleString();
      if (format === 'percent') return `${Number(value).toLocaleString(undefined, { maximumFractionDigits: 1 })}%`;
      if (format === 'number') return Number(value).toLocaleString(undefined, { maximumFractionDigits: 2 });
      return value;
    },
    isNumeric(format) {
      return ['number', 'money', 'percent'].includes(format);
    },
  },
};
</script>

<template>
  <Head :title="report.title" />

  <div class="mb-5 flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-gray-800">{{ report.title }}</h1>
      <p class="text-gray-500 text-sm mt-1">{{ report.description }}</p>
    </div>
    <div class="flex flex-wrap gap-2 shrink-0">
      <a v-for="file in exports" :key="file.label" :href="file.url" :aria-label="`Export ${file.label}`"
        class="h-10 px-4 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-medium flex items-center gap-2 transition">
        <Download :size="16" /> {{ file.label }}
      </a>
    </div>
  </div>

  <!-- Range, grouping and filters -->
  <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 mb-6 space-y-3">
    <label v-if="report.asOf" class="flex items-center gap-2 text-sm text-gray-600">
      <Calendar :size="16" class="text-gray-400" />
      <span class="font-medium">As of date</span>
      <input type="date" v-model="form.to" @change="apply()" class="!w-auto !py-1.5 rounded-lg border border-gray-200 px-3 text-sm outline-none focus:border-teal-500 bg-white" />
    </label>
    <div v-else-if="report.dateRange" class="flex flex-wrap items-center gap-2">
      <div class="flex flex-wrap rounded-lg border border-gray-200 p-1 text-sm">
        <button v-for="preset in presets" :key="preset.label" type="button" @click="applyPreset(preset)"
          class="px-3 py-1.5 rounded-md font-medium transition"
          :class="isPreset(preset) ? 'bg-teal-600 text-white' : 'text-gray-600 hover:bg-gray-100'">
          {{ preset.label }}
        </button>
      </div>
      <div class="flex items-center gap-2 text-sm">
        <Calendar :size="16" class="text-gray-400" />
        <input type="date" v-model="form.from" :max="form.to" @change="apply({ group: '' })" class="!w-auto !py-1.5 rounded-lg border border-gray-200 px-3 text-sm outline-none focus:border-teal-500 bg-white" />
        <span class="text-gray-400">to</span>
        <input type="date" v-model="form.to" :min="form.from" @change="apply({ group: '' })" class="!w-auto !py-1.5 rounded-lg border border-gray-200 px-3 text-sm outline-none focus:border-teal-500 bg-white" />
      </div>
    </div>

    <div v-if="report.groupable || report.filters.length" class="flex flex-wrap items-center gap-2">
      <select v-if="report.groupable" v-model="form.group" @change="apply()"
        class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white">
        <option v-for="(label, value) in groups" :key="value" :value="value">By {{ label.toLowerCase() }}</option>
      </select>
      <select v-for="filter in report.filters" :key="filter.name" :value="form[filter.name] ?? ''"
        @change="apply({ [filter.name]: $event.target.value })"
        class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white max-w-[15rem]">
        <option value="">{{ filter.label }}</option>
        <option v-for="opt in filter.options" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
      </select>
    </div>

    <p v-if="report.dateRange && !report.asOf" class="text-xs text-gray-400">Showing {{ rangeLabel(query) }}<template v-if="data.comparison">, compared with {{ rangeLabel(data.comparison) }}</template></p>
  </div>

  <!-- Summary -->
  <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
    <div v-for="tile in data.summary" :key="tile.label" class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
      <div class="text-xs font-medium text-gray-500">{{ tile.label }}</div>
      <div class="mt-1 text-xl md:text-2xl font-bold text-gray-900 tabular-nums truncate" :title="String(tileValue(tile))">{{ tileValue(tile) }}</div>
      <!-- Grey on purpose: whether up is good depends on the figure (sales or cancellations). -->
      <div v-if="tile.changeFormat" class="mt-1 text-xs text-gray-500" :title="`Was ${formatValue(tile.previous, tile.format)}`">
        <span class="inline-flex items-center gap-0.5 font-semibold text-gray-700 tabular-nums">
          <ArrowUp v-if="tile.change > 0" :size="12" /><ArrowDown v-else-if="tile.change < 0" :size="12" />{{ changeLabel(tile) }}
        </span>
        vs {{ data.comparison.name }}
      </div>
    </div>
  </div>

  <!-- Chart -->
  <section v-if="data.chart && data.chart.points.length" class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-6">
    <h2 class="font-semibold text-gray-800 mb-4">{{ data.chart.title }}</h2>
    <BarChart :points="data.chart.points" :format="data.chart.format" />
  </section>

  <!-- Tables -->
  <section v-for="(table, t) in data.tables" :key="table.title" class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden mb-6">
    <div class="flex items-center justify-between px-5 pt-5 pb-3">
      <h2 class="font-semibold text-gray-800">{{ table.title }}</h2>
      <div class="flex items-center gap-3">
        <button v-if="table.reminders && selectedRows(table).length" type="button" @click="reminding = selectedRows(table)"
          class="h-9 px-3 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-medium flex items-center gap-2 transition">
          <Send :size="15" /> Send reminder ({{ selectedRows(table).length }})
        </button>
        <span class="text-xs text-gray-400">{{ table.total.toLocaleString() }} {{ table.total === 1 ? 'row' : 'rows' }}</span>
      </div>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="bg-gray-50/50 border-y border-gray-100 text-gray-600">
            <th v-if="table.reminders" class="pl-5 py-2.5 w-8">
              <input type="checkbox" aria-label="Select all carts" :checked="table.rows.length > 0 && selectedRows(table).length === table.rows.length" @change="toggleAll(table, $event.target.checked)" />
            </th>
            <th v-for="column in table.columns" :key="column.key" class="px-5 py-2.5 font-semibold whitespace-nowrap"
              :class="isNumeric(column.format) ? 'text-right' : 'text-left'">
              <button type="button" @click="toggleSort(t, column)" class="inline-flex items-center gap-1 hover:text-teal-600">
                {{ column.label }}
                <ArrowUp v-if="sort[t]?.key === column.key && sort[t].dir === 'asc'" :size="13" />
                <ArrowDown v-else-if="sort[t]?.key === column.key" :size="13" />
              </button>
            </th>
            <th v-if="table.reminders" class="px-5 py-2.5"><span class="sr-only">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="!table.rows.length"><td :colspan="table.columns.length + (table.reminders ? 2 : 0)" class="px-5 py-10 text-center text-gray-400">No data for this selection.</td></tr>
          <tr v-for="(row, r) in pageRows(table, t)" :key="r" class="border-b border-gray-50 hover:bg-gray-50/50">
            <td v-if="table.reminders" class="pl-5 py-2.5"><input type="checkbox" :value="row.id" v-model="selected" :aria-label="`Select ${row.customer}`" /></td>
            <td v-for="column in table.columns" :key="column.key" class="px-5 py-2.5 whitespace-nowrap"
              :class="isNumeric(column.format) ? 'text-right tabular-nums' : 'text-gray-700'">
              <CellValue v-if="column.format === 'badge'" type="badge" :value="row[column.key]" />
              <span v-else-if="column.format === 'text'" class="block max-w-xs truncate" :title="row[column.key]">{{ row[column.key] ?? '—' }}</span>
              <span v-else :class="column.format === 'money' ? 'font-medium text-gray-900' : ''">{{ formatValue(row[column.key], column.format) }}</span>
            </td>
            <td v-if="table.reminders" class="px-5 py-2.5 text-right">
              <button type="button" @click="reminding = [row]" class="inline-flex items-center gap-1.5 whitespace-nowrap text-sm font-medium text-teal-600 hover:text-teal-700"><Send :size="14" /> Send reminder</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-if="pages(table) > 1 || table.total > table.rows.length" class="px-5 py-3 border-t border-gray-100 flex flex-wrap items-center justify-between gap-2 text-sm text-gray-500">
      <span>
        Page {{ page[t] || 1 }} of {{ pages(table) }}
        <template v-if="table.total > table.rows.length"> · showing the first {{ table.rows.length.toLocaleString() }} rows, export to CSV or Excel for all {{ table.total.toLocaleString() }}</template>
      </span>
      <div v-if="pages(table) > 1" class="flex gap-2">
        <button @click="page[t] = (page[t] || 1) - 1" :disabled="(page[t] || 1) === 1" class="p-1.5 rounded-lg border border-gray-200 disabled:opacity-40"><ChevronLeft :size="16" /></button>
        <button @click="page[t] = (page[t] || 1) + 1" :disabled="(page[t] || 1) === pages(table)" class="p-1.5 rounded-lg border border-gray-200 disabled:opacity-40"><ChevronRight :size="16" /></button>
      </div>
    </div>
  </section>

  <CartReminderDialog v-if="reminding" :carts="reminding" :options="data.tables[0].reminders" @close="reminding = null" @sent="reloadRows" />
</template>
