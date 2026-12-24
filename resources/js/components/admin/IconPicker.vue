<template>

  <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
    <div class="mb-3 flex items-center justify-between">
      <span class="text-sm font-semibold text-gray-700">Select an Icon</span>
      <span v-if="modelValue" class="text-xs px-2 py-1 bg-teal-100 text-teal-700 rounded-full font-medium">
        Selected: {{ modelValue }}
      </span>
      <span v-else class="text-xs px-2 py-1 bg-gray-200 text-gray-600 rounded-full font-medium">
        None Selected
      </span>
    </div>
    
    <div class="grid grid-cols-7 gap-2">
      <button 
        v-for="icon in availableIcons" 
        :key="icon"
        type="button"
        @click="selectIcon(icon)"
        class="flex items-center justify-center p-3 rounded-lg border transition hover:bg-white hover:shadow-sm"
        :class="modelValue === icon ? 'border-teal-500 bg-teal-50 text-teal-600 shadow-sm ring-1 ring-teal-500' : 'border-gray-200 bg-transparent text-gray-500'"
        :title="icon"
      >
        <component :is="LucideIcons[icon]" :size="20" />
      </button>
    </div>
  </div>

</template>

<script>
import { ref } from 'vue';
import * as LucideIcons from '@lucide/vue';


export default {
  name: 'IconPicker',
  props: {
    modelValue: {
      type: String,
      default: ''
    }
  },
  emits: ['update:modelValue'],
  data() {
    return {
      LucideIcons,
      // A robust set of icons suitable for e-commerce categories
      availableIcons: [
        'Briefcase', 'Gem', 'Activity', 'Sparkles', 'Shirt', 
        'Accessibility', 'Glasses', 'Baby', 'Watch', 'Smartphone', 
        'ShoppingBag', 'Laptop', 'Headphones', 'Camera', 'Car', 
        'Home', 'Sofa', 'Scissors', 'Utensils', 'Book', 'Gift'
      ]
    };
  },
  methods: {
    selectIcon(iconName) {
      this.$emit('update:modelValue', iconName);
    }
  }
}
</script>
