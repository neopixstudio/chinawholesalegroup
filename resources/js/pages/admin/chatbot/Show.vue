<script>
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Trash2 } from '@lucide/vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

export default {
  layout: AdminLayout,
  components: { ArrowLeft, Head, Link, Trash2 },
  props: {
    conversation: { type: String, required: true },
    shop: { type: String, required: true },
    statuses: { type: Object, required: true },
    messages: { type: Array, required: true },
  },
  methods: {
    remove() {
      if (confirm('Delete this conversation for good?')) {
        router.delete('/admin/chatbot', { data: { ids: [this.conversation] } });
      }
    },
    date(value) {
      return new Date(value).toLocaleString();
    },
  },
};
</script>

<template>
  <Head title="Conversation" />

  <div class="space-y-6 max-w-4xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <Link href="/admin/chatbot" class="inline-flex items-center gap-1.5 text-sm text-teal-700 hover:underline"><ArrowLeft :size="15" /> All conversations</Link>
        <h1 class="text-2xl font-bold text-gray-800 mt-1">Conversation of {{ date(messages[0].created_at) }}</h1>
        <p class="text-sm text-gray-500 mt-1">{{ shop }}</p>
      </div>
      <button type="button" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-red-50 text-red-600 text-sm font-semibold hover:bg-red-100" @click="remove"><Trash2 :size="15" /> Delete</button>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 divide-y divide-gray-100">
      <!-- Texts are shown as plain text: visitors and the model wrote them. -->
      <div v-for="m in messages" :key="m.id" class="p-5 space-y-3">
        <div class="flex justify-end">
          <p class="max-w-[85%] rounded-2xl rounded-tr-sm bg-teal-700 text-white px-4 py-2 text-sm whitespace-pre-line break-words">{{ m.question ?? 'Photo without text' }}<span v-if="m.has_image && m.question"> [with a photo]</span></p>
        </div>
        <p class="max-w-[85%] w-fit rounded-2xl rounded-tl-sm bg-gray-100 text-gray-800 px-4 py-2 text-sm whitespace-pre-line break-words">{{ m.answer ?? 'No answer. The visitor saw the "busy" text.' }}</p>
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-500">
          <span class="px-2 py-0.5 rounded-full font-semibold" :class="m.status === 'answered' ? 'bg-teal-50 text-teal-700' : 'bg-amber-50 text-amber-700'">{{ statuses[m.status] ?? m.status }}</span>
          <span>{{ date(m.created_at) }}</span>
          <span v-if="m.page">Page: {{ m.page }}</span>
          <span v-if="m.model">{{ m.model }}</span>
          <span v-if="m.duration_ms !== null">{{ (m.duration_ms / 1000).toFixed(1) }} s</span>
          <span v-if="m.input_tokens !== null">{{ (m.input_tokens + m.output_tokens).toLocaleString() }} tokens</span>
        </div>
        <details v-if="m.tools?.length" class="text-xs text-gray-600">
          <summary class="cursor-pointer">What the assistant looked up</summary>
          <pre v-for="(tool, i) in m.tools" :key="i" class="mt-1 whitespace-pre-wrap break-words">{{ tool.name }} {{ JSON.stringify(tool.arguments) }}</pre>
        </details>
        <details v-if="m.error" class="text-xs text-gray-600">
          <summary class="cursor-pointer">Technical error</summary>
          <pre class="mt-1 whitespace-pre-wrap break-words">{{ m.error }}</pre>
        </details>
      </div>
    </div>
  </div>
</template>
