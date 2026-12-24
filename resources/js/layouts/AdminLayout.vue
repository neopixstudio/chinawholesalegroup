<template>

  <div class="min-h-screen bg-gray-50 font-sans flex flex-col">
    <AdminNavbar />
    
    <div class="flex flex-1">
      <AdminSidebar />
      
      <main class="flex-1 min-w-0 p-6 md:p-8">
        <slot />
      </main>
    </div>
  </div>

</template>

<script>
import AdminNavbar from '@/components/admin/AdminNavbar.vue';
import AdminSidebar from '@/components/admin/AdminSidebar.vue';

export default {
  name: 'AdminLayout',
  components: {
    AdminNavbar,
    AdminSidebar
  }
}
</script>
