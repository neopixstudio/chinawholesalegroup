<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Save } from '@lucide/vue';
import axios from 'axios';

const BOOLEANS = ['wholesale_enabled', 'wholesale_require_approval', 'wholesale_hide_prices_for_guests'];

export default {
  layout: AdminLayout,
  components: { Head, Save },
  props: {
    settings: Object,
    groups: Array,
  },
  data() {
    const form = { ...this.settings };
    BOOLEANS.forEach(key => { form[key] = form[key] === '1' || form[key] === 1 || form[key] === true; });
    form.wholesale_default_group_id = form.wholesale_default_group_id ? Number(form.wholesale_default_group_id) : '';
    return { form, saving: false, errors: {}, message: null };
  },
  methods: {
    async save() {
      this.saving = true;
      this.errors = {};
      try {
        const res = await axios.post('/admin/wholesale/settings', { ...this.form, wholesale_default_group_id: this.form.wholesale_default_group_id || null });
        this.message = res.data.message;
        setTimeout(() => { this.message = null; }, 3000);
      } catch (e) {
        this.errors = e.response?.data?.errors || {};
      } finally {
        this.saving = false;
      }
    },
  },
};
</script>

<template>
  <Head title="Wholesale Settings" />

  <div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Wholesale Settings</h1>
    <p class="text-gray-500 text-sm mt-1">How wholesale buying works in your store</p>
  </div>

  <form @submit.prevent="save" class="max-w-2xl bg-white rounded-xl shadow-sm border border-gray-100 divide-y divide-gray-100">
    <div class="p-6 space-y-4">
      <label v-for="option in [
        { key: 'wholesale_enabled', label: 'Enable wholesale', help: 'Turn wholesale pricing and applications on or off.' },
        { key: 'wholesale_require_approval', label: 'Require approval', help: 'New wholesale applications must be approved before the customer gets wholesale prices.' },
        { key: 'wholesale_hide_prices_for_guests', label: 'Hide wholesale prices from guests', help: 'Only signed-in wholesale customers see wholesale prices.' },
      ]" :key="option.key" class="flex items-start gap-3 cursor-pointer">
        <input v-model="form[option.key]" type="checkbox" class="mt-0.5 h-4 w-4 text-teal-600 rounded" />
        <span>
          <span class="block text-sm font-medium text-gray-800">{{ option.label }}</span>
          <span class="block text-xs text-gray-500">{{ option.help }}</span>
        </span>
      </label>
    </div>

    <div class="p-6 grid sm:grid-cols-2 gap-4">
      <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Default customer group</label>
        <select v-model="form.wholesale_default_group_id" class="w-full h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white">
          <option value="">None</option>
          <option v-for="group in groups" :key="group.id" :value="group.id">{{ group.name }}</option>
        </select>
        <p class="mt-1 text-xs text-gray-400">Approved applicants join this group unless the application names another one.</p>
        <p v-if="errors.wholesale_default_group_id" class="mt-1 text-xs text-red-500">{{ errors.wholesale_default_group_id[0] }}</p>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Minimum order amount (৳)</label>
        <input v-model="form.wholesale_min_order_amount" type="number" min="0" step="0.01" class="w-full" />
        <p v-if="errors.wholesale_min_order_amount" class="mt-1 text-xs text-red-500">{{ errors.wholesale_min_order_amount[0] }}</p>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Minimum order quantity</label>
        <input v-model="form.wholesale_min_order_quantity" type="number" min="1" class="w-full" />
        <p v-if="errors.wholesale_min_order_quantity" class="mt-1 text-xs text-red-500">{{ errors.wholesale_min_order_quantity[0] }}</p>
      </div>
      <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Note shown on the application form</label>
        <textarea v-model="form.wholesale_application_note" rows="3" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm outline-none focus:border-teal-500"></textarea>
      </div>
    </div>

    <div class="px-6 py-4 bg-gray-50 flex items-center justify-end gap-4 rounded-b-xl">
      <span v-if="message" class="text-sm text-teal-600">{{ message }}</span>
      <button type="submit" :disabled="saving" class="px-5 py-2 bg-teal-600 text-white font-medium hover:bg-teal-700 rounded-lg shadow-sm transition disabled:opacity-50 flex items-center gap-2">
        <Save :size="17" /> {{ saving ? 'Saving…' : 'Save settings' }}
      </button>
    </div>
  </form>
</template>
