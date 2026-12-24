<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';
import { MessagesSquare, Send } from '@lucide/vue';
import axios from 'axios';

export default {
  layout: AdminLayout,
  components: { Head, MessagesSquare, Send },
  props: {
    conversations: Array,
  },
  data() {
    return { list: this.conversations, active: null, messages: [], orders: [], body: '', sending: false, poll: null };
  },
  mounted() {
    // New customer messages show up without reloading.
    this.poll = setInterval(() => this.refresh(), 15000);
  },
  unmounted() {
    clearInterval(this.poll);
  },
  methods: {
    async open(conversation) {
      this.active = conversation;
      conversation.unread = 0;
      await this.loadThread();
    },
    async loadThread() {
      const res = await axios.get(`/admin/chats/${this.active.id}`);
      this.messages = res.data.messages;
      this.orders = res.data.orders;
      this.$nextTick(() => { if (this.$refs.thread) this.$refs.thread.scrollTop = this.$refs.thread.scrollHeight; });
    },
    async refresh() {
      const res = await axios.get('/admin/chats', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      this.list = res.data.conversations;
      if (this.active) {
        const current = this.list.find(c => c.id === this.active.id);
        if (current && current.unread) await this.loadThread();
      }
    },
    async send() {
      if (!this.body.trim()) return;
      this.sending = true;
      try {
        const res = await axios.post(`/admin/chats/${this.active.id}`, { body: this.body });
        this.messages.push(res.data.message);
        this.body = '';
        this.$nextTick(() => { this.$refs.thread.scrollTop = this.$refs.thread.scrollHeight; });
      } finally {
        this.sending = false;
      }
    },
    time(value) {
      return new Date(value).toLocaleString(undefined, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
    },
  },
};
</script>

<template>
  <Head title="Customer Chats" />

  <div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Customer Chats</h1>
    <p class="text-gray-500 text-sm mt-1">Messages customers send from their account. Replies appear in their chat straight away.</p>
  </div>

  <div class="bg-white rounded-xl shadow-sm border border-gray-100 grid md:grid-cols-[300px_1fr] h-[640px] overflow-hidden">
    <div class="border-r border-gray-100 overflow-y-auto">
      <p v-if="!list.length" class="p-6 text-sm text-gray-400 text-center">No conversations yet.</p>
      <button v-for="c in list" :key="c.id" @click="open(c)" class="w-full text-left px-4 py-3 border-b border-gray-50 hover:bg-gray-50 transition" :class="{ 'bg-teal-50': active?.id === c.id }">
        <div class="flex items-center justify-between gap-2">
          <span class="font-semibold text-sm text-gray-800 truncate">{{ c.name }}</span>
          <span v-if="c.unread" class="bg-teal-600 text-white text-[10px] font-bold rounded-full px-1.5 min-w-5 text-center">{{ c.unread }}</span>
        </div>
        <p v-if="c.last" class="text-xs text-gray-500 truncate mt-0.5"><span v-if="c.last.sender === 'admin'" class="text-gray-400">You: </span>{{ c.last.body }}</p>
      </button>
    </div>

    <div v-if="!active" class="flex flex-col items-center justify-center text-gray-400">
      <MessagesSquare :size="44" class="text-gray-300 mb-2" />
      <p class="text-sm">Choose a conversation</p>
    </div>

    <div v-else class="flex flex-col min-h-0">
      <div class="px-5 py-3 border-b border-gray-100">
        <p class="font-bold text-gray-800">{{ active.name }}</p>
        <p class="text-xs text-gray-500">{{ active.email }}<span v-if="active.phone"> · {{ active.phone }}</span></p>
        <div v-if="orders.length" class="mt-1.5 flex flex-wrap gap-1.5">
          <span v-for="o in orders" :key="o.id" class="font-mono text-[10px] px-1.5 py-0.5 rounded bg-gray-100 text-gray-600">{{ o.order_number }} · {{ o.status }}</span>
        </div>
      </div>
      <div ref="thread" class="flex-1 overflow-y-auto p-5 space-y-3 bg-gray-50/50">
        <div v-for="m in messages" :key="m.id" class="flex" :class="m.sender === 'admin' ? 'justify-end' : ''">
          <div class="max-w-[75%] rounded-2xl px-4 py-2 text-sm whitespace-pre-line" :class="m.sender === 'admin' ? 'bg-teal-600 text-white rounded-tr-sm' : 'bg-white border border-gray-100 text-gray-800 rounded-tl-sm'">
            {{ m.body }}
            <span class="block text-[10px] mt-1" :class="m.sender === 'admin' ? 'text-teal-100' : 'text-gray-400'">{{ time(m.created_at) }}</span>
          </div>
        </div>
      </div>
      <form @submit.prevent="send" class="p-3 border-t border-gray-100 flex gap-2">
        <textarea v-model="body" rows="1" placeholder="Write a reply…" @keydown.enter.exact.prevent="send" class="flex-1 resize-none rounded-lg border border-gray-200 px-3 py-2 text-sm outline-none focus:border-teal-500"></textarea>
        <button type="submit" :disabled="sending || !body.trim()" class="px-4 rounded-lg bg-teal-600 hover:bg-teal-700 text-white disabled:opacity-50"><Send :size="16" /></button>
      </form>
    </div>
  </div>
</template>
