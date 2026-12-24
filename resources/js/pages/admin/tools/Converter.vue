<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeftRight } from '@lucide/vue';

export default {
  layout: AdminLayout,
  components: { Head, Link, ArrowLeftRight },
  props: {
    currencies: Array,
    base: String,
  },
  data() {
    const priced = this.currencies.filter(c => c.rate);
    return { amount: 100, from: priced.find(c => c.code !== this.base)?.code ?? this.base, to: this.base };
  },
  computed: {
    byCode() {
      return Object.fromEntries(this.currencies.map(c => [c.code, c]));
    },
    result() {
      const from = this.byCode[this.from]?.rate;
      const to = this.byCode[this.to]?.rate;
      if (!from || !to) return null;
      return (Number(this.amount) || 0) * from / to;
    },
    unitRate() {
      const from = this.byCode[this.from]?.rate;
      const to = this.byCode[this.to]?.rate;
      return from && to ? from / to : null;
    },
  },
  methods: {
    swap() {
      [this.from, this.to] = [this.to, this.from];
    },
    format(value, code) {
      return `${this.byCode[code]?.symbol ?? ''}${Number(value).toLocaleString(undefined, { maximumFractionDigits: 4 })}`;
    },
  },
};
</script>

<template>
  <Head title="Currency Converter" />

  <div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Currency Converter</h1>
    <p class="text-gray-500 text-sm mt-1">Uses the latest rates from <Link href="/admin/settings/exchange-rates" class="text-teal-600 hover:underline">Exchange rates</Link>.</p>
  </div>

  <div class="max-w-xl bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
    <div>
      <label class="block text-sm font-medium text-gray-700 mb-1">Amount</label>
      <input v-model="amount" type="number" step="any" min="0" class="w-full text-lg" />
    </div>
    <div class="flex items-end gap-3">
      <div class="flex-1">
        <label class="block text-sm font-medium text-gray-700 mb-1">From</label>
        <select v-model="from" class="w-full h-10 px-3 rounded-lg border border-gray-200 text-sm bg-white">
          <option v-for="c in currencies" :key="c.code" :value="c.code" :disabled="!c.rate">{{ c.code }} — {{ c.name }}{{ c.rate ? '' : ' (no rate)' }}</option>
        </select>
      </div>
      <button type="button" @click="swap" class="h-10 w-10 rounded-lg border border-gray-200 flex items-center justify-center text-gray-500 hover:border-teal-500 hover:text-teal-600" aria-label="Swap currencies"><ArrowLeftRight :size="16" /></button>
      <div class="flex-1">
        <label class="block text-sm font-medium text-gray-700 mb-1">To</label>
        <select v-model="to" class="w-full h-10 px-3 rounded-lg border border-gray-200 text-sm bg-white">
          <option v-for="c in currencies" :key="c.code" :value="c.code" :disabled="!c.rate">{{ c.code }} — {{ c.name }}{{ c.rate ? '' : ' (no rate)' }}</option>
        </select>
      </div>
    </div>
    <div class="rounded-xl bg-teal-50 border border-teal-100 p-5 text-center">
      <p v-if="result !== null" class="text-3xl font-black text-gray-900 tabular-nums">{{ format(result, to) }}</p>
      <p v-else class="text-sm text-gray-500">Add an exchange rate for both currencies to convert.</p>
      <p v-if="unitRate" class="text-xs text-gray-500 mt-1">1 {{ from }} = {{ format(unitRate, to) }}</p>
    </div>
  </div>
</template>
