<template>
  <div>
    <div class="flex items-start gap-4">
      <button
        type="button"
        @click="open = true"
        class="relative shrink-0 flex items-center justify-center overflow-hidden rounded-lg border border-dashed bg-gray-50 transition hover:border-teal-400"
        :class="[previewClass, url ? 'border-gray-200' : 'border-gray-300']"
        :title="url ? 'Change image' : 'Choose image'"
      >
        <img v-if="url" :src="url" alt="" class="w-full h-full object-contain p-1" />
        <ImagePlus v-else :size="26" class="text-gray-400" />
      </button>

      <div class="flex flex-col gap-2 pt-1">
        <div class="flex flex-wrap gap-2">
          <button
            type="button"
            @click="open = true"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-teal-50 text-teal-700 hover:bg-teal-100 text-sm font-semibold transition"
          >
            <Images :size="15" /> {{ url ? 'Change image' : 'Choose image' }}
          </button>
          <button
            v-if="url && removable"
            type="button"
            @click="$emit('update:modelValue', null)"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-red-600 hover:bg-red-50 text-sm font-medium transition"
          >
            <Trash2 :size="15" /> Remove
          </button>
        </div>
        <p v-if="help" class="text-xs text-gray-400">{{ help }}</p>
      </div>
    </div>

    <MediaPicker v-model:open="open" :title="title" @select="items => $emit('update:modelValue', items[0][valueAs])" />
  </div>
</template>

<script>
import { ImagePlus, Images, Trash2 } from '@lucide/vue';
import MediaPicker from './MediaPicker.vue';
import { mediaUrl } from './media.js';

/**
 * A single image field backed by the media library.
 * v-model holds the image's path on the public disk (or its URL, see valueAs), or null.
 */
export default {
  name: 'ImageInput',
  components: { ImagePlus, Images, Trash2, MediaPicker },
  props: {
    modelValue: { type: String, default: null },
    /** Store the picked image's 'path' on the public disk (default) or its full 'url'. */
    valueAs: { type: String, default: 'path', validator: v => ['path', 'url'].includes(v) },
    removable: { type: Boolean, default: true },
    help: { type: String, default: '' },
    title: { type: String, default: 'Choose an image' },
    previewClass: { type: String, default: 'h-24 w-24' },
  },
  emits: ['update:modelValue'],
  data() {
    return { open: false };
  },
  computed: {
    url() {
      return mediaUrl(this.modelValue);
    },
  },
};
</script>
