<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { Trash2, Edit2, Plus, Play, Video } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';
import ImageInput from '@/components/admin/media/ImageInput.vue';

export default {
  layout: AdminLayout,
  components: { BulkBar, BulkCheck, Head, Trash2, Edit2, Plus, Play, Video, ImageInput },
  data() {
    return {
      picked: [],
      videos: [],
      isLoading: true,
      isEditing: false,
      showModal: false,
      form: useForm({
        id: null,
        title: '',
        youtube_url: '',
        order: 0,
        is_active: true,
        thumbnail: null
      }),
      originalThumbnail: null
    };
  },
  computed: {
    bulkActions() {
      return [
        { name: 'activate', label: 'Activate' },
        { name: 'deactivate', label: 'Deactivate' },
        { name: 'delete', label: 'Delete', danger: true, confirm: 'Delete the selected videos? This cannot be undone.' },
      ];
    },
    csvColumns() {
      return {
        'Order': r => r.order,
        'Title': r => r.title,
        'YouTube link': r => r.youtube_url,
        'Active': r => (r.is_active ? 'Yes' : 'No'),
      };
    },
  },
  mounted() {
    this.fetchVideos();
  },
  methods: {
    async fetchVideos() {
      this.isLoading = true;
      try {
        const res = await axios.get('/admin/videos', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        this.videos = res.data.videos;
      } catch (e) {
        console.error('Failed to fetch videos', e);
      } finally {
        this.isLoading = false;
      }
    },
    openCreateModal() {
      this.isEditing = false;
      this.form.reset();
      this.originalThumbnail = null;
      this.showModal = true;
    },
    openEditModal(video) {
      this.isEditing = true;
      this.form.id          = video.id;
      this.form.title       = video.title;
      this.form.youtube_url = video.youtube_url;
      this.form.order       = video.order;
      this.form.is_active   = video.is_active;
      this.form.thumbnail = video.thumbnail;
      this.originalThumbnail = video.thumbnail;
      this.showModal = true;
    },
    submitForm() {
      const opts = {
        preserveScroll: true,
        onSuccess: () => { this.showModal = false; this.fetchVideos(); }
      };
      // The image is only sent when it changed, so an untouched one is left alone.
      this.form.transform(data => {
        const payload = { ...data };
        if (payload.thumbnail === this.originalThumbnail) delete payload.thumbnail;
        if (this.isEditing) payload._method = 'put';
        return payload;
      });
      if (this.isEditing) {
        this.form.post(`/admin/videos/${this.form.id}`, opts);
      } else {
        this.form.post('/admin/videos', opts);
      }
    },
    deleteVideo(id) {
      if (confirm('Delete this video?')) {
        router.delete(`/admin/videos/${id}`, {
          preserveScroll: true,
          onSuccess: () => this.fetchVideos()
        });
      }
    }
  }
}
</script>

<template>
  <Head title="Video Carousel" />

  <div class="mb-6 flex justify-between items-center">
    <div>
      <h1 class="text-2xl font-bold text-gray-800">Video Carousel</h1>
      <p class="text-gray-500 text-sm mt-1">Manage homepage YouTube video carousel</p>
    </div>
    <button @click="openCreateModal" class="bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2 transition">
      <Plus :size="18" /> Add Video
    </button>
  </div>

  <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-gray-50/50 border-b border-gray-100">
            <th class="pl-5 pr-1 py-4 w-10"><BulkCheck v-model="picked" :all="videos.map(r => r.id)" /></th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm w-16">Order</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm w-36">Thumbnail</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Title</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">YouTube URL</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Status</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="7" class="p-8 text-center text-gray-400">Loading...</td>
          </tr>
          <tr v-else-if="videos.length === 0">
            <td colspan="7" class="p-12 text-center text-gray-400">
              <Video :size="48" class="mx-auto text-gray-300 mb-2" />
              <p>No videos added yet.</p>
            </td>
          </tr>
          <tr v-else v-for="video in videos" :key="video.id" class="border-b border-gray-50 hover:bg-gray-50/50 transition">
            <td class="pl-5 pr-1 py-4" @click.stop><BulkCheck v-model="picked" :id="video.id" /></td>
            <td class="px-5 py-4 font-medium text-gray-800">{{ video.order }}</td>
            <td class="px-5 py-4">
              <div class="w-24 h-14 bg-gray-100 rounded-md overflow-hidden relative group">
                <img :src="video.thumbnail_url" class="w-full h-full object-cover" />
                <div class="absolute inset-0 bg-black/30 flex items-center justify-center opacity-0 group-hover:opacity-100 transition">
                  <Play :size="18" class="text-white" />
                </div>
              </div>
            </td>
            <td class="px-5 py-4 font-medium text-gray-800 max-w-xs">
              <div class="truncate">{{ video.title }}</div>
            </td>
            <td class="px-5 py-4 text-xs text-gray-500 max-w-xs">
              <a :href="video.youtube_url" target="_blank" class="truncate block hover:text-teal-600 transition">{{ video.youtube_url }}</a>
            </td>
            <td class="px-5 py-4">
              <span :class="video.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'" class="px-2.5 py-1 text-xs font-semibold rounded-full">
                {{ video.is_active ? 'Active' : 'Draft' }}
              </span>
            </td>
            <td class="px-5 py-4 text-right">
              <div class="flex items-center justify-end gap-2">
                <button @click="openEditModal(video)" class="p-1.5 text-teal-600 hover:bg-teal-50 rounded-lg transition" title="Edit">
                  <Edit2 :size="18" />
                </button>
                <button @click="deleteVideo(video.id)" class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg transition" title="Delete">
                  <Trash2 :size="18" />
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Modal -->
  <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden flex flex-col max-h-[90vh]">
      <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
        <h3 class="text-lg font-bold text-gray-800">{{ isEditing ? 'Edit Video' : 'Add Video' }}</h3>
        <button @click="showModal = false" class="text-gray-400 hover:text-gray-600 p-1 text-lg leading-none">✕</button>
      </div>

      <div class="p-6 overflow-y-auto space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Title <span class="text-red-500">*</span></label>
          <input v-model="form.title" type="text" placeholder="e.g. How to Order from China" class="w-full" required />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">YouTube URL <span class="text-red-500">*</span></label>
          <input v-model="form.youtube_url" type="url" placeholder="https://www.youtube.com/watch?v=..." class="w-full" required />
          <p class="text-xs text-gray-400 mt-1">Paste any YouTube URL — watch, share, or short links all work.</p>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Sort Order</label>
            <input v-model.number="form.order" type="number" min="0" class="w-full" />
          </div>
          <div class="flex items-end pb-1">
            <label class="flex items-center gap-2 cursor-pointer">
              <input v-model="form.is_active" type="checkbox" class="h-4 w-4 text-teal-600 rounded" />
              <span class="text-sm text-gray-700">Active</span>
            </label>
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Custom Thumbnail <span class="text-xs text-gray-400">(optional — auto-fetched from YouTube if blank)</span></label>
          <ImageInput v-model="form.thumbnail" title="Choose a video thumbnail" preview-class="h-24 w-40" />
          <p v-if="form.errors.thumbnail" class="text-red-500 text-xs mt-1">{{ form.errors.thumbnail }}</p>
        </div>
      </div>

      <div class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex justify-end gap-3">
        <button type="button" @click="showModal = false" class="px-4 py-2 text-gray-700 font-medium hover:bg-gray-200 rounded-lg transition">Cancel</button>
        <button type="button" @click="submitForm" :disabled="form.processing" class="px-6 py-2 bg-teal-600 text-white font-medium hover:bg-teal-700 rounded-lg shadow-sm transition disabled:opacity-50">
          {{ isEditing ? 'Update' : 'Add Video' }}
        </button>
      </div>
    </div>
  </div>

  <BulkBar v-model="picked" :rows="videos" url="/admin/videos/bulk" :actions="bulkActions" :csv="csvColumns" csv-name="videos" @done="fetchVideos" />
</template>
