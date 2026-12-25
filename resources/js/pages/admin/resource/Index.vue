<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import CellValue from '@/components/admin/resource/CellValue.vue';
import FormField from '@/components/admin/resource/FormField.vue';
import { Head } from '@inertiajs/vue3';
import { Plus, Edit2, Trash2, Search, Inbox, ChevronLeft, ChevronRight } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';

// Plain deep copy; structuredClone rejects Vue's reactive proxies.
const clone = value => (value === undefined ? null : JSON.parse(JSON.stringify(value)));

export default {
  layout: AdminLayout,
  components: { BulkBar, BulkCheck, Head, CellValue, FormField, Plus, Edit2, Trash2, Search, Inbox, ChevronLeft, ChevronRight },
  props: {
    schema: { type: Object, required: true },
  },
  data() {
    return {
      rows: [],
      picked: [],
      pagination: null,
      isLoading: true,
      search: '',
      // Filters can be preset from the URL, e.g. /admin/reviews?status=pending
      filters: Object.fromEntries(this.schema.filters.map(f => [f.name, new URLSearchParams(window.location.search).get(f.name) ?? ''])),
      page: 1,
      showModal: false,
      editingId: null,
      form: {},
      original: {},
      errors: {},
      saving: false,
      busyRow: null,
      toast: null,
      searchTimer: null,
    };
  },
  computed: {
    base() {
      return `/admin/${this.schema.uri}`;
    },
    hasRowButtons() {
      return this.schema.canEdit || this.schema.canDelete || this.schema.actions.length > 0;
    },
    bulkActions() {
      return [
        ...this.schema.actions,
        ...(this.schema.canDelete ? [{ name: 'delete', label: 'Delete', danger: true, confirm: 'Delete the selected records? This cannot be undone. Any that are in use or locked are skipped.' }] : []),
      ];
    },
    csvColumns() {
      return Object.fromEntries(this.schema.columns.map(col => [col.label, row => this.csvValue(col.type, row.cells[col.name])]));
    },
    actionsByName() {
      return Object.fromEntries(this.schema.actions.map(a => [a.name, a]));
    },
  },
  mounted() {
    this.fetchRows();
  },
  methods: {
    async fetchRows() {
      this.isLoading = true;
      try {
        const params = { page: this.page, search: this.search || undefined };
        for (const [name, value] of Object.entries(this.filters)) {
          if (value !== '') params[name] = value;
        }
        const res = await axios.get(this.base, { params, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const { data, ...pagination } = res.data.rows;
        this.rows = data;
        this.pagination = pagination;
      } catch (e) {
        this.notify('Could not load records.', true);
      } finally {
        this.isLoading = false;
      }
    },
    onSearch() {
      clearTimeout(this.searchTimer);
      this.searchTimer = setTimeout(() => { this.page = 1; this.fetchRows(); }, 300);
    },
    onFilter() {
      this.page = 1;
      this.fetchRows();
    },
    goTo(page) {
      this.page = page;
      this.fetchRows();
    },
    blankForm() {
      // sv-SE formats as "2026-12-14 09:30", which is what a datetime input needs.
      const now = timeZone => new Date().toLocaleString('sv-SE', { timeZone }).slice(0, 16).replace(' ', 'T');
      return Object.fromEntries(this.schema.fields.map(f => [f.name, f.nowTimezone ? now(f.nowTimezone) : clone(f.default)]));
    },
    openCreate() {
      this.editingId = null;
      this.form = this.blankForm();
      this.original = {};
      this.errors = {};
      this.showModal = true;
    },
    openEdit(row) {
      this.editingId = row.id;
      this.form = { ...this.blankForm(), ...clone(row.form) };
      this.original = clone(row.form);
      this.errors = {};
      this.showModal = true;
    },
    fieldError(name) {
      const key = Object.keys(this.errors).find(k => k === name || k.startsWith(`${name}.`));
      return key ? this.errors[key][0] : null;
    },
    async submit() {
      this.saving = true;
      this.errors = {};
      const body = new FormData();
      const data = {};
      for (const field of this.schema.fields) {
        if (this.form[field.name] instanceof File) {
          body.append(field.name, this.form[field.name]);
          continue;
        }
        // Images and files are only sent when changed, so an untouched one is left alone.
        if (!['image', 'file'].includes(field.type) || this.form[field.name] !== (this.original[field.name] ?? null)) {
          data[field.name] = this.form[field.name];
        }
      }
      body.append('data', JSON.stringify(data));

      try {
        const url = this.editingId ? `${this.base}/${this.editingId}` : this.base;
        const res = await axios.post(url, body);
        this.showModal = false;
        this.notify(res.data.message);
        this.fetchRows();
      } catch (e) {
        if (e.response?.status === 422) {
          this.errors = e.response.data.errors || {};
        } else if (e.response?.status === 413) {
          this.notify('The file is too large for the server. Choose a smaller one.', true);
        } else {
          this.notify('Something went wrong while saving.', true);
        }
      } finally {
        this.saving = false;
      }
    },
    csvValue(type, value) {
      if (value === null || value === undefined) return '';
      if (type === 'boolean') return value ? 'Yes' : 'No';
      if (Array.isArray(value)) return value.join('; ');
      return typeof value === 'object' ? value.text : value;
    },
    async remove(row) {
      if (!confirm(`Delete this ${this.schema.singular.toLowerCase()}? This cannot be undone.`)) return;
      await this.request(row, () => axios.delete(`${this.base}/${row.id}`));
    },
    async runAction(row, name) {
      const action = this.actionsByName[name];
      if (action.confirm && !confirm(action.confirm)) return;
      await this.request(row, () => axios.post(`${this.base}/${row.id}/actions/${name}`));
    },
    async request(row, send) {
      this.busyRow = row.id;
      try {
        const res = await send();
        this.notify(res.data.message);
        if (this.rows.length === 1 && this.page > 1) this.page--;
        await this.fetchRows();
      } catch (e) {
        this.notify(e.response?.data?.message || 'The action failed.', true);
      } finally {
        this.busyRow = null;
      }
    },
    notify(message, error = false) {
      this.toast = { message, error };
      setTimeout(() => { this.toast = null; }, 3500);
    },
  },
};
</script>

<template>
  <Head :title="schema.title" />

  <div class="mb-6 flex flex-wrap justify-between items-center gap-4">
    <div>
      <h1 class="text-2xl font-bold text-gray-800">{{ schema.title }}</h1>
      <p v-if="schema.subtitle" class="text-gray-500 text-sm mt-1">{{ schema.subtitle }}</p>
    </div>
    <button v-if="schema.canCreate" @click="openCreate" class="bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2 transition">
      <Plus :size="18" /> Add {{ schema.singular }}
    </button>
  </div>

  <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="flex flex-wrap items-center gap-3 px-5 py-4 border-b border-gray-100">
      <div class="relative w-full sm:w-64">
        <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
        <input v-model="search" @input="onSearch" type="search" placeholder="Search…" class="w-full !pl-9" />
      </div>
      <template v-for="filter in schema.filters" :key="filter.name">
        <label v-if="filter.type === 'date'" class="flex items-center gap-2 text-sm text-gray-500">
          {{ filter.label }}
          <input type="date" v-model="filters[filter.name]" @change="onFilter"
            class="!w-auto h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white" />
        </label>
        <select v-else v-model="filters[filter.name]" @change="onFilter"
          class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white max-w-[14rem]">
          <option value="">{{ filter.label }}</option>
          <option v-for="opt in filter.options" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
        </select>
      </template>
      <span v-if="pagination" class="ml-auto text-sm text-gray-400">{{ pagination.total }} {{ pagination.total === 1 ? 'record' : 'records' }}</span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-gray-50/50 border-b border-gray-100">
            <th class="pl-5 pr-1 py-3 w-10"><BulkCheck v-model="picked" :all="rows.map(r => r.id)" /></th>
            <th v-for="col in schema.columns" :key="col.name" class="px-5 py-3 font-semibold text-gray-600 text-sm whitespace-nowrap">{{ col.label }}</th>
            <th v-if="hasRowButtons" class="px-5 py-3 font-semibold text-gray-600 text-sm text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading && !rows.length">
            <td :colspan="schema.columns.length + 2" class="p-8 text-center text-gray-400">Loading…</td>
          </tr>
          <tr v-else-if="!rows.length">
            <td :colspan="schema.columns.length + 2" class="p-12 text-center text-gray-400">
              <Inbox :size="44" class="mx-auto text-gray-300 mb-2" />
              <p>{{ search || Object.values(filters).some(v => v !== '') ? 'No records match your search.' : `No ${schema.title.toLowerCase()} yet.` }}</p>
            </td>
          </tr>
          <tr v-else v-for="row in rows" :key="row.id" class="border-b border-gray-50 hover:bg-gray-50/50 transition text-sm text-gray-700" :class="{ 'opacity-50': busyRow === row.id }">
            <td class="pl-5 pr-1 py-3.5"><BulkCheck v-model="picked" :id="row.id" /></td>
            <td v-for="col in schema.columns" :key="col.name" class="px-5 py-3.5 align-middle">
              <CellValue :type="col.type" :value="row.cells[col.name]" />
            </td>
            <td v-if="hasRowButtons" class="px-5 py-3.5 text-right">
              <div class="flex items-center justify-end gap-1.5">
                <button v-for="name in row.actions" :key="name" @click="runAction(row, name)" :disabled="busyRow === row.id"
                  class="px-2.5 py-1 text-xs font-semibold rounded-lg border border-gray-200 text-gray-600 hover:border-teal-500 hover:text-teal-600 transition whitespace-nowrap">
                  {{ actionsByName[name].label }}
                </button>
                <button v-if="row.form" @click="openEdit(row)" class="p-1.5 text-teal-600 hover:bg-teal-50 rounded-lg transition" title="Edit">
                  <Edit2 :size="17" />
                </button>
                <button v-if="row.deletable" @click="remove(row)" :disabled="busyRow === row.id" class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg transition" title="Delete">
                  <Trash2 :size="17" />
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="pagination && pagination.last_page > 1" class="px-5 py-3 border-t border-gray-100 flex items-center justify-between text-sm text-gray-500">
      <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
      <div class="flex gap-2">
        <button @click="goTo(pagination.current_page - 1)" :disabled="pagination.current_page === 1" class="p-1.5 rounded-lg border border-gray-200 disabled:opacity-40 hover:border-teal-500"><ChevronLeft :size="16" /></button>
        <button @click="goTo(pagination.current_page + 1)" :disabled="pagination.current_page === pagination.last_page" class="p-1.5 rounded-lg border border-gray-200 disabled:opacity-40 hover:border-teal-500"><ChevronRight :size="16" /></button>
      </div>
    </div>
  </div>

  <!-- Create / edit modal -->
  <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
    <form @submit.prevent="submit" class="bg-white rounded-2xl shadow-xl w-full max-w-2xl overflow-hidden flex flex-col max-h-[90vh]">
      <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
        <h3 class="text-lg font-bold text-gray-800">{{ editingId ? 'Edit' : 'Add' }} {{ schema.singular }}</h3>
        <button type="button" @click="showModal = false" class="text-gray-400 hover:text-gray-600 p-1 text-lg leading-none">✕</button>
      </div>

      <div class="p-6 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-4">
        <FormField v-for="field in schema.fields" :key="field.name" :field="field" v-model="form[field.name]" :error="fieldError(field.name)" />
      </div>

      <div class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex justify-end gap-3">
        <button type="button" @click="showModal = false" class="px-4 py-2 text-gray-700 font-medium hover:bg-gray-200 rounded-lg transition">Cancel</button>
        <button type="submit" :disabled="saving" class="px-6 py-2 bg-teal-600 text-white font-medium hover:bg-teal-700 rounded-lg shadow-sm transition disabled:opacity-50">
          {{ saving ? 'Saving…' : editingId ? 'Update' : `Add ${schema.singular}` }}
        </button>
      </div>
    </form>
  </div>

  <div v-if="toast" class="fixed top-20 right-6 z-[60] px-4 py-3 rounded-lg shadow-lg text-sm font-medium text-white" :class="toast.error ? 'bg-red-600' : 'bg-gray-900'">
    {{ toast.message }}
  </div>

  <BulkBar v-model="picked" :rows="rows" :url="`${base}/bulk`" :actions="bulkActions" :csv="csvColumns" :csv-name="schema.uri.replace(/\//g, '-')" :pagination="pagination" @done="goTo" />
</template>
