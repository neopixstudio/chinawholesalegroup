<template>
  <div class="mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
      <div>
        <h1 class="text-2xl font-black text-gray-900 tracking-tight">{{ title }}</h1>
        <p class="text-gray-500 text-sm mt-0.5">{{ subtitle }}</p>
      </div>
      
      <div v-if="$slots.actions" class="flex items-center gap-2">
        <slot name="actions" />
      </div>
    </div>

    <!-- Tabs Navigation Bar -->
    <div class="border-b border-gray-200 bg-white rounded-t-xl px-4 pt-3 flex flex-wrap gap-2 shadow-xs">
      <Link
        v-for="tab in tabs"
        :key="tab.route"
        :href="tab.route"
        class="inline-flex items-center gap-2 px-4 py-3 text-sm font-semibold border-b-2 transition -mb-px"
        :class="isTabActive(tab.route)
          ? 'border-teal-600 text-teal-600 font-bold bg-teal-50/50 rounded-t-lg'
          : 'border-transparent text-gray-500 hover:text-gray-900 hover:border-gray-300'"
      >
        <component :is="tab.icon" :size="16" :class="isTabActive(tab.route) ? 'text-teal-600' : 'text-gray-400'" />
        <span>{{ tab.name }}</span>
        
        <span 
          v-if="counts && counts[tab.countKey] !== undefined"
          class="ml-1 text-xs px-2 py-0.5 rounded-full font-bold"
          :class="isTabActive(tab.route) ? 'bg-teal-100 text-teal-800' : 'bg-gray-100 text-gray-600'"
        >
          {{ counts[tab.countKey] }}
        </span>
      </Link>
    </div>
  </div>
</template>

<script>
import { Link } from '@inertiajs/vue3';
import { ListFilter, Truck, RotateCcw, AlertCircle } from '@lucide/vue';

export default {
  name: 'OrderTabs',
  components: { Link, ListFilter, Truck, RotateCcw, AlertCircle },
  props: {
    title: {
      type: String,
      default: 'Order Management'
    },
    subtitle: {
      type: String,
      default: 'Review, track, manage returns and resolve incomplete customer orders.'
    },
    counts: {
      type: Object,
      default: () => ({})
    }
  },
  data() {
    return {
      tabs: [
        { name: 'Order List', route: '/admin/orders', icon: 'ListFilter', countKey: 'total' },
        { name: 'Order Tracking', route: '/admin/orders/tracking', icon: 'Truck', countKey: 'tracking' },
        { name: 'Order Returns', route: '/admin/orders/returns', icon: 'RotateCcw', countKey: 'returns' },
        { name: 'Incomplete Orders', route: '/admin/orders/incomplete', icon: 'AlertCircle', countKey: 'incomplete' },
      ]
    };
  },
  methods: {
    isTabActive(route) {
      if (route === '/admin/orders') {
        return this.$page.url === '/admin/orders' || this.$page.url.startsWith('/admin/orders?');
      }
      return this.$page.url.startsWith(route);
    }
  }
}
</script>

