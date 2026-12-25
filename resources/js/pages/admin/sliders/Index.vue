<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { Trash2, Edit2, Plus, Image as ImageIcon } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';
import ImageInput from '@/components/admin/media/ImageInput.vue';

export default {
  layout: AdminLayout,
  components: {
    BulkBar, BulkCheck, Head,
    Trash2,
    Edit2,
    Plus,
    ImageIcon,
    ImageInput
  },
  data() {
    return {
      picked: [],
      sliders: [],
      isLoading: true,
      isEditing: false,
      showModal: false,
      form: useForm({
        id: null,
        title: '',
        subtitle: '',
        link_text: 'Shop Now',
        link_url: '/products',
        order: 0,
        is_active: true,
        image: null
      }),
      originalImage: null
    };
  },
  computed: {
    bulkActions() {
      return [
        { name: 'activate', label: 'Activate' },
        { name: 'deactivate', label: 'Deactivate' },
        { name: 'delete', label: 'Delete', danger: true, confirm: 'Delete the selected sliders? This cannot be undone.' },
      ];
    },
    csvColumns() {
      return {
        'Order': r => r.order,
        'Title': r => r.title,
        'Subtitle': r => r.subtitle,
        'Link': r => r.link_url,
        'Active': r => (r.is_active ? 'Yes' : 'No'),
      };
    },
  },
  mounted() {
    this.fetchSliders();
  },
  methods: {
    async fetchSliders() {
      this.isLoading = true;
      try {
        const response = await axios.get('/admin/sliders', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        this.sliders = response.data.sliders;
      } catch (error) {
        console.error("Failed to fetch sliders", error);
      } finally {
        this.isLoading = false;
      }
    },
    openCreateModal() {
      this.isEditing = false;
      this.form.reset();
      this.originalImage = null;
      this.showModal = true;
    },
    openEditModal(slider) {
      this.isEditing = true;
      this.form.id = slider.id;
      this.form.title = slider.title;
      this.form.subtitle = slider.subtitle;
      this.form.link_text = slider.link_text;
      this.form.link_url = slider.link_url;
      this.form.order = slider.order;
      this.form.is_active = slider.is_active;
      this.form.image = slider.image;
      this.originalImage = slider.image;
      this.showModal = true;
    },
    submitForm() {
      // The image is only sent when it changed, so an untouched one is left alone.
      this.form.transform(data => {
        const payload = { ...data };
        if (payload.image === this.originalImage) delete payload.image;
        if (this.isEditing) payload._method = 'put';
        return payload;
      });
      if (this.isEditing) {
        this.form.post(`/admin/sliders/${this.form.id}`, {
          preserveScroll: true,
          onSuccess: () => {
            this.showModal = false;
            this.fetchSliders();
          }
        });
      } else {
        this.form.post('/admin/sliders', {
          preserveScroll: true,
          onSuccess: () => {
            this.showModal = false;
            this.fetchSliders();
          }
        });
      }
    },
    deleteSlider(id) {
      if (confirm('Are you sure you want to delete this slider?')) {
        router.delete(`/admin/sliders/${id}`, {
          preserveScroll: true,
          onSuccess: () => this.fetchSliders()
        });
      }
    }
  }
}
</script>

<template>
  <Head title="Manage Sliders" />

  <div class="mb-6 flex justify-between items-center">
    <div>
      <h1 class="text-2xl font-bold text-gray-800">Hero Sliders</h1>
      <p class="text-gray-500 text-sm mt-1">Manage homepage banner sliders</p>
    </div>
    <button @click="openCreateModal" class="bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2 transition">
      <Plus :size="18" />
      <span>Add Slider</span>
    </button>
  </div>

  <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-gray-50/50 border-b border-gray-100">
            <th class="pl-5 pr-1 py-4 w-10"><BulkCheck v-model="picked" :all="sliders.map(r => r.id)" /></th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm w-20">Order</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm w-32">Image</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Title</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Status</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="6" class="p-8 text-center text-gray-400">Loading sliders...</td>
          </tr>
          <tr v-else-if="sliders.length === 0">
            <td colspan="6" class="p-8 text-center text-gray-400">
              <ImageIcon :size="48" class="mx-auto text-gray-300 mb-2" />
              <p>No sliders added yet.</p>
            </td>
          </tr>
          <tr v-else v-for="slider in sliders" :key="slider.id" class="border-b border-gray-50 hover:bg-gray-50/50 transition">
            <td class="pl-5 pr-1 py-4" @click.stop><BulkCheck v-model="picked" :id="slider.id" /></td>
            <td class="px-5 py-4 font-medium text-gray-800">{{ slider.order }}</td>
            <td class="px-5 py-4">
              <div class="w-20 h-12 bg-gray-100 rounded-md overflow-hidden relative">
                <img :src="slider.image_url" class="w-full h-full object-cover" />
              </div>
            </td>
            <td class="px-5 py-4">
              <div class="font-medium text-gray-800">{{ slider.title }}</div>
              <div class="text-xs text-gray-500 line-clamp-1">{{ slider.subtitle }}</div>
            </td>
            <td class="px-5 py-4">
              <span :class="slider.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'" class="px-2.5 py-1 text-xs font-semibold rounded-full">
                {{ slider.is_active ? 'Active' : 'Draft' }}
              </span>
            </td>
            <td class="px-5 py-4 text-right">
              <div class="flex items-center justify-end gap-2">
                <button @click="openEditModal(slider)" class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Edit">
                  <Edit2 :size="18" />
                </button>
                <button @click="deleteSlider(slider.id)" class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg transition" title="Delete">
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
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl overflow-hidden flex flex-col max-h-[90vh]">
      <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
        <h3 class="text-lg font-bold text-gray-800">{{ isEditing ? 'Edit Slider' : 'Add New Slider' }}</h3>
        <button @click="showModal = false" class="text-gray-400 hover:text-gray-600 p-1">✕</button>
      </div>
      
      <div class="p-6 overflow-y-auto">
        <form @submit.prevent="submitForm" class="space-y-4">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Title <span class="text-red-500">*</span></label>
              <input v-model="form.title" type="text" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-teal-500 focus:ring-teal-500" required>
            </div>
            
            <div class="col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Subtitle</label>
              <input v-model="form.subtitle" type="text" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-teal-500 focus:ring-teal-500">
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Link Text</label>
              <input v-model="form.link_text" type="text" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-teal-500 focus:ring-teal-500">
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Link URL</label>
              <input v-model="form.link_url" type="text" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-teal-500 focus:ring-teal-500">
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Sort Order</label>
              <input v-model="form.order" type="number" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-teal-500 focus:ring-teal-500">
            </div>

            <div class="flex items-center pt-6">
              <input v-model="form.is_active" type="checkbox" id="is_active" class="h-4 w-4 text-teal-600 focus:ring-teal-500 border-gray-300 rounded">
              <label for="is_active" class="ml-2 block text-sm text-gray-700">Active Slider</label>
            </div>
            
            <div class="col-span-2 mt-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Banner Image</label>
              <ImageInput v-model="form.image" title="Choose a banner image" preview-class="h-28 w-48" />
              <p v-if="form.errors.image" class="text-red-500 text-xs mt-1">{{ form.errors.image }}</p>
            </div>
          </div>
        </form>
      </div>

      <div class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex justify-end gap-3">
        <button type="button" @click="showModal = false" class="px-4 py-2 text-gray-700 font-medium hover:bg-gray-200 rounded-lg transition">Cancel</button>
        <button type="button" @click="submitForm" :disabled="form.processing" class="px-6 py-2 bg-teal-600 text-white font-medium hover:bg-teal-700 rounded-lg shadow-sm transition disabled:opacity-50">
          {{ isEditing ? 'Update' : 'Create' }}
        </button>
      </div>
    </div>
  </div>

  <BulkBar v-model="picked" :rows="sliders" url="/admin/sliders/bulk" :actions="bulkActions" :csv="csvColumns" csv-name="sliders" @done="fetchSliders" />
</template>
