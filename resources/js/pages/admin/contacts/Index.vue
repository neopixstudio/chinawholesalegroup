<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { Trash2, Eye, MessageSquare, Search, ChevronLeft, ChevronRight, MailOpen, Mail } from '@lucide/vue';
import axios from 'axios';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';

export default {
  layout: AdminLayout,
  components: { BulkBar, BulkCheck, Head, Trash2, Eye, MessageSquare, Search, ChevronLeft, ChevronRight, MailOpen, Mail },
  data() {
    return {
      picked: [],
      messages: [],
      pagination: {},
      search: '',
      isLoading: true,
      showModal: false,
      selectedMessage: null,
      typeFilter: '',
      replyForm: { reply: '', status: 'open' },
      savingReply: false,
      types: { contact: 'Contact form', support: 'Support ticket', complaint: 'Complaint' },
    };
  },
  computed: {
    bulkActions() {
      return [
        { name: 'read', label: 'Mark as read' },
        { name: 'unread', label: 'Mark as unread' },
        { name: 'resolve', label: 'Mark as resolved' },
        { name: 'delete', label: 'Delete', danger: true, confirm: 'Delete the selected messages? This cannot be undone.' },
      ];
    },
    csvColumns() {
      return {
        'Date': r => this.formatDate(r.created_at),
        'Type': r => this.types[r.type] || 'Contact form',
        'Name': r => r.name,
        'Email': r => r.email,
        'Order': r => r.order?.order_number,
        'Subject': r => r.subject,
        'Message': r => r.message,
        'Status': r => r.status,
        'Reply': r => r.reply,
      };
    },
  },
  mounted() {
    this.fetchMessages();
  },
  methods: {
    async fetchMessages(page = 1) {
      this.isLoading = true;
      try {
        const response = await axios.get('/admin/contacts', {
          params: { page, search: this.search, type: this.typeFilter || undefined },
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        this.messages = response.data.messages.data;
        this.pagination = response.data.messages;
      } catch (error) {
        console.error("Failed to fetch messages", error);
      } finally {
        this.isLoading = false;
      }
    },
    handleSearch() {
      this.fetchMessages(1);
    },
    goToPage(url) {
      if (!url) return;
      const page = new URL(url).searchParams.get('page');
      this.fetchMessages(page);
    },
    async saveReply() {
      this.savingReply = true;
      try {
        const res = await axios.post(`/admin/contacts/${this.selectedMessage.id}/reply`, this.replyForm);
        Object.assign(this.selectedMessage, res.data.contact);
        const row = this.messages.find(m => m.id === res.data.contact.id);
        if (row) Object.assign(row, res.data.contact);
      } catch (e) {
        alert(e.response?.data?.message || 'Could not save the reply.');
      } finally {
        this.savingReply = false;
      }
    },
    async viewMessage(message) {
      this.selectedMessage = message;
      this.replyForm = { reply: message.reply || '', status: message.status || 'open' };
      this.showModal = true;
      
      // Auto-mark as read when opened if it was unread
      if (!message.is_read) {
        try {
          await axios.put(`/admin/contacts/${message.id}`, { is_read: true });
          message.is_read = true;
          // Refresh only message list counts/states
        } catch (e) {
          console.error("Failed to mark as read", e);
        }
      }
    },
    async toggleRead(message) {
      try {
        const targetState = !message.is_read;
        await axios.put(`/admin/contacts/${message.id}`, { is_read: targetState });
        message.is_read = targetState;
        if (this.selectedMessage && this.selectedMessage.id === message.id) {
          this.selectedMessage.is_read = targetState;
        }
      } catch (e) {
        console.error("Failed to toggle read state", e);
      }
    },
    deleteMessage(id) {
      if (confirm('Are you sure you want to delete this message? This cannot be undone.')) {
        router.delete(`/admin/contacts/${id}`, {
          preserveScroll: true,
          onSuccess: () => {
            this.showModal = false;
            this.fetchMessages(this.pagination.current_page);
          }
        });
      }
    },
    formatDate(dateStr) {
      if (!dateStr) return '';
      return new Date(dateStr).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      });
    }
  }
}
</script>

<template>
  <Head title="Inbox & Messages" />

  <div class="mb-6 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
    <div>
      <h1 class="text-2xl font-bold text-gray-800">Support Messages</h1>
      <p class="text-gray-500 text-sm mt-1">Review contact form submissions and customer inquiries</p>
    </div>
    
    <div class="flex flex-col sm:flex-row gap-2">
    <select v-model="typeFilter" @change="fetchMessages(1)" class="h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white">
      <option value="">All messages</option>
      <option v-for="(label, value) in types" :key="value" :value="value">{{ label }}s</option>
    </select>
    <!-- Search Bar -->
    <div class="relative w-full sm:w-80 group">
      <input 
        v-model="search"
        @keyup.enter="handleSearch"
        type="text" 
        placeholder="Search by sender, email, subject..." 
        class="w-full h-10 pl-10 pr-4 rounded-lg border border-gray-200 text-gray-800 outline-none focus:border-teal-500 focus:ring focus:ring-teal-200/50 transition-all text-sm"
      />
      <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400">
        <Search :size="16" />
      </div>
      <button @click="handleSearch" class="absolute right-2 top-1/2 -translate-y-1/2 bg-teal-600 hover:bg-teal-700 text-white px-2.5 py-1 rounded text-xs font-semibold transition">
        Go
      </button>
    </div>
    </div>
  </div>

  <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col min-h-[500px]">
    <div class="flex-1 overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-gray-50/50 border-b border-gray-100">
            <th class="pl-5 pr-1 py-4 w-10"><BulkCheck v-model="picked" :all="messages.map(r => r.id)" /></th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm w-20">Status</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm w-48">Sender</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm">Subject</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm w-48">Date</th>
            <th class="px-5 py-4 font-semibold text-gray-600 text-sm text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="6" class="p-8 text-center text-gray-400">Loading messages...</td>
          </tr>
          <tr v-else-if="messages.length === 0">
            <td colspan="6" class="p-12 text-center text-gray-400">
              <MessageSquare :size="48" class="mx-auto text-gray-300 mb-2" />
              <p>No messages in your inbox.</p>
            </td>
          </tr>
          <tr v-else v-for="message in messages" :key="message.id" class="border-b border-gray-50 hover:bg-gray-50/50 transition" :class="{ 'bg-teal-50/20 font-semibold': !message.is_read }">
            <td class="pl-5 pr-1 py-4" @click.stop><BulkCheck v-model="picked" :id="message.id" /></td>
            <td class="px-5 py-4">
              <button @click="toggleRead(message)" class="p-1 rounded-full transition" :class="message.is_read ? 'text-gray-400 hover:text-teal-600' : 'text-teal-600 hover:text-gray-400'" :title="message.is_read ? 'Mark as Unread' : 'Mark as Read'">
                <component :is="message.is_read ? 'MailOpen' : 'Mail'" :size="18" />
              </button>
            </td>
            <td class="px-5 py-4">
              <div class="text-gray-800 text-sm truncate max-w-[180px]">{{ message.name }}</div>
              <div class="text-xs text-gray-500 truncate max-w-[180px]">{{ message.email }}</div>
            </td>
            <td class="px-5 py-4">
              <div class="flex items-center gap-1.5 mb-0.5">
                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold" :class="message.type === 'complaint' ? 'bg-red-50 text-red-600' : message.type === 'support' ? 'bg-blue-50 text-blue-600' : 'bg-gray-100 text-gray-500'">{{ types[message.type] || 'Contact form' }}</span>
                <span v-if="message.order" class="font-mono text-[10px] text-gray-400">{{ message.order.order_number }}</span>
                <span v-if="message.type !== 'contact'" class="px-1.5 py-0.5 rounded text-[10px] font-bold capitalize" :class="message.status === 'resolved' ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-700'">{{ message.status }}</span>
              </div>
              <div class="text-gray-800 text-sm truncate max-w-xs md:max-w-md">{{ message.subject }}</div>
              <div class="text-xs text-gray-400 line-clamp-1 mt-0.5">{{ message.message }}</div>
            </td>
            <td class="px-5 py-4 text-gray-500 text-xs">{{ formatDate(message.created_at) }}</td>
            <td class="px-5 py-4 text-right">
              <div class="flex items-center justify-end gap-2">
                <button @click="viewMessage(message)" class="p-1.5 text-teal-600 hover:bg-teal-50 rounded-lg transition" title="View Message">
                  <Eye :size="18" />
                </button>
                <button @click="deleteMessage(message.id)" class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg transition" title="Delete Message">
                  <Trash2 :size="18" />
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination Footer -->
    <div v-if="pagination.last_page > 1" class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-between items-center flex-wrap gap-4 mt-auto">
      <div class="text-sm text-gray-500">
        Showing <span class="font-medium text-gray-800">{{ pagination.from }}</span> to <span class="font-medium text-gray-800">{{ pagination.to }}</span> of <span class="font-medium text-gray-800">{{ pagination.total }}</span> entries
      </div>
      <div class="flex items-center gap-1.5">
        <button
          @click="goToPage(pagination.prev_page_url)"
          :disabled="!pagination.prev_page_url"
          class="w-8 h-8 rounded border border-gray-200 bg-white flex items-center justify-center transition"
          :class="pagination.prev_page_url ? 'text-gray-600 hover:border-teal-500 hover:text-teal-600' : 'text-gray-300 cursor-not-allowed'"
        >
          <ChevronLeft :size="16" />
        </button>
        <template v-for="link in pagination.links" :key="link.label">
          <button
            v-if="link.label !== '&laquo; Previous' && link.label !== 'Next &raquo;'"
            @click="goToPage(link.url)"
            class="h-8 min-w-[32px] px-2 rounded border text-sm font-bold transition flex items-center justify-center"
            :class="link.active 
              ? 'bg-teal-600 border-teal-600 text-white shadow-sm' 
              : 'bg-white border-gray-200 text-gray-600 hover:border-teal-500 hover:text-teal-600'"
            v-html="link.label"
          />
        </template>
        <button
          @click="goToPage(pagination.next_page_url)"
          :disabled="!pagination.next_page_url"
          class="w-8 h-8 rounded border border-gray-200 bg-white flex items-center justify-center transition"
          :class="pagination.next_page_url ? 'text-gray-600 hover:border-teal-500 hover:text-teal-600' : 'text-gray-300 cursor-not-allowed'"
        >
          <ChevronRight :size="16" />
        </button>
      </div>
    </div>
  </div>

  <!-- Message Viewer Modal -->
  <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-xl overflow-hidden flex flex-col max-h-[90vh]">
      <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
        <div>
          <h3 class="text-lg font-bold text-gray-800">Review Message</h3>
          <p class="text-xs text-gray-400 mt-0.5">Received: {{ formatDate(selectedMessage.created_at) }}</p>
        </div>
        <button @click="showModal = false" class="text-gray-400 hover:text-gray-600 p-1 text-lg leading-none">✕</button>
      </div>

      <div class="p-6 overflow-y-auto space-y-4 text-sm">
        <div class="grid grid-cols-2 gap-4 bg-gray-50 rounded-xl p-4 border border-gray-100">
          <div>
            <span class="text-gray-400 block text-xs font-semibold uppercase tracking-wider mb-0.5">Sender</span>
            <span class="text-gray-850 font-bold text-sm block">{{ selectedMessage.name }}</span>
          </div>
          <div>
            <span class="text-gray-400 block text-xs font-semibold uppercase tracking-wider mb-0.5">Email Address</span>
            <a :href="`mailto:${selectedMessage.email}`" class="text-teal-700 hover:underline font-bold text-sm block truncate">{{ selectedMessage.email }}</a>
          </div>
        </div>

        <div>
          <span class="text-gray-400 block text-xs font-semibold uppercase tracking-wider mb-1">Subject</span>
          <div class="bg-gray-50 border border-gray-100 rounded-lg px-4 py-2.5 font-bold text-gray-850">{{ selectedMessage.subject }}</div>
        </div>

        <div>
          <span class="text-gray-400 block text-xs font-semibold uppercase tracking-wider mb-1">Message Detail</span>
          <div class="bg-gray-50 border border-gray-100 rounded-xl px-4 py-4 leading-relaxed whitespace-pre-line text-gray-700 text-xs min-h-[150px] overflow-y-auto">
            {{ selectedMessage.message }}
          </div>
        </div>

        <div v-if="selectedMessage.type && selectedMessage.type !== 'contact'" class="space-y-2">
          <span class="text-gray-400 block text-xs font-semibold uppercase tracking-wider">Reply to customer <span class="normal-case font-normal">(shown in their account)</span></span>
          <textarea v-model="replyForm.reply" rows="4" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm outline-none focus:border-teal-500"></textarea>
          <div class="flex items-center gap-3">
            <select v-model="replyForm.status" class="h-9 px-3 rounded-lg border border-gray-200 text-sm bg-white">
              <option value="open">Open</option>
              <option value="resolved">Resolved</option>
            </select>
            <button type="button" @click="saveReply" :disabled="savingReply" class="px-4 py-2 bg-teal-600 text-white font-bold hover:bg-teal-700 rounded-lg text-xs disabled:opacity-50">{{ savingReply ? 'Saving…' : 'Save reply' }}</button>
            <span v-if="selectedMessage.replied_at" class="text-xs text-gray-400">Replied {{ formatDate(selectedMessage.replied_at) }}</span>
          </div>
        </div>
      </div>

      <div class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex justify-between items-center">
        <button type="button" @click="deleteMessage(selectedMessage.id)" class="px-4 py-2 bg-red-50 text-red-600 font-bold hover:bg-red-100 rounded-lg transition text-xs flex items-center gap-1.5">
          <Trash2 :size="14" /> Delete
        </button>

        <div class="flex gap-3">
          <button type="button" @click="toggleRead(selectedMessage)" class="px-4 py-2 text-teal-700 font-bold hover:bg-teal-50 rounded-lg transition text-xs flex items-center gap-1.5 border border-teal-100 bg-white">
            <component :is="selectedMessage.is_read ? 'Mail' : 'MailOpen'" :size="14" />
            {{ selectedMessage.is_read ? 'Mark Unread' : 'Mark Read' }}
          </button>
          <button type="button" @click="showModal = false" class="px-5 py-2 bg-teal-600 text-white font-bold hover:bg-teal-700 rounded-lg shadow-sm transition text-xs">Close</button>
        </div>
      </div>
    </div>
  </div>

  <BulkBar v-model="picked" :rows="messages" url="/admin/contacts/bulk" :actions="bulkActions" :csv="csvColumns" csv-name="messages" :pagination="pagination" @done="fetchMessages" />
</template>
