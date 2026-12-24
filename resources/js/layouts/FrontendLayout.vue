<template>
  <div class="min-h-screen bg-gray-50 font-sans flex flex-col relative pb-20 md:pb-0">
    <TopNavbar @toggle-sidebar="isSidebarOpen = !isSidebarOpen" />
    
    <div class="flex flex-1">
      <SidebarMenu :isOpen="isSidebarOpen" @close="isSidebarOpen = false" />
      
      <main class="flex-1 w-full overflow-x-hidden flex flex-col">
        <slot />
      </main>
    </div>
    
    <MobileBottomNav />
  </div>
</template>

<script>
import TopNavbar from '@/components/home/TopNavbar.vue';
import SidebarMenu from '@/components/home/SidebarMenu.vue';
import MobileBottomNav from '@/components/home/MobileBottomNav.vue';

export default {
  name: 'FrontendLayout',
  components: {
    TopNavbar,
    SidebarMenu,
    MobileBottomNav
  },
  data() {
    return {
      isSidebarOpen: false
    }
  }
}
</script>
