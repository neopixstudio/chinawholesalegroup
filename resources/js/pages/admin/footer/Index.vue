<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Save, Plus, Trash2, ArrowUp, ArrowDown } from '@lucide/vue';
import axios from 'axios';
import ImageInput from '@/components/admin/media/ImageInput.vue';

export default {
  layout: AdminLayout,
  components: { Head, Link, Save, Plus, Trash2, ArrowUp, ArrowDown, ImageInput },
  props: {
    settings: Object,
    logoUrl: String,
    pageOptions: Array,
  },
  data() {
    return {
      form: { ...this.settings, footer_links: this.settings.footer_links.map(link => ({ ...link })) },
      logo: this.settings.footer_logo || null,
      originalLogo: this.settings.footer_logo || null,
      saving: false,
      errors: {},
      message: null,
      pickPage: '',
    };
  },
  methods: {
    addLink(link = { label: '', url: '' }) {
      this.form.footer_links.push({ ...link });
    },
    addPicked() {
      const page = this.pageOptions.find(p => p.url === this.pickPage);
      if (page) this.addLink(page);
      this.pickPage = '';
    },
    move(index, offset) {
      const links = this.form.footer_links;
      const target = index + offset;
      if (target < 0 || target >= links.length) return;
      [links[index], links[target]] = [links[target], links[index]];
    },
    error(key) {
      return this.errors[key]?.[0];
    },
    linkError(index) {
      return this.error(`footer_links.${index}.label`) || this.error(`footer_links.${index}.url`);
    },
    async save() {
      this.saving = true;
      this.errors = {};
      const body = new FormData();
      for (const [key, value] of Object.entries(this.form)) {
        if (key === 'footer_links' || key === 'footer_logo') continue;
        body.append(key, typeof value === 'boolean' ? (value ? '1' : '0') : (value ?? ''));
      }
      this.form.footer_links.forEach((link, i) => {
        body.append(`footer_links[${i}][label]`, link.label ?? '');
        body.append(`footer_links[${i}][url]`, link.url ?? '');
      });
      // Only sent when changed; an empty value removes the logo.
      if (this.logo !== this.originalLogo) body.append('footer_logo', this.logo ?? '');

      try {
        const res = await axios.post('/admin/footer', body);
        this.message = res.data.message;
        this.originalLogo = this.logo;
        setTimeout(() => { this.message = null; }, 3000);
      } catch (e) {
        this.errors = e.response?.data?.errors || {};
        this.message = null;
      } finally {
        this.saving = false;
      }
    },
  },
};
</script>

<template>
  <Head title="Footer" />

  <div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Footer</h1>
    <p class="text-gray-500 text-sm mt-1">
      What appears at the bottom of every storefront page. Contact details and social links come from
      <Link href="/admin/settings" class="text-teal-600 hover:underline">Settings</Link>.
    </p>
  </div>

  <form @submit.prevent="save" class="max-w-3xl space-y-6">
    <section class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
      <h2 class="font-semibold text-gray-800 mb-4">Brand</h2>
      <div class="grid sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Footer logo</label>
          <ImageInput v-model="logo" title="Choose a footer logo" preview-class="h-16 w-32" :help="logo ? '' : 'Without a logo, the site name is shown.'" />
          <p v-if="error('footer_logo')" class="mt-1 text-xs text-red-500">{{ error('footer_logo') }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
          <textarea v-model="form.footer_description" rows="3" placeholder="Defaults to the site tagline"
            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm outline-none focus:border-teal-500"></textarea>
        </div>
      </div>
    </section>

    <section class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
      <h2 class="font-semibold text-gray-800 mb-4">Column headings</h2>
      <div class="grid sm:grid-cols-2 gap-4">
        <div v-for="field in [
          { key: 'footer_contact_title', label: 'Contact column' },
          { key: 'footer_links_title', label: 'Links column' },
          { key: 'footer_social_title', label: 'Social column' },
          { key: 'footer_app_title', label: 'App download' },
        ]" :key="field.key">
          <label class="block text-sm font-medium text-gray-700 mb-1">{{ field.label }}</label>
          <input v-model="form[field.key]" type="text" class="w-full" />
          <p v-if="error(field.key)" class="mt-1 text-xs text-red-500">{{ error(field.key) }}</p>
        </div>
      </div>
    </section>

    <section class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
      <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <h2 class="font-semibold text-gray-800">{{ form.footer_links_title || 'Links' }}</h2>
        <div class="flex items-center gap-2">
          <select v-model="pickPage" @change="addPicked" class="h-9 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white">
            <option value="">Add a page…</option>
            <option v-for="page in pageOptions" :key="page.url" :value="page.url">{{ page.label }}</option>
          </select>
          <button type="button" @click="addLink()" class="h-9 px-3 rounded-lg border border-gray-200 text-sm font-medium text-gray-600 hover:border-teal-500 hover:text-teal-600 flex items-center gap-1">
            <Plus :size="15" /> Custom link
          </button>
        </div>
      </div>

      <p v-if="!form.footer_links.length" class="text-sm text-gray-400">No links. The column will be empty.</p>
      <div v-for="(link, i) in form.footer_links" :key="i" class="mb-2">
        <div class="flex items-center gap-2">
          <div class="flex flex-col">
            <button type="button" @click="move(i, -1)" :disabled="i === 0" class="text-gray-400 hover:text-gray-700 disabled:opacity-30"><ArrowUp :size="14" /></button>
            <button type="button" @click="move(i, 1)" :disabled="i === form.footer_links.length - 1" class="text-gray-400 hover:text-gray-700 disabled:opacity-30"><ArrowDown :size="14" /></button>
          </div>
          <input v-model="link.label" type="text" placeholder="Label" class="w-full" />
          <input v-model="link.url" type="text" placeholder="/page/about or https://…" class="w-full" />
          <button type="button" @click="form.footer_links.splice(i, 1)" class="p-2 text-red-500 hover:bg-red-50 rounded-lg" title="Remove"><Trash2 :size="16" /></button>
        </div>
        <p v-if="linkError(i)" class="ml-6 mt-1 text-xs text-red-500">{{ linkError(i) }}</p>
      </div>
    </section>

    <section class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
      <h2 class="font-semibold text-gray-800 mb-1">App download links</h2>
      <p class="text-xs text-gray-400 mb-4">Each store button only shows when it has a link. With neither, the section is hidden.</p>
      <div class="grid sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">App Store URL</label>
          <input v-model="form.footer_app_store_url" type="url" placeholder="https://apps.apple.com/…" class="w-full" />
          <p v-if="error('footer_app_store_url')" class="mt-1 text-xs text-red-500">{{ error('footer_app_store_url') }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Google Play URL</label>
          <input v-model="form.footer_play_store_url" type="url" placeholder="https://play.google.com/…" class="w-full" />
          <p v-if="error('footer_play_store_url')" class="mt-1 text-xs text-red-500">{{ error('footer_play_store_url') }}</p>
        </div>
      </div>
    </section>

    <section class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
      <h2 class="font-semibold text-gray-800">Bottom bar</h2>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Copyright text</label>
        <input v-model="form.footer_copyright" type="text" class="w-full" />
        <p class="mt-1 text-xs text-gray-400"><code>{year}</code> becomes the current year and <code>{site_name}</code> the site name.</p>
        <p v-if="error('footer_copyright')" class="mt-1 text-xs text-red-500">{{ error('footer_copyright') }}</p>
      </div>
      <label class="flex items-center gap-2 cursor-pointer">
        <input v-model="form.footer_show_partners" type="checkbox" class="h-4 w-4 text-teal-600 rounded" />
        <span class="text-sm text-gray-700">Show partner logos above the footer</span>
      </label>
    </section>

    <div class="flex items-center justify-end gap-4">
      <span v-if="message" class="text-sm text-teal-600">{{ message }}</span>
      <span v-else-if="Object.keys(errors).length" class="text-sm text-red-500">Please fix the highlighted fields.</span>
      <button type="submit" :disabled="saving" class="px-5 py-2 bg-teal-600 text-white font-medium hover:bg-teal-700 rounded-lg shadow-sm transition disabled:opacity-50 flex items-center gap-2">
        <Save :size="17" /> {{ saving ? 'Saving…' : 'Save footer' }}
      </button>
    </div>
  </form>
</template>
