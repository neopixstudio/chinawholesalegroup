<template>
  <Teleport to="body">
    <div v-if="open" class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm" @click.self="close" @keydown.esc="close">
      <div class="bg-white rounded-xl shadow-2xl w-full max-w-5xl h-[85vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
          <div>
            <h3 class="text-lg font-bold text-gray-800">{{ title }}</h3>
            <p class="text-xs text-gray-500">Pick from previously uploaded images or upload new ones{{ multiple ? ' — you can select several' : '' }}.</p>
          </div>
          <button type="button" @click="close" class="p-2 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100" title="Close"><X :size="20" /></button>
        </div>

        <div class="flex-1 min-h-0 p-6">
          <MediaLibrary :multiple="multiple" @update:selection="selection = $event" @confirm="confirm" />
        </div>

        <div class="flex items-center justify-between gap-3 px-6 py-4 border-t border-gray-100 bg-gray-50">
          <span class="text-sm text-gray-500">{{ selection.length }} selected</span>
          <div class="flex gap-2">
            <button type="button" @click="close" class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</button>
            <button
              type="button"
              @click="confirm(selection)"
              :disabled="!selection.length"
              class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 disabled:opacity-50 text-white text-sm font-semibold"
            >{{ multiple ? 'Add selected' : 'Use this image' }}</button>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script>
import { X } from '@lucide/vue';
import MediaLibrary from './MediaLibrary.vue';

/** Modal over the media library. Emits `select` with the chosen media records. */
export default {
  name: 'MediaPicker',
  components: { X, MediaLibrary },
  props: {
    open: { type: Boolean, default: false },
    multiple: { type: Boolean, default: false },
    title: { type: String, default: 'Media library' },
  },
  emits: ['update:open', 'select'],
  data() {
    return { selection: [] };
  },
  watch: {
    open(value) {
      if (value) this.selection = [];
    },
  },
  methods: {
    close() {
      this.$emit('update:open', false);
    },
    confirm(items) {
      if (!items.length) return;
      this.$emit('select', items);
      this.close();
    },
  },
};
</script>
