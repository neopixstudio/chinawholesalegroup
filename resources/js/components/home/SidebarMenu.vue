<script>
import { Link } from '@inertiajs/vue3';
import { ChevronRight, Layers } from '@lucide/vue';
import * as LucideIcons from '@lucide/vue';

export default {
  components: {
    Link, 
    ChevronRight,
    Layers
  },
  props: {
    isOpen: {
      type: Boolean,
      default: false
    }
  },
  emits: ['close'],
  data() {
    return {
      activeCategory: null
    }
  },
  computed: {
    categories() {
      return this.$page.props.globalCategories || [];
    }
  },
  methods: {
    getIcon(name) {
      return LucideIcons[name] || null;
    },
    toggleCategory(id) {
      if (this.activeCategory === id) {
        this.activeCategory = null;
      } else {
        this.activeCategory = id;
      }
    }
  }
}
</script>

<template>
  <div>
    <!-- Mobile Overlay -->
    <div 
      v-if="isOpen" 
      @click="$emit('close')"
      class="fixed inset-0 bg-black/50 z-[55] md:hidden backdrop-blur-sm"
    ></div>
    
    <div 
      class="w-64 bg-white shadow-lg md:shadow-sm h-[100dvh] md:h-[calc(100vh-68px)] fixed md:sticky top-0 md:top-[68px] overflow-y-auto pb-10 z-[60] md:z-0 transition-transform duration-300 md:translate-x-0"
      :class="isOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
    >
      <div class="p-4 md:hidden border-b border-gray-100 flex items-center justify-between">
        <span class="font-bold text-gray-800">Categories</span>
        <button @click="$emit('close')" class="text-gray-500 hover:text-red-500 p-1">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
      </div>
      <ul class="flex-1">
      <li v-if="categories.length === 0" class="px-4 py-6 text-center text-gray-400 text-sm">
        No categories available.
      </li>
      <li v-for="cat in categories" :key="cat.id">
        <!-- Main Category -->
        <div 
          @click="toggleCategory(cat.id)"
          class="flex items-center justify-between px-4 py-3 text-sm transition cursor-pointer"
          :class="activeCategory === cat.id ? 'text-teal-600 bg-teal-50/30' : 'text-gray-800 hover:bg-gray-50'"
        >
          <Link :href="`/category/${cat.slug}`" class="flex items-center gap-3 font-semibold flex-1" @click.stop>
            <component 
              v-if="cat.icon && getIcon(cat.icon)" 
              :is="getIcon(cat.icon)" 
              :size="20" 
              :class="activeCategory === cat.id ? 'text-teal-600' : 'text-teal-700'" 
            />
            <Layers 
              v-else 
              :size="20" 
              :class="activeCategory === cat.id ? 'text-teal-600' : 'text-teal-700'" 
            />
            <span>{{ cat.name }}</span>
          </Link>
          <ChevronRight 
            v-if="cat.sub_categories && cat.sub_categories.length" 
            :size="16" 
            class="text-gray-400 transition-transform duration-200"
            :class="activeCategory === cat.id ? 'rotate-90 text-teal-600' : ''"
          />
        </div>
        
        <!-- Subcategories -->
        <ul v-if="cat.sub_categories && activeCategory === cat.id" class="bg-white pb-2">
          <li v-for="sub in cat.sub_categories" :key="sub.id">
            <Link 
              :href="`/category/${cat.slug}?sub=${sub.id}`" 
              class="block px-4 py-2.5 pl-[46px] text-sm text-gray-800 font-medium hover:text-teal-600 transition"
            >
              {{ sub.name }}
            </Link>
          </li>
        </ul>
      </li>
    </ul>
  </div>
  </div>
</template>
