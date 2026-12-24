<template>
  <span v-if="value === null || value === undefined || value === ''" class="text-gray-300">—</span>

  <span v-else-if="type === 'money'" class="font-semibold text-gray-900">৳{{ Number(value).toLocaleString() }}</span>

  <span v-else-if="type === 'boolean'" :class="value ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'" class="px-2.5 py-1 text-xs font-semibold rounded-full">
    {{ value ? 'Yes' : 'No' }}
  </span>

  <span v-else-if="type === 'badge'" :class="badgeClass(value)" class="px-2.5 py-1 text-xs font-semibold rounded-full capitalize whitespace-nowrap">
    {{ value === 'rto' ? 'RTO' : String(value).replace(/_/g, ' ') }}
  </span>

  <div v-else-if="type === 'image'" class="w-14 h-10 bg-gray-100 rounded-md overflow-hidden flex items-center justify-center border border-gray-200">
    <img :src="value" class="max-h-9 max-w-[90%] object-contain" />
  </div>

  <div v-else-if="type === 'list'" class="flex flex-wrap gap-1 max-w-xs">
    <span v-for="(item, i) in value.slice(0, 6)" :key="i" class="px-2 py-0.5 text-[11px] font-medium rounded bg-gray-100 text-gray-600">{{ item }}</span>
    <span v-if="value.length > 6" class="px-2 py-0.5 text-[11px] text-gray-400">+{{ value.length - 6 }} more</span>
    <span v-if="!value.length" class="text-gray-300">—</span>
  </div>

  <span v-else-if="type === 'link' && value.text && !value.url" class="text-gray-400">{{ value.text }}</span>

  <a v-else-if="type === 'link' && value.text" :href="value.url" target="_blank" rel="noopener" class="text-teal-600 hover:underline whitespace-nowrap">{{ value.text }}</a>

  <a v-else-if="type === 'link'" :href="value" target="_blank" rel="noopener" class="block max-w-xs truncate text-teal-600 hover:underline">{{ value.replace(/^https?:\/\/[^/]+/, '') }}</a>

  <code v-else-if="type === 'code'" class="px-2 py-0.5 text-xs font-mono font-semibold rounded bg-gray-100 text-gray-700">{{ value }}</code>

  <span v-else-if="type === 'rating'" class="text-amber-400 tracking-tight whitespace-nowrap" :title="`${value} / 5`">
    {{ '★'.repeat(value) }}<span class="text-gray-200">{{ '★'.repeat(5 - value) }}</span>
  </span>

  <span v-else-if="type === 'label'" class="px-2.5 py-1 text-xs font-bold rounded" :style="{ background: value.color, color: value.text_color }">{{ value.text }}</span>

  <div v-else-if="type === 'changes'" class="min-w-[14rem] max-w-md space-y-0.5 text-xs break-words">
    <span v-if="!value.length" class="text-gray-300">—</span>
    <div v-for="line in value" :key="line.label">
      <span class="text-gray-500">{{ line.label }}:</span>{{ ' ' }}
      <template v-if="line.to !== undefined">
        <span class="text-gray-500">{{ line.from }}</span> → <span class="font-semibold text-gray-900">{{ line.to }}</span>
      </template>
      <span v-else>{{ line.value }}</span>
    </div>
  </div>

  <span v-else class="block max-w-xs truncate" :title="String(value)">{{ value }}</span>
</template>

<script>
const GREEN = ['approved', 'completed', 'active', 'running', 'published', 'paid', 'payment', 'created', 'in_stock', 'received', 'purchase', 'customer payment', 'transfer in', 'delivered'];
const AMBER = ['pending', 'processing', 'upcoming', 'partially_paid', 'low_stock', 'reorder', 'in_transit', 'ordered', 'shipped', 'confirmed', 'packed', 'handed_to_courier'];
const BLUE = ['refunded', 'refund', 'updated', 'sale', 'cost of sale', 'supplier payment', 'expense', 'vendor payout', 'stock adjustment', 'adjustment', 'transfer out', 'opening balance'];
const GRAY = ['draft', 'manual', 'none'];

export default {
  name: 'CellValue',
  props: {
    type: { type: String, default: 'text' },
    value: { default: null },
  },
  methods: {
    badgeClass(value) {
      if (GREEN.includes(value)) return 'bg-green-100 text-green-700';
      if (AMBER.includes(value)) return 'bg-amber-100 text-amber-700';
      if (BLUE.includes(value)) return 'bg-blue-100 text-blue-700';
      if (GRAY.includes(value)) return 'bg-gray-100 text-gray-600';
      return 'bg-red-100 text-red-600';
    },
  },
};
</script>
