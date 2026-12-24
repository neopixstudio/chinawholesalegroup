<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';

export default {
  layout: AdminLayout,
  components: { Head, Download },
  props: {
    counts: Object,
  },
};
</script>

<template>
  <Head title="Location Exporter" />

  <div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Location Exporter</h1>
    <p class="text-gray-500 text-sm mt-1">Download every location as a CSV file. The file uses the same format as the Location Importer, so you can edit it and import it again.</p>
  </div>

  <div class="max-w-2xl bg-white rounded-xl shadow-sm border border-gray-100 p-6">
    <div class="grid grid-cols-3 gap-4 mb-6">
      <div v-for="(count, label) in counts" :key="label" class="rounded-lg bg-gray-50 p-4">
        <div class="text-xs font-medium text-gray-500 capitalize">{{ label }}</div>
        <div class="mt-1 text-2xl font-bold text-gray-900 tabular-nums">{{ count.toLocaleString() }}</div>
      </div>
    </div>

    <a v-if="counts.countries" href="/admin/locations/export/download" class="inline-flex px-5 py-2 bg-teal-600 text-white font-medium hover:bg-teal-700 rounded-lg shadow-sm transition items-center gap-2">
      <Download :size="17" /> Download CSV
    </a>
    <p v-else class="text-sm text-gray-500">There are no locations to export yet.</p>
  </div>
</template>
