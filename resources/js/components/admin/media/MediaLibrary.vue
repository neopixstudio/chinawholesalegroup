<template>
  <div
    class="flex flex-col min-h-0 h-full"
    @dragover.prevent="dragging = true"
    @dragleave.prevent="onDragLeave"
    @drop.prevent="onDrop"
  >
    <!-- Toolbar -->
    <div class="flex flex-wrap items-center gap-3 pb-4">
      <div class="relative flex-1 min-w-[200px]">
        <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
        <input
          v-model="search"
          type="search"
          placeholder="Search images by name…"
          class="w-full h-10 pl-9 pr-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500"
        />
      </div>
      <button
        type="button"
        @click="$refs.fileInput.click()"
        :disabled="uploading"
        class="h-10 inline-flex items-center gap-2 px-4 rounded-lg bg-teal-600 hover:bg-teal-700 disabled:opacity-60 text-white text-sm font-semibold transition"
      >
        <Loader2 v-if="uploading" :size="16" class="animate-spin" />
        <Upload v-else :size="16" />
        {{ uploading ? 'Uploading…' : 'Upload images' }}
      </button>
      <input ref="fileInput" type="file" accept="image/*" multiple class="hidden" @change="onFilesPicked" />
    </div>

    <p v-if="error" class="mb-3 text-sm text-red-600 bg-red-50 border border-red-100 rounded-lg px-3 py-2">{{ error }}</p>

    <!-- Grid -->
    <div class="relative flex-1 min-h-0 overflow-y-auto rounded-lg">
      <div
        v-if="dragging"
        class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-teal-500 bg-teal-50/90 text-teal-700 font-semibold"
      >
        <Upload :size="28" /> Drop images to upload
      </div>

      <div v-if="loading && !items.length" class="py-16 text-center text-sm text-gray-400">Loading images…</div>

      <div v-else-if="!items.length" class="py-16 text-center">
        <ImageIcon :size="44" class="mx-auto text-gray-300 mb-2" />
        <p class="text-sm text-gray-500">{{ search ? 'No images match your search.' : 'No images yet. Upload or drag some here.' }}</p>
      </div>

      <div v-else class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 gap-3">
        <div
          v-for="item in items"
          :key="item.id"
          role="button"
          tabindex="0"
          @click="toggle(item)"
          @keydown.enter.prevent="toggle(item)"
          @dblclick="selectable && $emit('confirm', [item])"
          class="group relative aspect-square rounded-lg overflow-hidden border bg-gray-50 cursor-pointer outline-none transition"
          :class="isSelected(item) ? 'border-teal-500 ring-2 ring-teal-500' : 'border-gray-200 hover:border-gray-300 focus-visible:ring-2 focus-visible:ring-teal-300'"
          :title="item.name"
        >
          <img :src="item.url" :alt="item.name" loading="lazy" class="w-full h-full object-contain" />
          <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/60 to-transparent px-2 pt-4 pb-1.5 opacity-0 group-hover:opacity-100 transition">
            <p class="text-[11px] text-white truncate">{{ item.name }}</p>
          </div>
          <span
            v-if="isSelected(item)"
            class="absolute top-1.5 left-1.5 h-6 w-6 rounded-full bg-teal-600 text-white flex items-center justify-center shadow"
          ><Check :size="14" /></span>
          <button
            v-if="deletable"
            type="button"
            @click.stop="remove(item)"
            class="absolute top-1.5 right-1.5 p-1.5 rounded-full bg-white/90 text-red-500 hover:text-red-700 shadow-sm opacity-0 group-hover:opacity-100 focus:opacity-100 transition"
            title="Delete image"
          ><Trash2 :size="14" /></button>
        </div>
      </div>

      <div v-if="hasMore" class="py-4 text-center">
        <button type="button" @click="load(page + 1)" :disabled="loading" class="text-sm font-medium text-teal-600 hover:text-teal-700 disabled:opacity-50">
          {{ loading ? 'Loading…' : 'Load more' }}
        </button>
      </div>
    </div>

    <!-- Details of the last clicked image -->
    <div v-if="focused" class="mt-3 flex items-center gap-3 rounded-lg border border-gray-100 bg-gray-50 px-3 py-2 text-xs text-gray-500">
      <span class="font-medium text-gray-700 truncate max-w-[40%]">{{ focused.name }}</span>
      <span v-if="focused.width">{{ focused.width }} × {{ focused.height }}</span>
      <span>{{ formatBytes(focused.size) }}</span>
      <a :href="focused.url" target="_blank" rel="noopener" class="ml-auto inline-flex items-center gap-1 text-teal-600 hover:text-teal-700">
        <ExternalLink :size="12" /> Open
      </a>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import { Search, Upload, Loader2, Check, Trash2, ExternalLink, Image as ImageIcon } from '@lucide/vue';
import { formatBytes } from './media.js';

export default {
  name: 'MediaLibrary',
  components: { Search, Upload, Loader2, Check, Trash2, ExternalLink, ImageIcon },
  props: {
    selectable: { type: Boolean, default: true },
    multiple: { type: Boolean, default: false },
    deletable: { type: Boolean, default: false },
  },
  emits: ['update:selection', 'confirm'],
  data() {
    return {
      items: [],
      page: 1,
      hasMore: false,
      loading: false,
      uploading: false,
      dragging: false,
      search: '',
      selected: [],
      focused: null,
      error: '',
      searchTimer: null,
    };
  },
  watch: {
    search() {
      clearTimeout(this.searchTimer);
      this.searchTimer = setTimeout(() => this.load(1), 300);
    },
  },
  mounted() {
    this.load(1);
  },
  methods: {
    formatBytes,
    async load(page) {
      this.loading = true;
      try {
        const { data } = await axios.get('/admin/media/items', { params: { page, search: this.search || undefined } });
        this.items = page === 1 ? data.data : [...this.items, ...data.data];
        this.page = data.current_page;
        this.hasMore = data.current_page < data.last_page;
      } catch {
        this.error = 'Could not load the media library.';
      } finally {
        this.loading = false;
      }
    },
    isSelected(item) {
      return this.selected.some(s => s.id === item.id);
    },
    toggle(item) {
      this.focused = item;
      if (!this.selectable) return;
      if (this.isSelected(item)) {
        this.selected = this.selected.filter(s => s.id !== item.id);
      } else {
        this.selected = this.multiple ? [...this.selected, item] : [item];
      }
      this.$emit('update:selection', this.selected);
    },
    onFilesPicked(e) {
      this.upload(Array.from(e.target.files || []));
      e.target.value = '';
    },
    onDragLeave(e) {
      if (!this.$el.contains(e.relatedTarget)) this.dragging = false;
    },
    onDrop(e) {
      this.dragging = false;
      this.upload(Array.from(e.dataTransfer?.files || []).filter(f => f.type.startsWith('image/')));
    },
    async upload(files) {
      if (!files.length) return;
      this.uploading = true;
      this.error = '';
      try {
        // Small batches keep each request under the server's upload limits.
        for (let i = 0; i < files.length; i += 5) {
          const body = new FormData();
          files.slice(i, i + 5).forEach(f => body.append('files[]', f));
          const { data } = await axios.post('/admin/media', body);
          this.items = [...data.media.slice().reverse(), ...this.items];
          if (this.selectable) {
            this.selected = this.multiple ? [...this.selected, ...data.media] : [data.media[data.media.length - 1]];
            this.$emit('update:selection', this.selected);
          }
          this.focused = data.media[data.media.length - 1];
        }
      } catch (e) {
        const errors = e.response?.data?.errors;
        this.error = errors ? Object.values(errors).flat()[0] : (e.response?.data?.message || 'Upload failed.');
      } finally {
        this.uploading = false;
      }
    },
    async remove(item) {
      if (!confirm(`Delete "${item.name}" permanently? Anything still using this image will show it as missing.`)) return;
      try {
        await axios.delete(`/admin/media/${item.id}`);
        this.items = this.items.filter(i => i.id !== item.id);
        this.selected = this.selected.filter(s => s.id !== item.id);
        if (this.focused?.id === item.id) this.focused = null;
        this.$emit('update:selection', this.selected);
      } catch (e) {
        this.error = e.response?.data?.message || 'Could not delete the image.';
      }
    },
  },
};
</script>
