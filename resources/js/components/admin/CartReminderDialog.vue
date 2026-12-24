<script>
import { MessageCircle, X } from '@lucide/vue';
import axios from 'axios';

/** Sends cart reminders to the chosen customers: rows of the Abandoned Carts report. */
export default {
  name: 'CartReminderDialog',
  components: { MessageCircle, X },
  props: {
    carts: { type: Array, required: true },
    options: { type: Object, required: true },
  },
  emits: ['close', 'sent'],
  data() {
    const reach = channel => this.carts.filter(cart => cart[channel.needs]).length;
    return {
      channel: this.options.channels.find(c => c.available && reach(c))?.key || 'email',
      message: this.options.message,
      sending: false,
      error: null,
      result: null,
      opened: {},
    };
  },
  computed: {
    current() {
      return this.options.channels.find(c => c.key === this.channel);
    },
  },
  methods: {
    reach(channel) {
      return this.carts.filter(cart => cart[channel.needs]).length;
    },
    async send() {
      this.sending = true;
      this.error = null;
      try {
        const { data } = await axios.post('/admin/reports/abandoned-carts/reminders', {
          users: this.carts.map(cart => cart.id), channel: this.channel, message: this.message,
        });
        this.result = data;
        if (data.queued) this.$emit('sent');
      } catch (e) {
        const errors = e.response?.data?.errors;
        this.error = errors ? Object.values(errors).flat()[0] : 'The reminders could not be sent. Please try again.';
      } finally {
        this.sending = false;
      }
    },
    async markOpened(link) {
      this.opened[link.id] = true;
      try {
        await axios.post(`/admin/reports/abandoned-carts/reminders/${link.id}/opened`, { url: link.url });
        this.$emit('sent');
      } catch (e) {
        this.error = 'The chat opened, but the reminder could not be recorded.';
      }
    },
  },
};
</script>

<template>
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" @click.self="$emit('close')" @keydown.esc="$emit('close')">
    <div role="dialog" aria-modal="true" aria-label="Send cart reminder" class="bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
      <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
        <div>
          <h3 class="text-lg font-bold text-gray-800">Send reminder</h3>
          <p class="text-xs text-gray-500">{{ carts.length === 1 ? carts[0].customer : `${carts.length} customers` }}</p>
        </div>
        <button type="button" @click="$emit('close')" aria-label="Close" class="p-1 text-gray-400 hover:text-gray-600"><X :size="20" /></button>
      </div>

      <div class="p-6 space-y-4 overflow-y-auto">
        <template v-if="!result">
          <div class="grid grid-cols-3 gap-2">
            <button v-for="option in options.channels" :key="option.key" type="button" @click="channel = option.key" :disabled="!option.available || !reach(option)"
              class="rounded-lg border px-3 py-2 text-left transition disabled:opacity-40 disabled:cursor-not-allowed"
              :class="channel === option.key ? 'border-teal-500 bg-teal-50' : 'border-gray-200 hover:border-gray-300'">
              <span class="block text-sm font-semibold text-gray-800">{{ option.label }}</span>
              <span class="block text-xs text-gray-500">{{ reach(option) }} of {{ carts.length }} {{ option.needs === 'email' ? 'have an email' : 'have a number' }}</span>
            </button>
          </div>
          <p v-for="option in options.channels.filter(o => o.note && (o.key === channel || !o.available))" :key="option.key" class="text-xs text-amber-700 bg-amber-50 rounded-lg px-3 py-2">{{ option.note }}</p>

          <label class="block">
            <span class="block text-sm font-medium text-gray-700 mb-1">Message</span>
            <textarea v-model="message" rows="5" maxlength="500" class="w-full p-3 text-sm rounded-lg border border-gray-200 focus:border-teal-500 outline-none"></textarea>
            <span class="block text-xs text-gray-500 mt-1">{name}, {items}, {store} and {link} are filled in for each customer. Your wording is kept for next time.<template v-if="channel === 'sms'"> Long or Bangla messages may be charged as more than one SMS.</template></span>
          </label>
        </template>

        <template v-else>
          <p v-if="result.queued" class="text-sm text-gray-800">{{ result.queued }} {{ result.queued === 1 ? 'reminder is' : 'reminders are' }} being sent by {{ current.label }}. The Last reminder column shows the result within a few minutes.</p>
          <div v-if="result.links.length" class="space-y-2">
            <p class="text-sm text-gray-800">Open each chat and press send in WhatsApp.</p>
            <div v-for="link in result.links" :key="link.id" class="flex items-center justify-between gap-3 rounded-lg border border-gray-100 px-3 py-2">
              <span class="text-sm text-gray-800 truncate">{{ link.name }}</span>
              <a :href="link.url" target="_blank" rel="noopener" @click="markOpened(link)" class="shrink-0 inline-flex items-center gap-1.5 text-sm font-medium" :class="opened[link.id] ? 'text-gray-400' : 'text-teal-600 hover:text-teal-700'">
                <MessageCircle :size="15" /> {{ opened[link.id] ? 'Opened' : 'Open chat' }}
              </a>
            </div>
          </div>
          <div v-if="result.skipped.length">
            <p class="text-sm font-medium text-gray-700 mb-1">Not reminded ({{ result.skipped.length }})</p>
            <ul class="text-xs text-gray-500 space-y-1 max-h-48 overflow-y-auto">
              <li v-for="(skip, i) in result.skipped" :key="i">{{ skip.name }}: {{ skip.reason }}</li>
            </ul>
          </div>
        </template>

        <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
      </div>

      <div class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex justify-end gap-3">
        <button type="button" @click="$emit('close')" class="px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200 rounded-lg transition">{{ result ? 'Done' : 'Cancel' }}</button>
        <button v-if="!result" type="button" @click="send" :disabled="sending || !message.trim() || !current.available || !reach(current)"
          class="px-5 py-2 text-sm font-medium bg-teal-600 hover:bg-teal-700 text-white rounded-lg transition disabled:opacity-50">
          {{ sending ? 'Please wait…' : channel === 'whatsapp' ? 'Prepare chats' : `Send by ${current.label}` }}
        </button>
      </div>
    </div>
  </div>
</template>
