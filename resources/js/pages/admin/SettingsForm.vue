<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import RichTextEditor from '@/components/admin/resource/RichTextEditor.vue';
import ImageInput from '@/components/admin/media/ImageInput.vue';
import { Head } from '@inertiajs/vue3';
import {
  Save,
  Check,
  FileText,
  Download,
  Printer,
  Building2,
  ShieldCheck,
  Users,
  Landmark,
  Coins,
  AlertCircle,
  ExternalLink,
  UploadCloud,
  Upload,
  Trash2,
  FileCheck,
  Play
} from '@lucide/vue';
import axios from 'axios';

export default {
  layout: AdminLayout,
  components: {
    Head,
    Save,
    Check,
    FileText,
    Download,
    Printer,
    Building2,
    ShieldCheck,
    Users,
    Landmark,
    Coins,
    AlertCircle,
    ExternalLink,
    UploadCloud,
    Upload,
    Trash2,
    FileCheck,
    Play,
    RichTextEditor,
    ImageInput
  },
  props: {
    sections: {
      type: Array,
      default: () => []
    },
    title: { type: String, default: 'Store rules' },
    subtitle: { type: String, default: '' },
    endpoint: { type: String, default: '/admin/store-settings' },
  },
  data() {
    const form = {};
    this.sections.forEach(section => {
      section.fields.forEach(field => {
        form[field.key] = field.value ?? '';
      });
    });
    return {
      form,
      errors: {},
      saving: false,
      message: null,
      activeTabIndex: 0,
      stagedFiles: {},
      removedFiles: {},
      running: null,
      actionResult: null,
    };
  },
  mounted() {
    window.addEventListener('keydown', this.handleKeydown);
  },
  unmounted() {
    window.removeEventListener('keydown', this.handleKeydown);
  },
  computed: {
    activeSection() {
      return this.sections[this.activeTabIndex] || this.sections[0] || null;
    },
    totalErrors() {
      return Object.keys(this.errors).length;
    }
  },
  methods: {
    handleKeydown(e) {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 's') {
        e.preventDefault();
        this.save();
      }
    },
    getSectionIcon(title) {
      const t = (title || '').toLowerCase();
      if (t.includes('entity') || t.includes('company') || t.includes('rjsc')) return Building2;
      if (t.includes('licence') || t.includes('identifier') || t.includes('certif')) return ShieldCheck;
      if (t.includes('director') || t.includes('team') || t.includes('people')) return Users;
      if (t.includes('bank') || t.includes('account')) return Landmark;
      if (t.includes('capital') || t.includes('tax') || t.includes('payment')) return Coins;
      if (t.includes('document') || t.includes('moa') || t.includes('legal')) return FileText;
      if (t.includes('offer') || t.includes('vip') || t.includes('maintenance')) return ShieldCheck;
      return FileText;
    },
    sectionHasError(section) {
      if (!section?.fields) return false;
      return section.fields.some(f => Boolean(this.errors[f.key]));
    },
    handleFileSelect(e, field) {
      const file = e.target.files?.[0];
      if (!file) return;
      this.stagedFiles = { ...this.stagedFiles, [field.key]: file };
      const updatedRemoved = { ...this.removedFiles };
      delete updatedRemoved[field.key];
      this.removedFiles = updatedRemoved;
      e.target.value = '';
    },
    removeFile(field) {
      const updatedStaged = { ...this.stagedFiles };
      delete updatedStaged[field.key];
      this.stagedFiles = updatedStaged;
      this.removedFiles = { ...this.removedFiles, [field.key]: true };
      field.value = '';
      field.url = null;
      field.download_url = null;
      field.filename = null;
    },
    async save() {
      this.saving = true;
      this.errors = {};
      try {
        const formData = new FormData();
        for (const [k, v] of Object.entries(this.form)) {
          formData.append(k, typeof v === 'boolean' ? (v ? '1' : '0') : (v ?? ''));
        }
        for (const [k, file] of Object.entries(this.stagedFiles)) {
          if (file instanceof File) {
            formData.append(k, file);
          }
        }
        for (const [k, removed] of Object.entries(this.removedFiles)) {
          if (removed) {
            formData.append(`${k}_remove`, '1');
          }
        }

        const res = await axios.post(this.endpoint, formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
          },
        });

        this.message = res.data.message || `${this.title} saved successfully.`;

        // Update fields with server stored URLs and download links
        if (res.data.files) {
          for (const [k, info] of Object.entries(res.data.files)) {
            this.sections.forEach(s => {
              const f = s.fields.find(field => field.key === k);
              if (f) {
                f.value = info.value;
                f.url = info.url;
                f.download_url = info.download_url;
                f.filename = info.filename;
                f.is_image = info.is_image;
              }
            });
          }
        }

        // Saved secrets show as "saved" again, and their inputs are cleared.
        this.sections.forEach(s => s.fields.forEach(f => {
          if (f.type === 'password' || f.type === 'secret') {
            if (this.removedFiles[f.key]) f.is_set = false;
            else if (this.form[f.key]) f.is_set = true;
            this.form[f.key] = '';
          }
        }));

        this.stagedFiles = {};
        this.removedFiles = {};
        setTimeout(() => { this.message = null; }, 3500);
        return true;
      } catch (e) {
        this.errors = e.response?.data?.errors || {};
        // If an error is in another tab, switch to the first tab that has an error
        const errorKeys = Object.keys(this.errors);
        if (errorKeys.length > 0) {
          const tabIndex = this.sections.findIndex(s => s.fields.some(f => errorKeys.includes(f.key)));
          if (tabIndex !== -1) {
            this.activeTabIndex = tabIndex;
          }
        }
        return false;
      } finally {
        this.saving = false;
      }
    },
    clearSecret(field) {
      this.form[field.key] = '';
      this.removedFiles = { ...this.removedFiles, [field.key]: true };
    },
    // Test buttons save first, so they always try what is on screen.
    async runAction(action) {
      this.running = action.key;
      this.actionResult = null;
      try {
        if (!(await this.save())) return;
        const res = await axios.post(`${this.endpoint}/actions/${action.key}`);
        this.actionResult = { ok: true, text: res.data.message };
      } catch (e) {
        this.actionResult = { ok: false, text: e.response?.data?.message || 'The test failed.' };
      } finally {
        this.running = null;
      }
    },
    exportDocx(field) {
      const content = this.form[field.key] || '<p><i>No document content has been entered yet.</i></p>';
      const companyName = this.form.company_legal_name || this.form.company_trade_name || this.title;
      const regNo = this.form.company_registration_no ? `RJSC Reg No: ${this.form.company_registration_no}` : '';
      const tin = this.form.company_tin ? `TIN: ${this.form.company_tin}` : '';
      const bin = this.form.company_bin ? `BIN: ${this.form.company_bin}` : '';
      const address = this.form.company_address || '';
      const docTitle = field.label || 'Document';

      const html = `
        <!DOCTYPE html>
        <html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>
        <head>
          <meta charset='utf-8'>
          <title>${docTitle}</title>
          <style>
            @page { size: A4; margin: 2.54cm; }
            body { font-family: 'Calibri', 'Segoe UI', Arial, sans-serif; font-size: 11pt; line-height: 1.6; color: #111827; }
            h1 { font-size: 18pt; font-weight: bold; color: #0f766e; border-bottom: 2px solid #0f766e; padding-bottom: 6px; margin-bottom: 16px; }
            h2 { font-size: 14pt; font-weight: bold; color: #1f2937; margin-top: 20px; margin-bottom: 8px; }
            h3 { font-size: 12pt; font-weight: bold; color: #374151; margin-top: 14px; margin-bottom: 6px; }
            p { margin-top: 0; margin-bottom: 12px; }
            .meta-box { background: #f0fdfa; border: 1px solid #ccfbf1; padding: 12px; margin-bottom: 24px; font-size: 10pt; color: #115e59; }
            table { border-collapse: collapse; width: 100%; margin: 16px 0; }
            th, td { border: 1px solid #d1d5db; padding: 8px 12px; text-align: left; }
            th { background: #f9fafb; font-weight: bold; }
            blockquote { border-left: 4px solid #0d9488; padding-left: 12px; color: #4b5563; font-style: italic; }
          </style>
        </head>
        <body>
          <div class="meta-box">
            <strong>${companyName}</strong><br/>
            ${[regNo, tin, bin].filter(Boolean).join(' | ')}<br/>
            ${address}
          </div>
          <h1>${docTitle}</h1>
          <div class="content">${content}</div>
        </body>
        </html>
      `;

      const blob = new Blob(['\ufeff', html], { type: 'application/msword' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      const safeName = docTitle.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
      a.download = `${safeName}_${new Date().toISOString().slice(0, 10)}.doc`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    },
    exportPdf(field) {
      const content = this.form[field.key] || '<p><i>No document content has been recorded yet.</i></p>';
      const companyName = this.form.company_legal_name || this.form.company_trade_name || this.title;
      const regNo = this.form.company_registration_no ? `RJSC: ${this.form.company_registration_no}` : '';
      const tin = this.form.company_tin ? `TIN: ${this.form.company_tin}` : '';
      const bin = this.form.company_bin ? `BIN: ${this.form.company_bin}` : '';
      const address = this.form.company_address || '';
      const docTitle = field.label || 'Document';

      const win = window.open('', '_blank');
      if (!win) {
        alert('Please allow popups to open the document for PDF export.');
        return;
      }

      win.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
          <meta charset="utf-8">
          <title>${companyName} - ${docTitle}</title>
          <style>
            @page { size: A4; margin: 20mm; }
            @media print {
              body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
              .no-print { display: none !important; }
            }
            body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; font-size: 13px; line-height: 1.6; color: #1f2937; margin: 0; padding: 24px; }
            .header { border-bottom: 2px solid #0d9488; padding-bottom: 16px; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-start; }
            .company-title { font-size: 22px; font-weight: 800; color: #0f766e; }
            .company-meta { font-size: 11px; color: #6b7280; margin-top: 4px; }
            .doc-badge { background: #f0fdfa; border: 1px solid #ccfbf1; padding: 12px 16px; border-radius: 8px; margin-bottom: 24px; }
            .doc-badge h1 { font-size: 18px; font-weight: 700; color: #115e59; margin: 0; }
            .content { font-size: 13px; color: #374151; line-height: 1.7; }
            .content h1, .content h2, .content h3 { color: #111827; }
            .content p { margin-bottom: 12px; }
            .content table { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 12px; }
            .content th, .content td { border: 1px solid #e5e7eb; padding: 8px 10px; text-align: left; }
            .content th { background-color: #f9fafb; font-weight: 600; }
            .content blockquote { border-left: 4px solid #0d9488; padding-left: 12px; color: #4b5563; font-style: italic; }
            .footer { margin-top: 40px; padding-top: 16px; border-top: 1px solid #e5e7eb; font-size: 10px; color: #9ca3af; text-align: center; }
            .action-bar { position: fixed; top: 16px; right: 16px; background: white; padding: 8px 12px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); display: flex; gap: 8px; z-index: 1000; }
            .btn { background: #0d9488; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; }
            .btn:hover { background: #0f766e; }
          </style>
        </head>
        <body>
          <div class="action-bar no-print">
            <button class="btn" onclick="window.print()">Print / Save as PDF</button>
            <button class="btn" style="background:#6b7280;" onclick="window.close()">Close</button>
          </div>
          <div class="header">
            <div>
              <div class="company-title">${companyName}</div>
              <div class="company-meta">${[regNo, tin, bin].filter(Boolean).join(' • ')}</div>
              ${address ? `<div class="company-meta">${address}</div>` : ''}
            </div>
            <div style="text-align: right; font-size: 11px; color: #9ca3af;">
              Generated: ${new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })}
            </div>
          </div>
          <div class="doc-badge">
            <h1>${docTitle}</h1>
          </div>
          <div class="content">
            ${content}
          </div>
          <div class="footer">
            Official Company Documentation • ${companyName}
          </div>
          <script>
            window.onload = function() {
              setTimeout(function() { window.print(); }, 400);
            };
          <\/script>
        </body>
        </html>
      `);
      win.document.close();
    }
  },
};
</script>

<template>
  <Head :title="title" />

  <div class="w-full space-y-6">
    <!-- Top Action Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-gray-100">
      <div>
        <h1 class="text-2xl font-black text-gray-900 tracking-tight capitalize">{{ title }}</h1>
        <p v-if="subtitle" class="text-gray-500 text-xs sm:text-sm mt-0.5">{{ subtitle }}</p>
      </div>

      <div class="flex items-center gap-3">
        <!-- Success message indicator -->
        <transition
          enter-active-class="transition duration-200 ease-out"
          enter-from-class="opacity-0 translate-y-1"
          enter-to-class="opacity-100 translate-y-0"
          leave-active-class="transition duration-150 ease-in"
          leave-from-class="opacity-100 translate-y-0"
          leave-to-class="opacity-0 translate-y-1"
        >
          <div v-if="message" class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-teal-50 border border-teal-200 text-teal-700 text-xs font-semibold shadow-sm">
            <Check :size="15" class="text-teal-600" />
            <span>{{ message }}</span>
          </div>
        </transition>

        <!-- Save Button -->
        <button
          type="button"
          @click="save"
          :disabled="saving"
          class="flex items-center gap-2 px-5 py-2.5 bg-teal-600 hover:bg-teal-700 active:scale-95 text-white font-semibold text-sm rounded-xl shadow-sm hover:shadow transition disabled:opacity-50 cursor-pointer"
        >
          <Save :size="16" :class="{ 'animate-spin': saving }" />
          <span>{{ saving ? 'Saving…' : 'Save Changes' }}</span>
          <span class="hidden md:inline-block text-[10px] text-teal-200 bg-teal-700/60 px-1.5 py-0.5 rounded font-mono">⌘S</span>
        </button>
      </div>
    </div>

    <!-- Error Alert if any errors exist -->
    <div v-if="totalErrors > 0" class="flex items-center gap-3 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
      <AlertCircle :size="18" class="text-red-500 shrink-0" />
      <div>
        <p class="font-semibold">Please correct {{ totalErrors }} error{{ totalErrors > 1 ? 's' : '' }} before saving:</p>
        <ul class="text-xs list-disc list-inside mt-0.5 space-y-0.5 text-red-600">
          <li v-for="(errList, fieldKey) in errors" :key="fieldKey">{{ errList[0] }}</li>
        </ul>
      </div>
    </div>

    <!-- Navigation Tabs (Always Visible) -->
    <div v-if="sections.length > 1" class="flex items-center gap-2 border-b border-gray-200 overflow-x-auto pb-1 scrollbar-hide">
      <button
        v-for="(section, idx) in sections"
        :key="section.title"
        type="button"
        @click="activeTabIndex = idx"
        class="group relative flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition whitespace-nowrap cursor-pointer"
        :class="[
          activeTabIndex === idx
            ? 'bg-teal-600 text-white shadow-sm ring-2 ring-teal-600/20'
            : 'bg-white hover:bg-gray-100 text-gray-700 border border-gray-200/80 shadow-xs'
        ]"
      >
        <component
          :is="getSectionIcon(section.title)"
          :size="16"
          :class="activeTabIndex === idx ? 'text-white' : 'text-gray-400 group-hover:text-gray-600'"
        />
        <span>{{ section.title }}</span>

        <!-- Error badge on tab -->
        <span
          v-if="sectionHasError(section)"
          class="h-2 w-2 rounded-full bg-red-500 animate-pulse ml-0.5"
          title="Contains validation errors"
        ></span>

        <!-- Field count pill -->
        <span
          class="text-[10px] px-1.5 py-0.5 rounded-md font-mono"
          :class="activeTabIndex === idx ? 'bg-teal-700 text-teal-100' : 'bg-gray-100 text-gray-500'"
        >
          {{ section.fields.length }}
        </span>
      </button>
    </div>

    <!-- Main Content Cards -->
    <form @submit.prevent="save" class="w-full space-y-6">
      <section
        v-if="activeSection"
        :key="activeSection.title"
        class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 sm:p-7 transition-all"
      >
        <!-- Section Header -->
        <div class="flex items-center justify-between pb-4 mb-5 border-b border-gray-100">
          <div class="flex items-center gap-2.5">
            <div class="p-2 rounded-xl bg-teal-50 text-teal-600 border border-teal-100">
              <component :is="getSectionIcon(activeSection.title)" :size="20" />
            </div>
            <div>
              <h2 class="text-lg font-bold text-gray-900 tracking-tight">{{ activeSection.title }}</h2>
              <p class="text-xs text-gray-400 mt-0.5">{{ activeSection.fields.length }} configuration fields</p>
            </div>
          </div>
          <div v-if="activeSection.actions?.length" class="flex items-center gap-2">
            <button
              v-for="action in activeSection.actions"
              :key="action.key"
              type="button"
              @click="runAction(action)"
              :disabled="running !== null"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-teal-50 text-teal-700 text-xs font-semibold border border-teal-200 shadow-2xs transition disabled:opacity-50 cursor-pointer"
            >
              <Play :size="13" />
              <span>{{ running === action.key ? 'Working…' : action.label }}</span>
            </button>
          </div>
        </div>

        <div
          v-if="actionResult"
          class="mb-5 flex items-start gap-2 p-3 rounded-xl text-sm border"
          :class="actionResult.ok ? 'bg-teal-50 border-teal-200 text-teal-800' : 'bg-red-50 border-red-200 text-red-700'"
        >
          <Check v-if="actionResult.ok" :size="16" class="mt-0.5 shrink-0" />
          <AlertCircle v-else :size="16" class="mt-0.5 shrink-0" />
          <span class="break-words min-w-0">{{ actionResult.text }}</span>
        </div>

        <!-- Form Fields Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          <div
            v-for="field in activeSection.fields"
            :key="field.key"
            :class="[
              field.type === 'richtext' || field.type === 'textarea' || field.type === 'file' || field.type === 'image' || field.type === 'secret'
                ? 'col-span-1 md:col-span-2 lg:col-span-3'
                : 'col-span-1'
            ]"
            class="flex flex-col"
          >
            <!-- Boolean Switch -->
            <label v-if="field.type === 'boolean'" class="flex items-center gap-3 cursor-pointer py-3 px-4 rounded-xl border border-gray-200 hover:border-gray-300 bg-gray-50/50 transition">
              <input v-model="form[field.key]" type="checkbox" class="h-4 w-4 text-teal-600 rounded border-gray-300 focus:ring-teal-500" />
              <div>
                <span class="text-sm font-semibold text-gray-800">{{ field.label }}</span>
                <p v-if="field.help" class="text-xs text-gray-400 mt-0.5">{{ field.help }}</p>
              </div>
            </label>

            <!-- Image picked from the media library -->
            <div v-else-if="field.type === 'image'" class="space-y-2">
              <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">{{ field.label }}</label>
              <ImageInput v-model="form[field.key]" :title="`Choose ${field.label.toLowerCase()}`" :help="field.help || ''" preview-class="h-24 w-40" />
            </div>

            <!-- Rich Text Legal Document Field with DOCX & PDF Export -->
            <div v-else-if="field.type === 'richtext'" class="space-y-2">
              <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-gradient-to-r from-teal-50/70 to-slate-50 border border-teal-100 rounded-xl p-3">
                <div class="flex items-center gap-2.5">
                  <div class="p-1.5 rounded-lg bg-teal-600 text-white shadow-xs">
                    <FileText :size="16" />
                  </div>
                  <div>
                    <h3 class="text-sm font-bold text-gray-900">{{ field.label }}</h3>
                    <p v-if="field.help" class="text-xs text-gray-500">{{ field.help }}</p>
                  </div>
                </div>

                <!-- Export Action Buttons -->
                <div class="flex items-center gap-2 self-start sm:self-auto">
                  <button
                    type="button"
                    @click="exportDocx(field)"
                    class="group inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-teal-50 text-teal-700 hover:text-teal-800 text-xs font-semibold border border-teal-200 hover:border-teal-300 shadow-xs transition cursor-pointer"
                    title="Download document as Word DOCX (.doc)"
                  >
                    <Download :size="13" class="text-teal-600 group-hover:scale-110 transition-transform" />
                    <span>Export DOCX</span>
                  </button>

                  <button
                    type="button"
                    @click="exportPdf(field)"
                    class="group inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-indigo-50 text-indigo-700 hover:text-indigo-800 text-xs font-semibold border border-indigo-200 hover:border-indigo-300 shadow-xs transition cursor-pointer"
                    title="Open print view to save or print as PDF"
                  >
                    <Printer :size="13" class="text-indigo-600 group-hover:scale-110 transition-transform" />
                    <span>Export PDF</span>
                  </button>
                </div>
              </div>

              <!-- Rich Text Editor -->
              <RichTextEditor v-model="form[field.key]" />
            </div>

            <!-- Scanned Document File Upload & Download Field -->
            <div v-else-if="field.type === 'file'" class="space-y-2">
              <div class="flex items-center justify-between">
                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">
                  {{ field.label }}
                </label>
                <span v-if="field.value && !stagedFiles[field.key]" class="text-[11px] font-semibold text-teal-700 bg-teal-50 px-2 py-0.5 rounded-full border border-teal-200">
                  Document Stored
                </span>
                <span v-else-if="stagedFiles[field.key]" class="text-[11px] font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200 animate-pulse">
                  Staged (Click Save)
                </span>
              </div>
              <p v-if="field.help" class="text-xs text-gray-500 leading-normal">{{ field.help }}</p>

              <!-- Existing Stored File OR Newly Staged File Card -->
              <div
                v-if="field.value || stagedFiles[field.key]"
                class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl border transition shadow-2xs"
                :class="stagedFiles[field.key] ? 'border-amber-300 bg-amber-50/40' : 'border-teal-200 bg-teal-50/30'"
              >
                <div class="flex items-center gap-3 min-w-0">
                  <div
                    class="p-2.5 rounded-xl shrink-0 text-white shadow-xs"
                    :class="stagedFiles[field.key] ? 'bg-amber-600' : 'bg-teal-600'"
                  >
                    <UploadCloud v-if="stagedFiles[field.key]" :size="18" />
                    <FileCheck v-else :size="18" />
                  </div>
                  <div class="min-w-0">
                    <p class="text-xs sm:text-sm font-bold text-gray-900 truncate">
                      {{ stagedFiles[field.key] ? stagedFiles[field.key].name : (field.filename || 'Scanned Document') }}
                    </p>
                    <p class="text-[11px] text-gray-500 mt-0.5 flex items-center gap-1.5">
                      <span v-if="stagedFiles[field.key]" class="text-amber-700 font-medium">
                        {{ (stagedFiles[field.key].size / 1024 / 1024).toFixed(2) }} MB &bull; Will be saved to company profile on clicking Save
                      </span>
                      <span v-else class="text-teal-700 font-medium">
                        Stored scanned file &bull; Ready for view & download
                      </span>
                    </p>
                  </div>
                </div>

                <!-- Action Buttons: View, Download, Replace, Remove -->
                <div class="flex items-center gap-1.5 shrink-0 flex-wrap">
                  <!-- View Scanned File in new tab -->
                  <a
                    v-if="field.url && !stagedFiles[field.key]"
                    :href="field.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-gray-100 text-gray-700 text-xs font-semibold border border-gray-200 shadow-2xs transition"
                    title="Open document in new tab"
                  >
                    <ExternalLink :size="13" class="text-gray-500" />
                    <span>View</span>
                  </a>

                  <!-- Download Scanned File -->
                  <a
                    v-if="field.download_url && !stagedFiles[field.key]"
                    :href="field.download_url"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold shadow-xs transition"
                    title="Download scanned file to computer"
                  >
                    <Download :size="13" />
                    <span>Download</span>
                  </a>

                  <!-- Replace File -->
                  <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-teal-50 text-teal-700 text-xs font-semibold border border-teal-200 hover:border-teal-300 shadow-2xs transition cursor-pointer">
                    <Upload :size="13" />
                    <span>{{ stagedFiles[field.key] ? 'Change File' : 'Replace File' }}</span>
                    <input
                      type="file"
                      class="hidden"
                      accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"
                      @change="handleFileSelect($event, field)"
                    />
                  </label>

                  <!-- Remove Stored or Staged File -->
                  <button
                    type="button"
                    @click="removeFile(field)"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-white hover:bg-red-50 text-red-600 text-xs font-semibold border border-red-200 hover:border-red-300 shadow-2xs transition cursor-pointer"
                    title="Remove scanned file"
                  >
                    <Trash2 :size="13" />
                    <span>Remove</span>
                  </button>
                </div>
              </div>

              <!-- Empty State Upload Dropzone -->
              <label
                v-else
                class="group relative flex flex-col items-center justify-center p-5 border-2 border-dashed border-gray-200 hover:border-teal-500 rounded-xl bg-gray-50/50 hover:bg-teal-50/20 transition cursor-pointer text-center"
              >
                <div class="flex items-center gap-2 text-gray-500 group-hover:text-teal-700 transition">
                  <div class="p-2 rounded-lg bg-white group-hover:bg-teal-100 text-gray-400 group-hover:text-teal-700 shadow-2xs transition">
                    <UploadCloud :size="18" />
                  </div>
                  <span class="text-xs font-semibold text-gray-700 group-hover:text-teal-700">Choose or drag scanned document file</span>
                </div>
                <p class="text-[11px] text-gray-400 mt-1">Accepts PDF, JPG, PNG, WEBP, DOCX (up to 25MB)</p>
                <input
                  type="file"
                  class="hidden"
                  accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"
                  @change="handleFileSelect($event, field)"
                />
              </label>
            </div>

            <!-- Standard Inputs -->
            <template v-else>
              <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">
                {{ field.label }}
              </label>

              <!-- Secrets: never sent back; blank keeps the saved value -->
              <template v-if="field.type === 'password' || field.type === 'secret'">
                <textarea
                  v-if="field.type === 'secret'"
                  v-model="form[field.key]"
                  rows="4"
                  autocomplete="off"
                  spellcheck="false"
                  class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-xs font-mono outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100 bg-white transition shadow-xs resize-y placeholder:text-gray-400"
                  :placeholder="field.is_set && !removedFiles[field.key] ? 'Saved. Paste a new value to replace it.' : 'Paste here'"
                ></textarea>
                <input
                  v-else
                  v-model="form[field.key]"
                  type="password"
                  autocomplete="new-password"
                  class="w-full rounded-xl border border-gray-200 px-3.5 py-2 text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100 bg-white transition shadow-xs placeholder:text-gray-400"
                  :placeholder="field.is_set && !removedFiles[field.key] ? '•••••••• saved' : ''"
                />
                <div class="mt-1 flex items-start justify-between gap-2">
                  <p v-if="field.help" class="text-[11px] text-gray-400 leading-normal">{{ field.help }}</p>
                  <button
                    v-if="field.is_set && !removedFiles[field.key]"
                    type="button"
                    @click="clearSecret(field)"
                    class="shrink-0 text-[11px] font-semibold text-red-600 hover:underline cursor-pointer"
                  >Clear</button>
                  <span v-else-if="removedFiles[field.key]" class="shrink-0 text-[11px] font-semibold text-amber-700">Cleared on save</span>
                </div>
              </template>

              <!-- Select -->
              <select
                v-else-if="field.type === 'select'"
                v-model="form[field.key]"
                class="w-full rounded-xl border border-gray-200 px-3.5 py-2 text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100 bg-white transition shadow-xs"
              >
                <option v-for="option in field.options" :key="option.value" :value="option.value">{{ option.label }}</option>
              </select>

              <!-- Textarea -->
              <textarea
                v-else-if="field.type === 'textarea'"
                v-model="form[field.key]"
                rows="3"
                class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100 bg-white transition shadow-xs resize-y placeholder:text-gray-400"
                :placeholder="field.help || field.label"
              ></textarea>

              <!-- Text, Number, Date, Datetime Inputs -->
              <input
                v-else
                v-model="form[field.key]"
                :type="field.type === 'datetime' ? 'datetime-local' : field.type"
                step="any"
                class="w-full rounded-xl border border-gray-200 px-3.5 py-2 text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100 bg-white transition shadow-xs placeholder:text-gray-400"
                :placeholder="field.help || ''"
              />

              <p v-if="field.help && !['textarea', 'password', 'secret'].includes(field.type)" class="mt-1 text-[11px] text-gray-400 leading-normal">{{ field.help }}</p>
            </template>

            <!-- Error message for field -->
            <p v-if="errors[field.key]" class="mt-1 text-xs text-red-500 font-medium flex items-center gap-1">
              <AlertCircle :size="12" />
              <span>{{ errors[field.key][0] }}</span>
            </p>
          </div>
        </div>
      </section>

      <!-- Bottom Sticky Save Bar -->
      <div class="sticky bottom-4 z-20 flex items-center justify-between p-4 bg-white/95 backdrop-blur-md rounded-2xl border border-gray-200 shadow-lg">
        <div class="flex items-center gap-2">
          <span class="text-xs text-gray-500 font-medium">Quick Tip: Use <kbd class="px-1.5 py-0.5 text-[10px] font-mono bg-gray-100 rounded border border-gray-300">⌘S</kbd> or <kbd class="px-1.5 py-0.5 text-[10px] font-mono bg-gray-100 rounded border border-gray-300">Ctrl+S</kbd> to save anytime.</span>
        </div>

        <div class="flex items-center gap-3">
          <span v-if="message" class="text-xs font-semibold text-teal-600 flex items-center gap-1">
            <Check :size="15" /> {{ message }}
          </span>

          <button
            type="submit"
            :disabled="saving"
            class="px-6 py-2.5 bg-teal-600 hover:bg-teal-700 text-white font-semibold text-sm rounded-xl shadow-sm hover:shadow transition disabled:opacity-50 flex items-center gap-2 cursor-pointer"
          >
            <Save :size="16" :class="{ 'animate-spin': saving }" />
            <span>{{ saving ? 'Saving…' : 'Save Changes' }}</span>
          </button>
        </div>
      </div>
    </form>
  </div>
</template>
