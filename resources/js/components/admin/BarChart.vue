<template>
  <div class="flex gap-3">
    <!-- Y axis -->
    <div class="flex flex-col justify-between text-[11px] text-gray-400 tabular-nums text-right w-12 shrink-0 -mt-1.5 pb-5" :style="{ height }">
      <span v-for="g in gridlines" :key="g">{{ compact(g) }}</span>
    </div>

    <div class="flex-1 min-w-0">
      <div class="relative pb-5" :style="{ height }">
        <div class="absolute inset-x-0 top-0 bottom-5 flex flex-col justify-between pointer-events-none">
          <div v-for="g in gridlines" :key="g" class="border-t" :class="g === 0 ? 'border-gray-300' : 'border-gray-100'"></div>
        </div>

        <div class="absolute inset-x-0 top-0 bottom-5 flex items-end gap-[2px]">
          <div v-for="(point, i) in points" :key="i" class="relative flex-1 h-full flex items-end justify-center cursor-default"
            @mouseenter="hover = i" @mouseleave="hover = null">
            <div class="w-full max-w-[28px] rounded-t-[4px] transition-colors"
              :class="hover === i ? 'bg-teal-700' : 'bg-teal-500'"
              :style="{ height: point.value ? `max(2px, ${(point.value / axisMax) * 100}%)` : '0' }"></div>

            <div v-if="hover === i" class="absolute bottom-full mb-2 z-10 whitespace-nowrap rounded-lg bg-gray-900 px-3 py-2 text-xs text-white shadow-lg"
              :class="i < points.length / 2 ? 'left-0' : 'right-0'">
              <div class="font-semibold">{{ point.label }}</div>
              <div class="text-gray-300 tabular-nums">{{ full(point.value) }}<template v-if="point.note"> · {{ point.note }}</template></div>
            </div>
          </div>
        </div>

        <div class="absolute inset-x-0 bottom-0 flex gap-[2px] text-[10px] text-gray-400">
          <div v-for="(point, i) in points" :key="i" class="flex-1 text-center overflow-visible whitespace-nowrap">
            <span v-if="i % labelEvery === 0">{{ point.label }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
/**
 * Single-series bar chart with a hover tooltip.
 * points: [{ label, value, note? }]; format: 'money' or 'number'.
 */
export default {
  name: 'BarChart',
  props: {
    points: { type: Array, required: true },
    format: { type: String, default: 'money' },
    height: { type: String, default: '16rem' },
  },
  data() {
    return { hover: null };
  },
  computed: {
    // Round the axis top up to a tidy number so gridlines land on clean values.
    axisMax() {
      const max = Math.max(...this.points.map(p => p.value), 0);
      if (!max) return this.format === 'money' ? 1000 : 4;
      const magnitude = 10 ** Math.floor(Math.log10(max));
      return Math.ceil(max / magnitude) * magnitude;
    },
    gridlines() {
      return [1, 0.75, 0.5, 0.25, 0].map(f => this.axisMax * f);
    },
    labelEvery() {
      return Math.ceil(this.points.length / 10);
    },
  },
  methods: {
    prefix() {
      return this.format === 'money' ? '৳' : '';
    },
    full(value) {
      return this.prefix() + Math.round(value).toLocaleString();
    },
    compact(value) {
      if (value >= 1e6) return this.prefix() + (value / 1e6).toFixed(1).replace(/\.0$/, '') + 'M';
      if (value >= 1e3) return this.prefix() + (value / 1e3).toFixed(1).replace(/\.0$/, '') + 'k';
      return this.prefix() + Math.round(value);
    },
  },
};
</script>
