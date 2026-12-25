<script>
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';
import RichTextEditor from '@/components/admin/resource/RichTextEditor.vue';
import ImageInput from '@/components/admin/media/ImageInput.vue';
import {
  Search, X, CheckCircle2, AlertCircle, XCircle, ExternalLink, Globe, Package, FolderTree,
  FileText, Store, Settings2, ArrowRightLeft, FileWarning, Loader2,
} from '@lucide/vue';

const TYPES = [
  { key: 'products', label: 'Products', icon: 'Package' },
  { key: 'categories', label: 'Categories', icon: 'FolderTree' },
  { key: 'pages', label: 'Pages', icon: 'FileText' },
  { key: 'stores', label: 'Seller stores', icon: 'Store' },
];

export default {
  components: {
    BulkBar, BulkCheck, Head, Link, RichTextEditor, ImageInput, Search, X, CheckCircle2, AlertCircle, XCircle, ExternalLink, Globe,
    Package, FolderTree, FileText, Store, Settings2, ArrowRightLeft, FileWarning, Loader2,
  },
  props: {
    summary: { type: Object, default: () => ({}) },
    defaults: { type: Object, default: () => ({}) },
  },
  data() {
    return {
      types: TYPES,
      type: 'products',
      search: '',
      filter: '',
      rows: [],
      picked: [],
      meta: { current_page: 1, last_page: 1, total: 0 },
      loading: false,
      editing: null, // row being edited
      form: null,
      originalOg: null,
      saving: false,
      errors: {},
      saved: false,
      searchTimer: null,
    };
  },
  computed: {
    bulkActions() {
      return [
        { name: 'noindex', label: 'Hide from search engines (noindex)', confirm: 'Google and other search engines will drop these pages from their results.' },
        { name: 'index', label: 'Show to search engines' },
      ];
    },
    csvColumns() {
      return {
        'Name': r => r.name,
        'Address': r => r.url,
        'Title': r => r.seo.meta_title || r.fallback.title,
        'Description': r => r.seo.meta_description || r.fallback.description,
        'Focus keyword': r => r.seo.focus_keyword,
        'Noindex': r => (r.seo.noindex ? 'Yes' : 'No'),
        'Score': r => this.rowScore(r),
      };
    },
    failedChecks() {
      return (this.summary.checks || []).filter((c) => !c.ok);
    },
    previewTitle() {
      if (!this.editing) return '';
      const t = this.form.meta_title || this.editing.fallback.title || this.editing.name;
      const tpl = this.defaults.titleTemplate || '{title} {sep} {site}';
      return tpl.replace('{title}', t).replace('{sep}', this.defaults.separator || '|').replace('{site}', this.defaults.site || '').replace(/\s+/g, ' ').trim();
    },
    previewDescription() {
      if (!this.editing) return '';
      return this.form.meta_description || this.editing.fallback.description || '';
    },
    previewUrl() {
      return this.editing?.url || '';
    },
    analysis() {
      if (!this.editing) return [];
      return this.analyse(this.editing, this.form);
    },
    score() {
      const a = this.analysis;
      if (!a.length) return 0;
      const pts = a.reduce((s, c) => s + (c.level === 'good' ? 2 : c.level === 'ok' ? 1 : 0), 0);
      return Math.round((pts / (a.length * 2)) * 100);
    },
  },
  mounted() {
    this.load();
  },
  methods: {
    async load(page = 1) {
      this.loading = true;
      try {
        const { data } = await axios.get('/admin/seo/manager', {
          params: { type: this.type, search: this.search || undefined, filter: this.filter || undefined, page },
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        this.rows = data.data;
        this.meta = data.meta;
      } finally {
        this.loading = false;
      }
    },
    setType(t) {
      this.type = t;
      this.picked = []; // ids repeat between types
      this.filter = '';
      this.load();
    },
    onSearch() {
      clearTimeout(this.searchTimer);
      this.searchTimer = setTimeout(() => this.load(), 300);
    },
    rowScore(row) {
      const a = this.analyse(row, row.seo);
      const pts = a.reduce((s, c) => s + (c.level === 'good' ? 2 : c.level === 'ok' ? 1 : 0), 0);
      return Math.round((pts / (a.length * 2)) * 100);
    },
    scoreClass(score) {
      return score >= 80 ? 'bg-green-500' : score >= 50 ? 'bg-amber-400' : 'bg-red-500';
    },
    analyse(row, f) {
      const checks = [];
      const title = (f.meta_title || row.fallback.title || '').trim();
      const desc = (f.meta_description || row.fallback.description || '').trim();
      const kw = (f.focus_keyword || '').trim().toLowerCase();

      const tl = title.length;
      checks.push(tl >= 30 && tl <= 60
        ? { level: 'good', text: `Title length is ${tl} characters (ideal 30–60).` }
        : tl > 60 ? { level: 'ok', text: `Title is ${tl} characters; Google may cut it after ~60.` }
          : { level: 'bad', text: `Title is short (${tl} characters). Aim for 30–60.` });

      const dl = desc.length;
      checks.push(!f.meta_description
        ? { level: dl >= 70 ? 'ok' : 'bad', text: 'No custom meta description; an automatic one is used. Write one to improve clicks.' }
        : dl >= 120 && dl <= 160 ? { level: 'good', text: `Description is ${dl} characters (ideal 120–160).` }
          : dl > 160 ? { level: 'ok', text: `Description is ${dl} characters; it may be cut after ~160.` }
            : { level: 'ok', text: `Description is short (${dl} characters). Aim for 120–160.` });

      if (kw) {
        checks.push(title.toLowerCase().includes(kw)
          ? { level: 'good', text: 'Focus keyword appears in the title.' }
          : { level: 'bad', text: 'Add the focus keyword to the SEO title.' });
        checks.push(desc.toLowerCase().includes(kw)
          ? { level: 'good', text: 'Focus keyword appears in the description.' }
          : { level: 'ok', text: 'Add the focus keyword to the meta description.' });
        const slug = (row.url || '').toLowerCase();
        const kwSlug = kw.replace(/\s+/g, '-');
        checks.push(slug.includes(kwSlug)
          ? { level: 'good', text: 'Focus keyword appears in the URL.' }
          : { level: 'ok', text: 'Focus keyword is not in the URL (change the name/slug to include it).' });
        if (row.content_text) {
          checks.push(row.content_text.toLowerCase().includes(kw)
            ? { level: 'good', text: 'Focus keyword appears in the page content.' }
            : { level: 'ok', text: 'Use the focus keyword in the product/page description.' });
        }
      } else {
        checks.push({ level: 'ok', text: 'Set a focus keyword, the main search phrase this page should rank for.' });
      }

      if (this.type === 'products') {
        const words = (row.content_text || '').split(/\s+/).filter(Boolean).length;
        checks.push(words >= 150
          ? { level: 'good', text: `Product description has ${words} words.` }
          : { level: words >= 50 ? 'ok' : 'bad', text: `Product description has only ${words} words. 150+ unique words rank better.` });
        checks.push(row.image
          ? { level: 'good', text: 'Product has an image.' }
          : { level: 'bad', text: 'Product has no image. It won\'t appear in Google Images or Shopping.' });
      }
      if (this.type === 'categories') {
        const text = (f.seo_content || '').replace(/<[^>]+>/g, ' ').split(/\s+/).filter(Boolean).length;
        checks.push(text >= 100
          ? { level: 'good', text: `Category has ${text} words of SEO text.` }
          : { level: 'ok', text: 'Add 100–300 words of category text (shown under the products) to help it rank.' });
      }
      if (f.noindex) checks.push({ level: 'bad', text: 'This page is set to noindex. It will not appear in search results.' });
      if (!row.is_public) checks.push({ level: 'bad', text: 'This item is not public (inactive / draft / unpublished).' });

      return checks;
    },
    edit(row) {
      this.editing = row;
      this.form = { ...row.seo, seo_content: row.seo.seo_content || '' };
      this.originalOg = row.seo.og_image || null;
      this.form.og_image = this.originalOg;
      this.errors = {};
      this.saved = false;
    },
    close() {
      this.editing = null;
    },
    async save() {
      this.saving = true;
      this.errors = {};
      this.saved = false;
      const fd = new FormData();
      ['meta_title', 'meta_description', 'meta_keywords', 'focus_keyword', 'canonical_url', 'seo_content'].forEach((k) => fd.append(k, this.form[k] || ''));
      fd.append('noindex', this.form.noindex ? '1' : '0');
      fd.append('nofollow', this.form.nofollow ? '1' : '0');
      // Only sent when changed; an empty value removes the image.
      if ((this.form.og_image || null) !== this.originalOg) fd.append('og_image', this.form.og_image || '');
      try {
        const { data } = await axios.post(`/admin/seo/manager/${this.type}/${this.editing.id}`, fd, {
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        const i = this.rows.findIndex((r) => r.id === data.row.id);
        if (i !== -1) this.rows.splice(i, 1, data.row);
        this.editing = data.row;
        this.form = { ...data.row.seo, seo_content: data.row.seo.seo_content || '' };
        this.originalOg = data.row.seo.og_image || null;
        this.saved = true;
      } catch (e) {
        this.errors = e.response?.data?.errors || { general: [e.response?.data?.message || 'Could not save.'] };
      } finally {
        this.saving = false;
      }
    },
    counterClass(len, min, max) {
      if (!len) return 'text-gray-400';
      return len >= min && len <= max ? 'text-green-600' : 'text-amber-600';
    },
  },
};
</script>

<template>
  <Head title="SEO manager" />

  <div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2"><Globe class="text-teal-600" /> SEO manager</h1>
        <p class="text-sm text-gray-500 mt-1">Control how each product, category, page and store appears in Google. Empty fields use the automatic templates from SEO settings.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <Link href="/admin/seo/settings" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium rounded-lg border border-gray-300 bg-white hover:bg-gray-50"><Settings2 :size="16" /> SEO settings</Link>
        <Link href="/admin/seo/redirects" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium rounded-lg border border-gray-300 bg-white hover:bg-gray-50"><ArrowRightLeft :size="16" /> Redirects</Link>
        <Link href="/admin/seo/404-monitor" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium rounded-lg border border-gray-300 bg-white hover:bg-gray-50"><FileWarning :size="16" /> 404 monitor</Link>
      </div>
    </div>

    <!-- Summary -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white rounded-xl border border-gray-100 p-4">
        <p class="text-xs text-gray-500">Products without SEO description</p>
        <p class="text-2xl font-bold mt-1" :class="summary.products_no_desc ? 'text-amber-600' : 'text-green-600'">{{ summary.products_no_desc }} <span class="text-sm text-gray-400 font-normal">/ {{ summary.products }}</span></p>
      </div>
      <div class="bg-white rounded-xl border border-gray-100 p-4">
        <p class="text-xs text-gray-500">Active products without image</p>
        <p class="text-2xl font-bold mt-1" :class="summary.products_no_image ? 'text-red-600' : 'text-green-600'">{{ summary.products_no_image }}</p>
      </div>
      <div class="bg-white rounded-xl border border-gray-100 p-4">
        <p class="text-xs text-gray-500">Categories without SEO description</p>
        <p class="text-2xl font-bold mt-1" :class="summary.categories_no_desc ? 'text-amber-600' : 'text-green-600'">{{ summary.categories_no_desc }} <span class="text-sm text-gray-400 font-normal">/ {{ summary.categories }}</span></p>
      </div>
      <div class="bg-white rounded-xl border border-gray-100 p-4">
        <p class="text-xs text-gray-500">Broken links (404s)</p>
        <p class="text-2xl font-bold mt-1" :class="summary.not_found ? 'text-red-600' : 'text-green-600'">{{ summary.not_found }} <span class="text-sm text-gray-400 font-normal">{{ summary.not_found_hits }} hits</span></p>
      </div>
    </div>

    <!-- Checklist -->
    <div class="bg-white rounded-xl border border-gray-100 p-5">
      <div class="flex items-center justify-between mb-3">
        <h2 class="text-sm font-bold text-gray-900">Site setup checklist</h2>
        <span class="text-xs text-gray-500">{{ (summary.checks || []).length - failedChecks.length }} / {{ (summary.checks || []).length }} done</span>
      </div>
      <div class="grid md:grid-cols-2 gap-x-6 gap-y-2">
        <div v-for="c in summary.checks" :key="c.label" class="flex items-start gap-2 text-sm">
          <CheckCircle2 v-if="c.ok" :size="16" class="text-green-600 shrink-0 mt-0.5" />
          <XCircle v-else :size="16" class="text-red-500 shrink-0 mt-0.5" />
          <div>
            <span :class="c.ok ? 'text-gray-600' : 'text-gray-900 font-medium'">{{ c.label }}</span>
            <span v-if="!c.ok" class="block text-xs text-gray-500">{{ c.hint }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- List -->
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
      <div class="flex flex-wrap border-b border-gray-100">
        <button
          v-for="t in types" :key="t.key" type="button" @click="setType(t.key)"
          class="px-4 py-3 text-sm font-semibold flex items-center gap-2 transition"
          :class="type === t.key ? 'text-teal-700 border-b-2 border-teal-600' : 'text-gray-500 hover:text-gray-700'"
        >
          <component :is="t.icon" :size="16" /> {{ t.label }}
        </button>
      </div>

      <div class="p-4 flex flex-wrap gap-3 border-b border-gray-100">
        <div class="relative flex-1 min-w-[200px]">
          <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
          <input v-model="search" @input="onSearch" type="text" placeholder="Search by name…" class="w-full pl-9" />
        </div>
        <select v-model="filter" @change="load()" class="min-w-[200px]">
          <option value="">All</option>
          <option value="missing_title">Missing SEO title</option>
          <option value="missing_description">Missing SEO description</option>
          <option value="noindex">Hidden from search (noindex)</option>
        </select>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
            <tr>
              <th class="pl-4 pr-1 py-3 w-10 text-left"><BulkCheck v-model="picked" :all="rows.map(r => r.id)" /></th>
              <th class="px-4 py-3 text-left">Name</th>
              <th class="px-4 py-3 text-left">Google preview</th>
              <th class="px-4 py-3 text-center">Score</th>
              <th class="px-4 py-3"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-if="loading"><td colspan="5" class="px-4 py-10 text-center text-gray-400"><Loader2 class="animate-spin inline" :size="20" /></td></tr>
            <tr v-else-if="!rows.length"><td colspan="5" class="px-4 py-10 text-center text-gray-400">Nothing found.</td></tr>
            <tr v-else v-for="row in rows" :key="row.id" class="hover:bg-gray-50 cursor-pointer" @click="edit(row)">
              <td class="pl-4 pr-1 py-3 align-top" @click.stop><BulkCheck v-model="picked" :id="row.id" /></td>
              <td class="px-4 py-3 align-top">
                <div class="flex items-center gap-3">
                  <img v-if="row.image" :src="row.image" class="w-9 h-9 rounded object-cover bg-gray-100" alt="" />
                  <div>
                    <div class="font-medium text-gray-800 line-clamp-1">{{ row.name }}</div>
                    <div class="flex gap-1 mt-1">
                      <span v-if="!row.is_public" class="text-[10px] px-1.5 py-0.5 rounded bg-gray-100 text-gray-600">Not public</span>
                      <span v-if="row.seo.noindex" class="text-[10px] px-1.5 py-0.5 rounded bg-red-50 text-red-600">noindex</span>
                      <span v-if="row.seo.meta_title || row.seo.meta_description" class="text-[10px] px-1.5 py-0.5 rounded bg-teal-50 text-teal-700">Custom</span>
                    </div>
                  </div>
                </div>
              </td>
              <td class="px-4 py-3 align-top max-w-xl">
                <div class="text-[#1a0dab] text-sm line-clamp-1">{{ row.seo.meta_title || row.fallback.title }}</div>
                <div class="text-xs text-gray-500 line-clamp-2">{{ row.seo.meta_description || row.fallback.description }}</div>
              </td>
              <td class="px-4 py-3 text-center align-top">
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-700">
                  <span class="w-2.5 h-2.5 rounded-full" :class="scoreClass(rowScore(row))"></span>{{ rowScore(row) }}
                </span>
              </td>
              <td class="px-4 py-3 text-right align-top">
                <button type="button" class="text-teal-700 font-medium text-sm hover:underline">Edit SEO</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="meta.last_page > 1" class="px-4 py-3 border-t border-gray-100 flex items-center justify-between text-sm">
        <span class="text-gray-500">{{ meta.total }} items</span>
        <div class="flex gap-2">
          <button :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)" class="px-3 py-1.5 rounded border border-gray-300 disabled:opacity-40">Previous</button>
          <span class="px-2 py-1.5 text-gray-600">{{ meta.current_page }} / {{ meta.last_page }}</span>
          <button :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)" class="px-3 py-1.5 rounded border border-gray-300 disabled:opacity-40">Next</button>
        </div>
      </div>
    </div>

    <!-- Editor drawer -->
    <div v-if="editing" class="fixed inset-0 z-50 flex justify-end bg-black/40" @click.self="close">
      <div class="bg-white w-full max-w-3xl h-full overflow-y-auto shadow-xl">
        <div class="sticky top-0 bg-white border-b border-gray-100 px-6 py-4 flex items-center justify-between z-10">
          <div class="min-w-0">
            <p class="text-xs text-gray-500 uppercase tracking-wide">{{ types.find(t => t.key === type).label }}</p>
            <h2 class="text-lg font-bold text-gray-900 truncate">{{ editing.name }}</h2>
          </div>
          <div class="flex items-center gap-3">
            <a v-if="editing.url" :href="editing.url" target="_blank" rel="noopener" class="text-sm text-gray-500 hover:text-gray-700 inline-flex items-center gap-1"><ExternalLink :size="14" /> View</a>
            <button type="button" @click="close" class="p-1 text-gray-400 hover:text-gray-600"><X :size="20" /></button>
          </div>
        </div>

        <div class="p-6 space-y-6">
          <!-- Google preview -->
          <div class="border border-gray-200 rounded-lg p-4 bg-white">
            <p class="text-[11px] uppercase tracking-wide text-gray-400 mb-2">Google search preview</p>
            <div class="text-xs text-[#202124] truncate">{{ previewUrl }}</div>
            <div class="text-[20px] leading-6 text-[#1a0dab] mt-1 line-clamp-1">{{ previewTitle }}</div>
            <div class="text-sm text-[#4d5156] mt-1 line-clamp-2">{{ previewDescription }}</div>
          </div>

          <!-- Score -->
          <div class="border border-gray-200 rounded-lg p-4">
            <div class="flex items-center justify-between mb-3">
              <p class="text-sm font-bold text-gray-900">SEO analysis</p>
              <span class="inline-flex items-center gap-2 text-sm font-bold">
                <span class="w-3 h-3 rounded-full" :class="scoreClass(score)"></span>{{ score }}/100
              </span>
            </div>
            <ul class="space-y-1.5">
              <li v-for="(c, i) in analysis" :key="i" class="flex items-start gap-2 text-sm">
                <CheckCircle2 v-if="c.level === 'good'" :size="15" class="text-green-600 shrink-0 mt-0.5" />
                <AlertCircle v-else-if="c.level === 'ok'" :size="15" class="text-amber-500 shrink-0 mt-0.5" />
                <XCircle v-else :size="15" class="text-red-500 shrink-0 mt-0.5" />
                <span class="text-gray-700">{{ c.text }}</span>
              </li>
            </ul>
          </div>

          <div v-if="errors.general" class="text-sm text-red-600">{{ errors.general[0] }}</div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Focus keyword</label>
            <input v-model="form.focus_keyword" type="text" placeholder="e.g. wireless earbuds price in bangladesh" class="w-full" />
            <p class="text-xs text-gray-500 mt-1">The main phrase people search for. Used for the analysis above.</p>
          </div>

          <div>
            <div class="flex justify-between mb-1">
              <label class="text-sm font-medium text-gray-700">SEO title</label>
              <span class="text-xs" :class="counterClass((form.meta_title || '').length, 30, 60)">{{ (form.meta_title || '').length }} / 60</span>
            </div>
            <input v-model="form.meta_title" type="text" :placeholder="editing.fallback.title" class="w-full" />
            <p v-if="errors.meta_title" class="text-xs text-red-600 mt-1">{{ errors.meta_title[0] }}</p>
          </div>

          <div>
            <div class="flex justify-between mb-1">
              <label class="text-sm font-medium text-gray-700">Meta description</label>
              <span class="text-xs" :class="counterClass((form.meta_description || '').length, 120, 160)">{{ (form.meta_description || '').length }} / 160</span>
            </div>
            <textarea v-model="form.meta_description" rows="3" :placeholder="editing.fallback.description" class="w-full"></textarea>
            <p v-if="errors.meta_description" class="text-xs text-red-600 mt-1">{{ errors.meta_description[0] }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Meta keywords</label>
            <input v-model="form.meta_keywords" type="text" placeholder="keyword one, keyword two" class="w-full" />
          </div>

          <!-- Social image -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Social share image</label>
            <ImageInput v-model="form.og_image" title="Choose a social share image" preview-class="h-[101px] w-48"
              help="1200×630 recommended. Defaults to the product image / site image." />
            <p v-if="errors.og_image" class="text-xs text-red-600 mt-1">{{ errors.og_image[0] }}</p>
          </div>

          <!-- Advanced -->
          <div class="border-t border-gray-100 pt-5 space-y-4">
            <p class="text-sm font-bold text-gray-900">Advanced</p>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Canonical URL</label>
              <input v-model="form.canonical_url" type="url" :placeholder="editing.url" class="w-full" />
              <p class="text-xs text-gray-500 mt-1">Only if this is a duplicate of another page. Leave empty normally. Pages with a different canonical are left out of the sitemap.</p>
              <p v-if="errors.canonical_url" class="text-xs text-red-600 mt-1">{{ errors.canonical_url[0] }}</p>
            </div>
            <label class="flex items-start gap-3 cursor-pointer">
              <input type="checkbox" v-model="form.noindex" class="mt-1" />
              <span class="text-sm"><span class="font-medium text-gray-800">Hide from search engines (noindex)</span><span class="block text-xs text-gray-500">Removes this page from Google and the sitemap.</span></span>
            </label>
            <label class="flex items-start gap-3 cursor-pointer">
              <input type="checkbox" v-model="form.nofollow" class="mt-1" />
              <span class="text-sm"><span class="font-medium text-gray-800">Don't follow links on this page (nofollow)</span></span>
            </label>
          </div>

          <div v-if="type === 'categories' || type === 'stores'" class="border-t border-gray-100 pt-5">
            <label class="block text-sm font-bold text-gray-900 mb-1">SEO text</label>
            <p class="text-xs text-gray-500 mb-2">Shown below the product grid on the first page. 100–300 words describing this {{ type === 'categories' ? 'category' : 'store' }}, using your keywords naturally.</p>
            <RichTextEditor v-model="form.seo_content" />
          </div>
        </div>

        <div class="sticky bottom-0 bg-white border-t border-gray-100 px-6 py-4 flex items-center justify-end gap-3">
          <span v-if="saved" class="text-sm text-green-600">Saved.</span>
          <button type="button" @click="close" class="px-4 py-2 text-sm font-medium text-gray-700 rounded-lg hover:bg-gray-100">Close</button>
          <button type="button" @click="save" :disabled="saving" class="px-5 py-2 text-sm font-medium rounded-lg bg-gray-900 hover:bg-black text-white disabled:opacity-50">
            {{ saving ? 'Saving…' : 'Save SEO' }}
          </button>
        </div>
      </div>
    </div>
  </div>

  <BulkBar v-model="picked" :rows="rows" :url="`/admin/seo/manager/${type}/bulk`" :actions="bulkActions" :csv="csvColumns" :csv-name="`seo-${type}`" :pagination="meta" @done="load" />
</template>
