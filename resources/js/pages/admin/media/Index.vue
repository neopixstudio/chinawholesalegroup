<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';
import MediaLibrary from '@/components/admin/media/MediaLibrary.vue';

export default {
  layout: AdminLayout,
  components: { Head, MediaLibrary },
  computed: {
    canDelete() {
      const admin = this.$page.props.auth?.admin;
      if (!admin) return false;
      const perms = admin.permissions || [];
      return ['admin', 'superadmin'].includes(admin.role) || perms.includes('*') || perms.includes('content');
    },
  },
};
</script>

<template>
  <Head title="Media Library" />
  <div class="flex flex-col h-[calc(100vh-68px-4rem)]">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Media Library</h1>
      <p class="text-sm text-gray-500">Every image uploaded in the admin lives here and can be reused in any image field.</p>
    </div>
    <div class="flex-1 min-h-0 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
      <MediaLibrary :selectable="false" :deletable="canDelete" />
    </div>
  </div>
</template>
