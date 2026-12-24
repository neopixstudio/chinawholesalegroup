<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Save } from '@lucide/vue';
import axios from 'axios';

const FIELDS = [
  { key: 'marketplace_seller_commission', label: 'Seller commission (%)', help: 'What the marketplace keeps from each seller sale. A seller can have their own rate under Vendors.', step: '0.01', min: 0, max: 100 },
  { key: 'marketplace_affiliate_commission', label: 'Affiliate commission (%)', help: 'Paid on referred orders, after discounts, before delivery and VAT. An affiliate can have their own rate.', step: '0.01', min: 0, max: 100 },
  { key: 'marketplace_hold_days', label: 'Hold period (days)', help: 'How long after delivery earnings stay on hold, to allow for returns.', step: '1', min: 0, max: 90 },
  { key: 'marketplace_min_payout', label: 'Minimum withdrawal (৳)', help: 'The smallest amount a seller or affiliate can ask to be paid.', step: '0.01', min: 0 },
  { key: 'marketplace_cookie_days', label: 'Referral cookie (days)', help: 'How long after clicking a link an order still counts for the affiliate.', step: '1', min: 1, max: 365 },
];

export default {
  layout: AdminLayout,
  components: { Head, Save },
  props: { settings: Object },
  data() {
    return { fields: FIELDS, form: { ...this.settings }, saving: false, errors: {}, message: null };
  },
  methods: {
    async save() {
      this.saving = true;
      this.errors = {};
      try {
        const res = await axios.post('/admin/marketplace/settings', this.form);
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
  <Head title="Marketplace Settings" />

  <div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Marketplace Settings</h1>
    <p class="text-gray-500 text-sm mt-1">Commissions and payouts for sellers and affiliates. Changes apply to new orders; existing earnings keep the rate they were made with.</p>
  </div>

  <form @submit.prevent="save" class="max-w-2xl bg-white rounded-xl shadow-sm border border-gray-100">
    <div class="p-6 grid sm:grid-cols-2 gap-5">
      <div v-for="field in fields" :key="field.key">
        <label class="block text-sm font-medium text-gray-700 mb-1">{{ field.label }}</label>
        <input v-model="form[field.key]" type="number" :step="field.step" :min="field.min" :max="field.max" class="w-full h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500" required />
        <p class="mt-1 text-xs text-gray-400">{{ field.help }}</p>
        <p v-if="errors[field.key]" class="mt-1 text-xs text-red-500">{{ errors[field.key][0] }}</p>
      </div>
    </div>

    <div class="px-6 py-4 bg-gray-50 flex items-center justify-end gap-4 rounded-b-xl border-t border-gray-100">
      <span v-if="message" class="text-sm text-teal-600">{{ message }}</span>
      <button type="submit" :disabled="saving" class="px-5 py-2 bg-teal-600 text-white font-medium hover:bg-teal-700 rounded-lg shadow-sm transition disabled:opacity-50 flex items-center gap-2">
        <Save :size="17" /> {{ saving ? 'Saving…' : 'Save settings' }}
      </button>
    </div>
  </form>
</template>
