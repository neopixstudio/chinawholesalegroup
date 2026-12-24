<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Upload, Download } from '@lucide/vue';
import axios from 'axios';

export default {
  layout: AdminLayout,
  components: { Head, Link, Upload, Download },
  data() {
    return { file: null, importing: false, result: null, error: null };
  },
  methods: {
    async submit() {
      if (!this.file) return;
      this.importing = true;
      this.result = null;
      this.error = null;
      const body = new FormData();
      body.append('file', this.file);
      try {
        const res = await axios.post('/admin/locations/import', body);
        this.result = res.data;
      } catch (e) {
        this.error = e.response?.data?.errors?.file?.[0] || e.response?.data?.message || 'The import failed.';
      } finally {
        this.importing = false;
      }
    },
  },
};
</script>

<template>
  <Head title="Location Importer" />

  <div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Location Importer</h1>
    <p class="text-gray-500 text-sm mt-1">Add countries, states and cities in bulk from a CSV file. Existing locations are kept; only new ones are added.</p>
  </div>

  <div class="max-w-2xl space-y-6">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
      <h2 class="font-semibold text-gray-800 mb-2">File format</h2>
      <p class="text-sm text-gray-600 mb-3">A header row followed by one location per row. <code class="text-xs bg-gray-100 px-1 rounded">state</code> and <code class="text-xs bg-gray-100 px-1 rounded">city</code> can be left blank to add just a country or state.</p>
      <pre class="text-xs bg-gray-50 border border-gray-100 rounded-lg p-3 text-gray-700 overflow-x-auto">country,country_code,state,city
Bangladesh,BD,Dhaka,Dhaka
Bangladesh,BD,Dhaka,Gazipur
Bangladesh,BD,Chattogram,</pre>
      <a href="/admin/locations/import/template" class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-teal-600 hover:text-teal-700"><Download :size="16" /> Download template</a>
    </div>

    <form @submit.prevent="submit" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
      <label class="block text-sm font-medium text-gray-700 mb-2">CSV file</label>
      <input type="file" accept=".csv,text/csv" @change="file = $event.target.files[0] || null"
        class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100" />
      <p v-if="error" class="mt-2 text-sm text-red-500">{{ error }}</p>
      <button type="submit" :disabled="!file || importing" class="mt-4 px-5 py-2 bg-teal-600 text-white font-medium hover:bg-teal-700 rounded-lg shadow-sm transition disabled:opacity-50 flex items-center gap-2">
        <Upload :size="17" /> {{ importing ? 'Importing…' : 'Import' }}
      </button>
    </form>

    <div v-if="result" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
      <p class="font-medium text-gray-900">{{ result.message }}</p>
      <p v-if="result.skipped" class="mt-1 text-sm text-amber-600">{{ result.skipped }} rows were skipped:</p>
      <ul v-if="result.errors.length" class="mt-1 list-disc pl-5 text-sm text-gray-600">
        <li v-for="err in result.errors" :key="err">{{ err }}</li>
      </ul>
      <Link href="/admin/locations/countries" class="mt-3 inline-block text-sm font-medium text-teal-600 hover:text-teal-700">View countries →</Link>
    </div>
  </div>
</template>
