<script>
import { Head, useForm, router } from '@inertiajs/vue3';
import { Trash2, FolderTree, FileSymlink, Layers, GripVertical } from '@lucide/vue';
import IconPicker from '@/components/admin/IconPicker.vue';
import * as LucideIcons from '@lucide/vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import axios from 'axios';

export default {
  layout: AdminLayout,
  components: {
    Head,
    IconPicker,
    Layers, FolderTree, FileSymlink, Trash2, GripVertical
  },
  data() {
    return {
      LucideIcons,
      categories: [],
      isLoading: true,
      draggedItem: null,
      dragOverTarget: null,
      categoryForm: useForm({
        name: '',
        icon: 'Layers'
      }),
      subCategoryForm: useForm({
        category_id: '',
        name: ''
      })
    };
  },
  mounted() {
    this.fetchCategories();
  },
  methods: {
    async fetchCategories() {
      this.isLoading = true;
      try {
        const response = await axios.get('/admin/categories', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        this.categories = response.data.categories;
      } catch (error) {
        console.error("Failed to fetch categories:", error);
      } finally {
        this.isLoading = false;
      }
    },
    handleDragStart(event, categoryId, index, sub) {
      this.draggedItem = { categoryId, index, id: sub.id };
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', JSON.stringify({ categoryId, index, id: sub.id }));
    },
    handleDragOver(event, categoryId, index) {
      if (!this.draggedItem || this.draggedItem.categoryId !== categoryId) return;
      event.preventDefault();
      event.dataTransfer.dropEffect = 'move';
      this.dragOverTarget = { categoryId, index };
    },
    async handleDrop(event, category, targetIndex) {
      event.preventDefault();
      if (!this.draggedItem || this.draggedItem.categoryId !== category.id) {
        this.handleDragEnd();
        return;
      }

      const sourceIndex = this.draggedItem.index;
      if (sourceIndex === targetIndex) {
        this.handleDragEnd();
        return;
      }

      // Reorder items locally for immediate visual update
      const [movedItem] = category.sub_categories.splice(sourceIndex, 1);
      category.sub_categories.splice(targetIndex, 0, movedItem);

      this.handleDragEnd();

      // Background ordering adjustment
      try {
        const orderedIds = category.sub_categories.map(sub => sub.id);
        await axios.post('/admin/sub-categories/reorder', {
          ordered_ids: orderedIds
        }, {
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
      } catch (error) {
        console.error('Failed to update subcategory order in background:', error);
        this.fetchCategories();
      }
    },
    handleDragEnd() {
      this.draggedItem = null;
      this.dragOverTarget = null;
    },
    submitCategory() {
      this.categoryForm.post('/admin/categories', {
        preserveScroll: true,
        onSuccess: () => {
          this.categoryForm.reset();
          this.fetchCategories();
        },
      });
    },
    deleteCategory(id) {
      if (confirm('Are you sure you want to delete this category? All its subcategories will be deleted too.')) {
        router.delete(`/admin/categories/${id}`, {
          preserveScroll: true,
          onSuccess: () => this.fetchCategories(),
          onError: (errors) => alert(errors.category || 'This category could not be deleted.')
        });
      }
    },
    submitSubCategory() {
      this.subCategoryForm.post('/admin/sub-categories', {
        preserveScroll: true,
        onSuccess: () => {
          this.subCategoryForm.reset('name');
          this.fetchCategories();
        },
      });
    },
    deleteSubCategory(id) {
      if (confirm('Are you sure you want to delete this subcategory?')) {
        router.delete(`/admin/sub-categories/${id}`, {
          preserveScroll: true,
          onSuccess: () => this.fetchCategories()
        });
      }
    }
  }
}
</script>

<template>
  <Head title="Categories | Admin Portal" />

  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Manage Categories</h1>
        <p class="text-gray-500 text-sm mt-1">Create and organize product categories and subcategories.</p>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      
      <!-- Forms Column -->
      <div class="lg:col-span-1 space-y-6">
        
        <!-- Create Category Form -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
          <div class="flex items-center gap-2 mb-4 text-teal-700">
            <Layers :size="20" />
            <h2 class="text-lg font-bold text-gray-800">Add Category</h2>
          </div>
          
          <form @submit.prevent="submitCategory">
            <div class="mb-4">
              <label class="block text-sm font-semibold text-gray-700 mb-1">Category Name</label>
              <input 
                type="text" 
                v-model="categoryForm.name" 
                class="w-full rounded-md border-gray-200 focus:border-teal-500 focus:ring focus:ring-teal-200 focus:ring-opacity-50 text-sm"
                placeholder="e.g. Bags, Electronics"
                required
              />
              <div v-if="categoryForm.errors.name" class="text-red-500 text-xs mt-1">{{ categoryForm.errors.name }}</div>
            </div>

            <div class="mb-5">
              <label class="block text-sm font-semibold text-gray-700 mb-1">Select Icon</label>
              <IconPicker v-model="categoryForm.icon" />
              <div v-if="categoryForm.errors.icon" class="text-red-500 text-xs mt-1">{{ categoryForm.errors.icon }}</div>
            </div>

            <button 
              type="submit" 
              :disabled="categoryForm.processing"
              class="w-full bg-gray-900 hover:bg-black text-white font-medium py-2 px-4 rounded-md transition shadow-sm"
            >
              Save Category
            </button>
          </form>
        </div>

        <!-- Create Subcategory Form -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
          <div class="flex items-center gap-2 mb-4 text-orange-600">
            <FolderTree :size="20" />
            <h2 class="text-lg font-bold text-gray-800">Add Subcategory</h2>
          </div>
          
          <form @submit.prevent="submitSubCategory">
            <div class="mb-4">
              <label class="block text-sm font-semibold text-gray-700 mb-1">Parent Category</label>
              <select 
                v-model="subCategoryForm.category_id"
                class="w-full rounded-md border-gray-200 focus:border-orange-500 focus:ring focus:ring-orange-200 focus:ring-opacity-50 text-sm"
                required
              >
                <option value="" disabled>Select a parent category</option>
                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                  {{ cat.name }}
                </option>
              </select>
              <div v-if="subCategoryForm.errors.category_id" class="text-red-500 text-xs mt-1">{{ subCategoryForm.errors.category_id }}</div>
            </div>

            <div class="mb-5">
              <label class="block text-sm font-semibold text-gray-700 mb-1">Subcategory Name</label>
              <input 
                type="text" 
                v-model="subCategoryForm.name" 
                class="w-full rounded-md border-gray-200 focus:border-orange-500 focus:ring focus:ring-orange-200 focus:ring-opacity-50 text-sm"
                placeholder="e.g. Hand Bag, Smartphone"
                required
              />
              <div v-if="subCategoryForm.errors.name" class="text-red-500 text-xs mt-1">{{ subCategoryForm.errors.name }}</div>
            </div>

            <button 
              type="submit" 
              :disabled="subCategoryForm.processing"
              class="w-full bg-gray-900 hover:bg-black text-white font-medium py-2 px-4 rounded-md transition shadow-sm"
            >
              Save Subcategory
            </button>
          </form>
        </div>

      </div>

      <!-- List Column -->
      <div class="lg:col-span-2">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
          <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
            <div>
              <h3 class="font-bold text-gray-800">Category Structure</h3>
              <p class="text-xs text-gray-500 mt-0.5">Drag subcategories to reorder; saves automatically in background</p>
            </div>
            <span v-if="!isLoading" class="text-xs bg-gray-200 text-gray-700 px-2 py-1 rounded-full font-medium">
              {{ categories.length }} Categories
            </span>
          </div>
          
          <div v-if="isLoading" class="p-10 text-center">
            <div class="animate-pulse space-y-4">
              <div class="h-16 bg-gray-100 rounded-lg w-full"></div>
              <div class="h-16 bg-gray-100 rounded-lg w-full"></div>
              <div class="h-16 bg-gray-100 rounded-lg w-full"></div>
            </div>
          </div>
          <div v-else-if="categories.length === 0" class="p-10 text-center text-gray-500">
            <FolderTree :size="48" class="mx-auto text-gray-300 mb-3" />
            <p>No categories created yet.</p>
          </div>
          
          <div v-else class="divide-y divide-gray-100">
            <div v-for="cat in categories" :key="cat.id" class="p-5 hover:bg-gray-50/50 transition">
              
              <!-- Main Category Row -->
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                  <div class="w-10 h-10 rounded-lg bg-teal-100 text-teal-700 flex items-center justify-center border border-teal-200">
                    <!-- Dynamic Lucide Icon -->
                    <template v-if="cat.icon && LucideIcons[cat.icon]">
                      <component :is="LucideIcons[cat.icon]" :size="20" />
                    </template>
                    <Layers v-else :size="20" />
                  </div>
                  <div>
                    <h4 class="font-bold text-gray-800 text-lg">{{ cat.name }}</h4>
                    <p class="text-xs text-gray-500 mt-0.5">{{ cat.sub_categories.length }} subcategories</p>
                  </div>
                </div>
                
                <button 
                  @click="deleteCategory(cat.id)"
                  class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition"
                  title="Delete Category"
                >
                  <Trash2 :size="18" />
                </button>
              </div>
              
              <!-- Subcategories List -->
              <div v-if="cat.sub_categories.length > 0" class="mt-4 pl-12">
                <div class="bg-gray-50 border border-gray-100 rounded-lg overflow-hidden">
                  <div 
                    v-for="(sub, index) in cat.sub_categories" 
                    :key="sub.id"
                    draggable="true"
                    @dragstart="handleDragStart($event, cat.id, index, sub)"
                    @dragover.prevent="handleDragOver($event, cat.id, index)"
                    @drop="handleDrop($event, cat, index)"
                    @dragend="handleDragEnd"
                    class="group flex items-center justify-between px-4 py-3 bg-white transition duration-150 cursor-grab active:cursor-grabbing select-none"
                    :class="[
                      index !== cat.sub_categories.length - 1 ? 'border-b border-gray-100' : '',
                      draggedItem?.id === sub.id ? 'opacity-40 bg-teal-50/60 ring-1 ring-teal-400' : 'hover:bg-gray-50/80',
                      dragOverTarget?.categoryId === cat.id && dragOverTarget?.index === index && draggedItem?.id !== sub.id
                        ? 'border-t-2 border-t-teal-500 bg-teal-50/50'
                        : ''
                    ]"
                  >
                    <div class="flex items-center gap-2.5 text-gray-700 text-sm font-medium">
                      <div class="text-gray-400 group-hover:text-teal-600 transition-colors p-0.5" title="Drag to reorder">
                        <GripVertical :size="16" />
                      </div>
                      <FileSymlink :size="16" class="text-gray-400" />
                      <span>{{ sub.name }}</span>
                    </div>
                    <button 
                      @click.stop="deleteSubCategory(sub.id)"
                      class="text-gray-400 hover:text-red-500 transition p-1 rounded hover:bg-red-50"
                      title="Delete Subcategory"
                    >
                      <Trash2 :size="16" />
                    </button>
                  </div>
                </div>
              </div>
              
            </div>
          </div>

        </div>
      </div>

    </div>
  </div>
</template>

