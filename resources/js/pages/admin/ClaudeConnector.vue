<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { Power, Copy, Eye, EyeOff, RefreshCw, Plus } from '@lucide/vue';

export default {
  layout: AdminLayout,
  components: { Head, Power, Copy, Eye, EyeOff, RefreshCw, Plus },
  props: {
    enabled: Boolean,
    link: { type: String, default: null },
    generatedAt: { type: String, default: null },
    account: { type: String, default: '' },
    changes: { type: Array, default: () => [] },
  },
  data() {
    return { shown: false, copied: false, busy: false };
  },
  methods: {
    post(url, data = {}) {
      this.busy = true;
      router.post(url, data, { preserveScroll: true, onFinish: () => { this.busy = false; } });
    },
    toggle() {
      if (this.enabled && !confirm('Switch the Claude connector off for all admins? Claude loses access until you switch it on again.')) return;
      this.post('/admin/claude/enabled', { enabled: !this.enabled });
    },
    regenerate() {
      if (this.link && !confirm('Create a new link? Your current link stops working immediately.')) return;
      this.post('/admin/claude/regenerate');
    },
    async copy() {
      try {
        await navigator.clipboard.writeText(this.link);
      } catch {
        // Browsers only allow this on https; on plain http, copy from the field itself.
        this.shown = true;
        await this.$nextTick();
        this.$refs.link.select();
        document.execCommand('copy');
      }
      this.copied = true;
      setTimeout(() => { this.copied = false; }, 2000);
    },
    date(value) {
      return value ? new Date(value).toLocaleString() : '';
    },
    actionLabel(action) {
      return { create: 'Created', update: 'Changed', delete: 'Deleted', force_delete: 'Deleted for good', restore: 'Restored', link: 'Changed links of', upload: 'Uploaded' }[action] ?? action;
    },
  },
};
</script>

<template>
  <Head title="Claude" />

  <div class="space-y-6 max-w-4xl">
    <div>
      <h1 class="text-2xl font-bold text-gray-900">Claude</h1>
      <p class="text-gray-500 text-sm mt-1">Connect Claude to the shop and manage products, orders and content by chatting with it.</p>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 divide-y divide-gray-100">
      <div class="p-6 flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 class="font-semibold text-gray-900">{{ enabled ? 'The connector is on' : 'The connector is off' }}</h2>
          <p class="text-sm text-gray-500 mt-1">This switch is for all admins. While it is off, no link works.</p>
        </div>
        <button
          type="button"
          :disabled="busy"
          class="flex items-center gap-2 font-medium py-2 px-4 rounded-lg text-sm transition shadow-sm"
          :class="enabled ? 'bg-white hover:bg-gray-50 text-gray-700 border border-gray-300' : 'bg-teal-600 hover:bg-teal-700 text-white'"
          @click="toggle"
        >
          <Power :size="16" /> {{ enabled ? 'Switch off' : 'Switch on' }}
        </button>
      </div>

      <div class="p-6">
        <h2 class="font-semibold text-gray-900">Your personal link</h2>
        <p class="text-sm text-gray-500 mt-1">Every full admin has their own. Changes Claude makes through yours are logged as {{ account }}.</p>

        <template v-if="link">
          <div class="flex flex-wrap gap-2 mt-4">
            <input
              ref="link"
              :type="shown ? 'text' : 'password'"
              :value="link"
              readonly
              autocomplete="off"
              aria-label="Your personal link"
              class="flex-1 min-w-[220px] font-mono text-sm bg-gray-50"
            />
            <button type="button" class="flex items-center gap-2 bg-white hover:bg-gray-50 text-gray-700 font-medium py-2 px-4 border border-gray-300 rounded-lg text-sm transition" @click="shown = !shown">
              <component :is="shown ? 'EyeOff' : 'Eye'" :size="16" /> {{ shown ? 'Hide' : 'Show' }}
            </button>
            <button type="button" class="flex items-center gap-2 bg-gray-900 hover:bg-black text-white font-medium py-2 px-4 rounded-lg text-sm transition" @click="copy">
              <Copy :size="16" /> {{ copied ? 'Copied' : 'Copy link' }}
            </button>
          </div>
          <p class="text-xs text-gray-500 mt-2">Made {{ date(generatedAt) }}</p>
          <p class="text-sm text-gray-700 mt-4">
            In Claude, open Settings → Connectors → Add custom connector and paste the link.
            <strong>Anyone with the link can change the shop, so treat it like a password.</strong>
          </p>
        </template>
        <button v-else type="button" :disabled="busy" class="mt-4 flex items-center gap-2 bg-gray-900 hover:bg-black text-white font-medium py-2 px-4 rounded-lg text-sm transition" @click="regenerate">
          <Plus :size="16" /> Create link
        </button>
      </div>

      <div v-if="link" class="p-6 flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 class="font-semibold text-gray-900">Link leaked?</h2>
          <p class="text-sm text-gray-500 mt-1">Make a new one and paste it into Claude. Your old link stops working at once; other admins keep theirs.</p>
        </div>
        <button type="button" :disabled="busy" class="flex items-center gap-2 bg-white hover:bg-red-50 text-red-600 font-medium py-2 px-4 border border-red-200 rounded-lg text-sm transition" @click="regenerate">
          <RefreshCw :size="16" /> New link
        </button>
      </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
      <h2 class="font-semibold text-gray-900">Recent changes by Claude</h2>
      <p v-if="!changes.length" class="text-sm text-gray-500 mt-2">Nothing yet.</p>
      <ul v-else class="mt-3 divide-y divide-gray-100">
        <li v-for="change in changes" :key="change.id" class="py-2.5 flex flex-wrap justify-between gap-x-4 text-sm">
          <span class="text-gray-800">
            {{ actionLabel(change.action) }} {{ change.record }}
            <span v-if="change.fields.length" class="text-gray-500">({{ change.fields.join(', ') }})</span>
          </span>
          <span class="text-gray-500">{{ change.admin }} · {{ date(change.at) }}</span>
        </li>
      </ul>
    </div>
  </div>
</template>
