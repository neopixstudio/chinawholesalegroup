<script>
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Download, Settings2, Trash2 } from '@lucide/vue';
import BarChart from '@/components/admin/BarChart.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

export default {
  layout: AdminLayout,
  components: { BarChart, ChevronLeft, ChevronRight, Download, Head, Link, Settings2, Trash2 },
  props: {
    filters: { type: Object, required: true },
    filtered: Boolean,
    statuses: { type: Object, required: true },
    languages: { type: Array, required: true },
    shops: { type: Object, required: true },
    enabled: Boolean,
    today: { type: Object, required: true },
    conversations: { type: Object, required: true },
    totals: { type: Object, required: true },
    timeline: { type: Array, required: true },
    topQuestions: { type: Array, required: true },
    topPages: { type: Array, required: true },
  },
  data() {
    return { form: this.formFrom(this.filters), picked: [] };
  },
  computed: {
    tiles() {
      const t = this.totals;

      return [
        { label: 'Conversations', value: this.number(t.conversations), note: `${this.number(t.messages)} questions` },
        {
          label: 'Answered',
          value: t.messages ? `${Math.round((t.answered / t.messages) * 100)}%` : '–',
          note: `${this.number(t.broken)} failed · ${this.number(t.capped)} over the daily limit`,
        },
        { label: 'Average answer time', value: t.duration_ms ? `${(t.duration_ms / 1000).toFixed(1)} s` : '–' },
        {
          label: 'Tokens used',
          value: this.number(t.input_tokens + t.output_tokens),
          note: `${this.number(t.input_tokens)} in · ${this.number(t.output_tokens)} out`,
        },
        { label: 'Messages today', value: `${this.number(this.today.count)} / ${this.number(this.today.limit)}`, note: this.today.retail === null ? 'Whole site, all filters off' : `Wholesale shop · ${this.number(this.today.retail)} on the retail shop` },
      ];
    },
    exportUrl() {
      return `/admin/chatbot/export?${new URLSearchParams(this.clean(this.filters))}`;
    },
    allPicked() {
      return this.conversations.data.length > 0 && this.picked.length === this.conversations.data.length;
    },
  },
  watch: {
    filters(value) {
      this.form = this.formFrom(value);
    },
    conversations() {
      this.picked = [];
    },
  },
  methods: {
    formFrom(filters) {
      return { from: '', to: '', shop: '', status: '', language: '', search: '', ...filters };
    },
    clean(filters) {
      return Object.fromEntries(Object.entries(filters).filter(([, value]) => value));
    },
    apply() {
      router.get('/admin/chatbot', this.clean(this.form), { preserveState: true, preserveScroll: true });
    },
    goTo(url) {
      if (url) {
        router.get(url, {}, { preserveState: true });
      }
    },
    pickAll(event) {
      this.picked = event.target.checked ? this.conversations.data.map((c) => c.id) : [];
    },
    remove() {
      if (!confirm(`Delete ${this.picked.length} conversation(s) for good?`)) {
        return;
      }

      router.delete('/admin/chatbot', { data: { ids: this.picked }, preserveScroll: true });
    },
    number(value) {
      return Number(value || 0).toLocaleString();
    },
    date(value) {
      return new Date(value).toLocaleString(undefined, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
    },
  },
};
</script>

<template>
  <Head title="Chat assistant" />

  <div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-gray-800">Chat assistant</h1>
        <p class="text-gray-500 text-sm mt-1">What visitors asked the assistant on the websites, and what it answered.</p>
      </div>
      <Link href="/admin/chatbot-settings" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
        <Settings2 :size="16" /> Settings
      </Link>
    </div>

    <p v-if="!enabled" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
      The assistant is not on the website. Add a Google Gemini API key and switch it on in the settings.
    </p>

    <form class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex flex-wrap items-end gap-3 text-sm" @submit.prevent="apply">
      <label class="text-xs font-semibold text-gray-600">From<input v-model="form.from" type="date" class="mt-1 block h-9 rounded-lg border border-gray-200 px-3 text-sm font-normal" /></label>
      <label class="text-xs font-semibold text-gray-600">To<input v-model="form.to" type="date" class="mt-1 block h-9 rounded-lg border border-gray-200 px-3 text-sm font-normal" /></label>
      <label class="text-xs font-semibold text-gray-600">Shop
        <select v-model="form.shop" class="mt-1 block h-9 rounded-lg border border-gray-200 bg-white px-3 py-0 text-sm font-normal text-gray-800">
          <option value="">Both</option>
          <option v-for="(label, value) in shops" :key="value" :value="value">{{ label }}</option>
        </select>
      </label>
      <label class="text-xs font-semibold text-gray-600">Status
        <select v-model="form.status" class="mt-1 block h-9 rounded-lg border border-gray-200 bg-white px-3 py-0 text-sm font-normal text-gray-800">
          <option value="">All</option>
          <option v-for="(label, value) in statuses" :key="value" :value="value">{{ label }}</option>
        </select>
      </label>
      <label class="text-xs font-semibold text-gray-600">Language
        <select v-model="form.language" class="mt-1 block h-9 rounded-lg border border-gray-200 bg-white px-3 py-0 text-sm font-normal text-gray-800">
          <option value="">All</option>
          <option v-for="language in languages" :key="language" :value="language">{{ language }}</option>
          <option value="other">Other / unclear</option>
        </select>
      </label>
      <label class="flex-1 min-w-48 text-xs font-semibold text-gray-600">Search<input v-model="form.search" type="search" maxlength="200" placeholder="Word in a question or answer" class="mt-1 block h-9 w-full rounded-lg border border-gray-200 px-3 text-sm font-normal" /></label>
      <button type="submit" class="h-9 px-4 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold">Show</button>
      <Link v-if="filtered" href="/admin/chatbot" class="h-9 px-3 inline-flex items-center rounded-lg text-gray-600 hover:bg-gray-100">Reset</Link>
      <a :href="exportUrl" class="h-9 px-3 inline-flex items-center gap-1.5 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50"><Download :size="15" /> CSV</a>
    </form>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
      <div v-for="tile in tiles" :key="tile.label" class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <p class="text-xs text-gray-500">{{ tile.label }}</p>
        <p class="text-xl font-bold text-gray-800 mt-1 tabular-nums">{{ tile.value }}</p>
        <p v-if="tile.note" class="text-xs text-gray-500 mt-1">{{ tile.note }}</p>
      </div>
    </div>

    <template v-if="totals.messages">
      <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h2 class="font-semibold text-gray-800 mb-4">Questions over time</h2>
        <BarChart :points="timeline" format="number" height="12rem" />
      </div>

      <div class="grid md:grid-cols-2 gap-4">
        <div v-for="list in [{ title: 'Most asked questions', rows: topQuestions }, { title: 'Pages visitors asked from', rows: topPages }]" :key="list.title" class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
          <h2 class="font-semibold text-gray-800 mb-2">{{ list.title }}</h2>
          <p v-if="!list.rows.length" class="text-sm text-gray-500">–</p>
          <div v-for="row in list.rows" :key="row.label" class="flex justify-between gap-4 py-1.5 border-t border-gray-50 text-sm">
            <span class="text-gray-700 break-words min-w-0">{{ row.label }}</span>
            <span class="font-semibold text-gray-800 tabular-nums">{{ number(row.count) }}</span>
          </div>
        </div>
      </div>
    </template>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
      <div v-if="picked.length" class="flex items-center justify-between gap-4 px-4 py-2.5 bg-gray-50 border-b border-gray-100 text-sm">
        <span class="text-gray-600">{{ picked.length }} selected</span>
        <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-50 text-red-600 font-semibold hover:bg-red-100" @click="remove"><Trash2 :size="14" /> Delete</button>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-sm text-gray-700">
          <thead class="bg-gray-50 text-left text-xs text-gray-500">
            <tr>
              <th class="px-4 py-3 w-8"><input type="checkbox" :checked="allPicked" aria-label="Select all" @change="pickAll" /></th>
              <th class="px-4 py-3">Last message</th>
              <th class="px-4 py-3">First question</th>
              <th class="px-4 py-3">Shop</th>
              <th class="px-4 py-3">Questions</th>
              <th class="px-4 py-3">Language</th>
              <th class="px-4 py-3">Page</th>
              <th class="px-4 py-3">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr v-for="c in conversations.data" :key="c.id" class="hover:bg-gray-50/60">
              <td class="px-4 py-3"><input v-model="picked" type="checkbox" :value="c.id" aria-label="Select" /></td>
              <td class="px-4 py-3 whitespace-nowrap text-gray-500">{{ date(c.last_at) }}</td>
              <td class="px-4 py-3 min-w-60 max-w-md"><Link :href="`/admin/chatbot/${c.id}`" class="font-medium text-teal-700 hover:underline line-clamp-2 break-words">{{ c.question ?? 'Photo without text' }}</Link></td>
              <td class="px-4 py-3 whitespace-nowrap">{{ shops[c.shop] ?? c.shop }}</td>
              <td class="px-4 py-3 tabular-nums">{{ c.count }}</td>
              <td class="px-4 py-3">{{ c.language ?? '–' }}</td>
              <td class="px-4 py-3 max-w-52 truncate text-gray-500" :title="c.page">{{ c.page ?? '–' }}</td>
              <td class="px-4 py-3 whitespace-nowrap">
                <span v-if="!c.problems.length" class="px-2 py-0.5 rounded-full bg-teal-50 text-teal-700 text-xs font-semibold">Answered</span>
                <span v-for="status in c.problems" :key="status" class="mr-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 text-xs font-semibold">{{ statuses[status] ?? status }}</span>
              </td>
            </tr>
            <tr v-if="!conversations.data.length">
              <td colspan="8" class="px-4 py-12 text-center text-gray-500">{{ filtered ? 'No conversations match these filters.' : 'No conversations in the last 30 days.' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-if="conversations.last_page > 1" class="flex items-center justify-end gap-2 px-4 py-3 border-t border-gray-100 text-sm text-gray-600">
        <button type="button" :disabled="!conversations.prev_page_url" aria-label="Previous page" class="w-8 h-8 rounded border border-gray-200 flex items-center justify-center disabled:opacity-40" @click="goTo(conversations.prev_page_url)"><ChevronLeft :size="16" /></button>
        Page {{ conversations.current_page }} of {{ conversations.last_page }}
        <button type="button" :disabled="!conversations.next_page_url" aria-label="Next page" class="w-8 h-8 rounded border border-gray-200 flex items-center justify-center disabled:opacity-40" @click="goTo(conversations.next_page_url)"><ChevronRight :size="16" /></button>
      </div>
    </div>
  </div>
</template>
