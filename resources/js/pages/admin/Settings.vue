<script>
import axios from 'axios';
import MediaPicker from '@/components/admin/media/MediaPicker.vue';
import { Save, Globe, Phone, Mail, MapPin, Share2, Image as ImageIcon, Upload, Trash2, Check, AlertCircle, MessageCircle, MessageSquare, Building2, Landmark } from '@lucide/vue';

export default {
  components: { Save, Globe, Phone, Mail, MapPin, Share2, ImageIcon, Upload, Trash2, Check, AlertCircle, MessageCircle, MessageSquare, Building2, Landmark, MediaPicker },

  props: {
    settings: {
      type: Object,
      default: () => ({})
    },
    siteLogoUrl: {
      type: String,
      default: null
    },
    siteFaviconUrl: {
      type: String,
      default: null
    }
  },

  data() {
    return {
      form: {
        site_name: '',
        site_tagline: '',
        contact_address: '',
        contact_phone: '',
        contact_email: '',
        facebook_url: '',
        youtube_url: '',
        instagram_url: '',
        tiktok_url: '',
        whatsapp_number: '',
        whatsapp_message: 'Hello! I would like to inquire about products on China Wholesale Group.',
        enable_whatsapp_button: '1',
        tawk_property_id: '',
        tawk_widget_id: 'default',
        tawk_direct_chat_link: '',
        enable_tawk_to: '1',
        company_legal_name: '',
        company_trade_name: '',
        company_type: '',
        company_registration_no: '',
        company_form_xii: '',
        company_moa_aoa: '',
        company_trade_license: '',
        company_tin: '',
        company_bin: '',
        company_duns: '',
        company_iso: '',
        company_directors_nid: '',
        company_directors_tin: '',
        company_directors_images: '',
        company_bank_resolution: '',
        company_bank_name: '',
        company_bank_account_name: '',
        company_bank_account_no: '',
        company_bank_branch: '',
        company_bank_routing_no: '',
        company_bank_swift: '',
        company_bank_purposes: '',
      },
      logoPath: null,
      logoPreview: this.siteLogoUrl || null,
      removeLogo: false,
      faviconPath: null,
      pickerFor: null,
      faviconPreview: this.siteFaviconUrl || null,
      removeFavicon: false,
      loading: false,
      saving: false,
      success: false,
      error: null,
    };
  },

  mounted() {
    if (this.settings && Object.keys(this.settings).length > 0) {
      Object.assign(this.form, this.settings);
    } else {
      this.fetchSettings();
    }
  },

  methods: {
    async fetchSettings() {
      this.loading = true;
      try {
        const { data } = await axios.get('/admin/settings', {
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        Object.assign(this.form, data);
        if (data.site_logo_url) {
          this.logoPreview = data.site_logo_url;
        }
        if (data.site_favicon_url) {
          this.faviconPreview = data.site_favicon_url;
        }
      } catch (e) {
        this.error = 'Failed to load settings.';
      } finally {
        this.loading = false;
      }
    },

    onPicked([item]) {
      if (this.pickerFor === 'logo') {
        this.logoPath = item.path;
        this.logoPreview = item.url;
        this.removeLogo = false;
      } else {
        this.faviconPath = item.path;
        this.faviconPreview = item.url;
        this.removeFavicon = false;
      }
    },

    deleteLogo() {
      this.logoPath = null;
      this.logoPreview = null;
      this.removeLogo = true;
    },

    deleteFavicon() {
      this.faviconPath = null;
      this.faviconPreview = null;
      this.removeFavicon = true;
    },

    async save() {
      this.saving = true;
      this.success = false;
      this.error = null;

      try {
        const formData = new FormData();
        const fileKeys = ['site_logo', 'site_favicon', 'site_logo_url', 'site_favicon_url'];
        Object.keys(this.form).forEach(key => {
          if (fileKeys.includes(key)) return;
          formData.append(key, this.form[key] ?? '');
        });

        if (this.logoPath) {
          formData.append('site_logo', this.logoPath);
        }
        if (this.removeLogo) {
          formData.append('remove_logo', '1');
        }

        if (this.faviconPath) {
          formData.append('site_favicon', this.faviconPath);
        }
        if (this.removeFavicon) {
          formData.append('remove_favicon', '1');
        }

        const response = await axios.post('/admin/settings', formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
          }
        });

        if (response.data.site_logo_url !== undefined) {
          this.logoPreview = response.data.site_logo_url;
        }
        if (response.data.site_favicon_url !== undefined) {
          this.faviconPreview = response.data.site_favicon_url;
        }

        this.logoPath = null;
        this.faviconPath = null;
        this.removeLogo = false;
        this.removeFavicon = false;

        this.success = true;
        setTimeout(() => (this.success = false), 3500);
      } catch (e) {
        this.error = e.response?.data?.message || 'Failed to save settings.';
      } finally {
        this.saving = false;
      }
    }
  }
}
</script>

<template>
  <div class="p-6 max-w-4xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Site Settings</h1>
        <p class="text-sm text-gray-500 mt-0.5">Manage your site branding, logo, favicon, and contact info</p>
      </div>
      <button
        @click="save"
        :disabled="saving"
        class="flex items-center justify-center gap-2 bg-teal-700 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-teal-800 transition shadow-xs disabled:opacity-60 cursor-pointer"
      >
        <Save :size="16" />
        {{ saving ? 'Saving...' : 'Save Settings' }}
      </button>
    </div>

    <!-- Success / Error banners -->
    <div v-if="success" class="mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-sm font-semibold flex items-center gap-2">
      <Check :size="18" class="text-emerald-600" />
      <span>Settings and branding assets saved successfully!</span>
    </div>
    <div v-if="error" class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm font-semibold flex items-center gap-2">
      <AlertCircle :size="18" class="text-red-500" />
      <span>{{ error }}</span>
    </div>

    <div v-if="loading" class="space-y-4">
      <div v-for="i in 6" :key="i" class="h-16 bg-gray-100 rounded-xl animate-pulse" />
    </div>

    <div v-else class="space-y-8">

      <!-- Branding & Logo Section -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-xs p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-1 flex items-center gap-2">
          <ImageIcon :size="18" class="text-teal-600" /> Site Logo &amp; Favicon
        </h2>
        <p class="text-xs text-gray-500 mb-6">Upload your store branding assets shown in header, navigation, and browser tabs.</p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
          
          <!-- Site Logo Box -->
          <div class="flex flex-col">
            <label class="block text-sm font-semibold text-gray-700 mb-2">Site Logo</label>
            
            <div class="border-2 border-dashed border-gray-200 rounded-xl p-4 bg-gray-50/50 flex flex-col items-center justify-center min-h-[160px] text-center relative group">
              <!-- Logo Preview -->
              <div v-if="logoPreview" class="w-full flex flex-col items-center justify-center py-2">
                <div class="bg-white p-3 rounded-lg border border-gray-100 shadow-xs max-h-24 flex items-center justify-center max-w-full overflow-hidden">
                  <img :src="logoPreview" alt="Site Logo" class="max-h-20 w-auto object-contain" />
                </div>
                <div class="flex items-center gap-2 mt-3">
                  <button
                    type="button"
                    @click="pickerFor = 'logo'"
                    class="text-xs text-teal-700 font-semibold hover:underline cursor-pointer"
                  >
                    Change Logo
                  </button>
                  <span class="text-gray-300">&bull;</span>
                  <button
                    type="button"
                    @click="deleteLogo"
                    class="text-xs text-red-600 font-semibold hover:underline cursor-pointer"
                  >
                    Remove
                  </button>
                </div>
              </div>

              <!-- Upload Placeholder -->
              <div v-else class="flex flex-col items-center justify-center py-4 cursor-pointer" @click="pickerFor = 'logo'">
                <div class="w-12 h-12 rounded-full bg-teal-50 text-teal-600 flex items-center justify-center mb-2">
                  <Upload :size="20" />
                </div>
                <span class="text-xs font-bold text-teal-700 hover:text-teal-800">Choose Site Logo</span>
                <span class="text-[11px] text-gray-400 mt-0.5">Upload new or pick from the media library</span>
              </div>

            </div>
            <p class="text-[11px] text-gray-500 mt-2">Recommended: 240&times;60px. PNG, SVG, JPG or WebP (max 2MB).</p>
          </div>

          <!-- Site Favicon Box -->
          <div class="flex flex-col">
            <label class="block text-sm font-semibold text-gray-700 mb-2">Browser Favicon</label>
            
            <div class="border-2 border-dashed border-gray-200 rounded-xl p-4 bg-gray-50/50 flex flex-col items-center justify-center min-h-[160px] text-center relative group">
              <!-- Favicon Preview -->
              <div v-if="faviconPreview" class="w-full flex flex-col items-center justify-center py-2">
                <!-- Browser Tab Mockup -->
                <div class="bg-gray-200 px-3 py-1.5 rounded-t-lg flex items-center gap-2 text-xs text-gray-600 shadow-xs border border-gray-300">
                  <img :src="faviconPreview" alt="Favicon" class="w-4 h-4 object-contain rounded-xs" />
                  <span class="truncate max-w-[120px] font-medium text-[11px]">{{ form.site_name || 'China Wholesale Group' }}</span>
                </div>
                <div class="flex items-center gap-2 mt-3">
                  <button
                    type="button"
                    @click="pickerFor = 'favicon'"
                    class="text-xs text-teal-700 font-semibold hover:underline cursor-pointer"
                  >
                    Change Favicon
                  </button>
                  <span class="text-gray-300">&bull;</span>
                  <button
                    type="button"
                    @click="deleteFavicon"
                    class="text-xs text-red-600 font-semibold hover:underline cursor-pointer"
                  >
                    Remove
                  </button>
                </div>
              </div>

              <!-- Upload Placeholder -->
              <div v-else class="flex flex-col items-center justify-center py-4 cursor-pointer" @click="pickerFor = 'favicon'">
                <div class="w-12 h-12 rounded-full bg-teal-50 text-teal-600 flex items-center justify-center mb-2">
                  <Upload :size="20" />
                </div>
                <span class="text-xs font-bold text-teal-700 hover:text-teal-800">Choose Favicon</span>
                <span class="text-[11px] text-gray-400 mt-0.5">Upload new or pick from the media library</span>
              </div>

            </div>
            <p class="text-[11px] text-gray-500 mt-2">Recommended: 32&times;32px or 64&times;64px. ICO, PNG, or SVG (max 1MB).</p>
          </div>

        </div>
      </div>

      <!-- General Info -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-xs p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-5 flex items-center gap-2">
          <Globe :size="18" class="text-teal-600" /> General Info
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Site Name</label>
            <input v-model="form.site_name" type="text" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Tagline</label>
            <input v-model="form.site_tagline" type="text" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
          </div>
        </div>
      </div>

      <!-- Contact Info -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-xs p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-5 flex items-center gap-2">
          <Phone :size="18" class="text-teal-600" /> Contact Information
        </h2>
        <div class="grid grid-cols-1 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><MapPin :size="14" class="inline mr-1" /> Address</label>
            <textarea v-model="form.contact_address" rows="2" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400 resize-none" />
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"><Phone :size="14" class="inline mr-1" /> Phone</label>
              <input v-model="form.contact_phone" type="text" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"><Mail :size="14" class="inline mr-1" /> Email</label>
              <input v-model="form.contact_email" type="email" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
            </div>
          </div>
        </div>
      </div>

      <!-- Live Chat & WhatsApp Integration (Tawk.to) -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-xs p-6">
        <div class="mb-5">
          <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
            <MessageCircle :size="18" class="text-teal-600" /> Live Chat & WhatsApp
          </h2>
          <p class="text-xs text-gray-500 mt-1">Configure floating customer support buttons and Tawk.to live chat widget on the storefront.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- WhatsApp Card -->
          <div class="bg-emerald-50/40 border border-emerald-100 rounded-xl p-5 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-emerald-100/80">
              <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-[#25D366] text-white flex items-center justify-center font-bold text-xs shadow-xs">WA</span>
                <div>
                  <h3 class="font-bold text-gray-800 text-sm">WhatsApp Button</h3>
                  <p class="text-[11px] text-gray-500">Floating contact button</p>
                </div>
              </div>
              <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" v-model="form.enable_whatsapp_button" true-value="1" false-value="0" class="sr-only peer" />
                <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-600"></div>
              </label>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-700 mb-1">WhatsApp Number</label>
              <input
                v-model="form.whatsapp_number"
                type="text"
                placeholder="+8801XXXXXXXXX"
                class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-400"
              />
              <p class="text-[11px] text-gray-400 mt-1">Include country code (e.g. +8801700000000)</p>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-700 mb-1">Default Pre-filled Message</label>
              <textarea
                v-model="form.whatsapp_message"
                rows="2"
                placeholder="Hello! I would like to inquire about products on China Wholesale Group."
                class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-400 resize-none"
              ></textarea>
            </div>
          </div>

          <!-- Tawk.to Card -->
          <div class="bg-teal-50/40 border border-teal-100 rounded-xl p-5 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-teal-100/80">
              <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-[#03A84E] text-white flex items-center justify-center font-bold text-xs shadow-xs">TK</span>
                <div>
                  <h3 class="font-bold text-gray-800 text-sm">Tawk.to Live Chat</h3>
                  <p class="text-[11px] text-gray-500">Live chat widget</p>
                </div>
              </div>
              <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" v-model="form.enable_tawk_to" true-value="1" false-value="0" class="sr-only peer" />
                <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-teal-600"></div>
              </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Property ID</label>
                <input
                  v-model="form.tawk_property_id"
                  type="text"
                  placeholder="e.g. 64a1b2c3d4..."
                  class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400"
                />
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Widget ID</label>
                <input
                  v-model="form.tawk_widget_id"
                  type="text"
                  placeholder="default"
                  class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400"
                />
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-700 mb-1">Direct Chat Link (Optional Fallback)</label>
              <input
                v-model="form.tawk_direct_chat_link"
                type="text"
                placeholder="https://tawk.to/chat/your_property_id/default"
                class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400"
              />
              <p class="text-[11px] text-gray-400 mt-1">If Property ID is set, the widget embeds automatically on the site.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Company Documents & Bank Account Settings -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-xs p-6">
        <div class="flex items-center justify-between mb-5">
          <div>
            <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
              <Landmark :size="18" class="text-teal-600" /> Company Corporate & Bank Details
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">RJSC incorporation, regulatory IDs, directors info, and company bank accounts stored in settings.</p>
          </div>
        </div>

        <div class="space-y-6">
          <!-- Corporate Documentation & Registrations -->
          <div class="bg-gray-50/70 border border-gray-200 rounded-xl p-5">
            <h3 class="font-bold text-gray-800 text-sm mb-3 flex items-center gap-2">
              <Building2 :size="16" class="text-teal-600" /> Regulatory & Legal Documentation
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Certificate of Incorporation from RJSC</label>
                <input v-model="form.company_registration_no" type="text" placeholder="e.g. C-123456/2022" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Company e-TIN</label>
                <input v-model="form.company_tin" type="text" placeholder="e.g. 123456789012" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">VAT BIN</label>
                <input v-model="form.company_bin" type="text" placeholder="e.g. 000123456-0101" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Trade License No.</label>
                <input v-model="form.company_trade_license" type="text" placeholder="e.g. TRAD/DNCC/123456/2024" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">DUNS Number</label>
                <input v-model="form.company_duns" type="text" placeholder="e.g. 12-345-6789" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">ISO Certification</label>
                <input v-model="form.company_iso" type="text" placeholder="e.g. ISO 9001:2015, ISO 27001" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
              </div>
              <div class="sm:col-span-2 lg:col-span-1.5">
                <label class="block text-xs font-semibold text-gray-700 mb-1">Form XII (RJSC Directors List)</label>
                <textarea v-model="form.company_form_xii" rows="2" placeholder="Form XII filing reference, date, and listed directors" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400 resize-none"></textarea>
              </div>
              <div class="sm:col-span-2 lg:col-span-1.5">
                <label class="block text-xs font-semibold text-gray-700 mb-1">Company Memorandum & Article of Association (MOA / AOA)</label>
                <textarea v-model="form.company_moa_aoa" rows="2" placeholder="MOA & AOA certified registration and key object clauses" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400 resize-none"></textarea>
              </div>
            </div>
          </div>

          <!-- Directors Governance & Bank Resolution -->
          <div class="bg-gray-50/70 border border-gray-200 rounded-xl p-5">
            <h3 class="font-bold text-gray-800 text-sm mb-3">Directors & Board Governance</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">NID of Directors</label>
                <textarea v-model="form.company_directors_nid" rows="2" placeholder="Director names and National ID numbers" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400 resize-none"></textarea>
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">TIN of Directors</label>
                <textarea v-model="form.company_directors_tin" rows="2" placeholder="Individual e-TIN numbers of directors" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400 resize-none"></textarea>
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Passport Size Images of Directors / Photo Records</label>
                <textarea v-model="form.company_directors_images" rows="2" placeholder="Director photos references, archive paths, or verification notes" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400 resize-none"></textarea>
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Resolution of Banking Account Opening</label>
                <textarea v-model="form.company_bank_resolution" rows="2" placeholder="Board meeting resolution date, authorized signatories, and operating limits" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400 resize-none"></textarea>
              </div>
            </div>
          </div>

          <!-- Company Bank Account & Purposes -->
          <div class="bg-teal-50/40 border border-teal-100 rounded-xl p-5">
            <h3 class="font-bold text-gray-800 text-sm mb-3 flex items-center gap-2">
              <Landmark :size="16" class="text-teal-600" /> Company Bank Account Infos & Purposes
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Bank Name</label>
                <input v-model="form.company_bank_name" type="text" placeholder="e.g. City Bank, Dutch-Bangla Bank, HSBC" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Account Name (Beneficiary)</label>
                <input v-model="form.company_bank_account_name" type="text" placeholder="Official legal account title" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Account Number</label>
                <input v-model="form.company_bank_account_no" type="text" placeholder="e.g. 1501234567890001" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Branch Name</label>
                <input v-model="form.company_bank_branch" type="text" placeholder="e.g. Gulshan Branch, Dhaka" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Routing Number</label>
                <input v-model="form.company_bank_routing_no" type="text" placeholder="e.g. 225261789" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">SWIFT / BIC Code</label>
                <input v-model="form.company_bank_swift" type="text" placeholder="e.g. CIBLBDDH" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400" />
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-700 mb-1">Bank Account Purpose(s)</label>
              <textarea v-model="form.company_bank_purposes" rows="2" placeholder="e.g. Primary operational account, China supplier LC / TT settlements, B2B wholesale client receipts, customs duty payments" class="w-full bg-white border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400 resize-none"></textarea>
            </div>
          </div>
        </div>
      </div>

      <!-- Social Links -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-xs p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-5 flex items-center gap-2">
          <Share2 :size="18" class="text-teal-600" /> Social Links
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div v-for="field in [
            { key: 'facebook_url', label: 'Facebook URL', placeholder: 'https://facebook.com/yourpage' },
            { key: 'youtube_url', label: 'YouTube URL', placeholder: 'https://youtube.com/@yourchannel' },
            { key: 'instagram_url', label: 'Instagram URL', placeholder: 'https://instagram.com/yourprofile' },
            { key: 'tiktok_url', label: 'TikTok URL', placeholder: 'https://tiktok.com/@yourprofile' },
          ]" :key="field.key">
            <label class="block text-sm font-medium text-gray-700 mb-1">{{ field.label }}</label>
            <input
              v-model="form[field.key]"
              type="text"
              :placeholder="field.placeholder"
              class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400"
            />
          </div>
        </div>
      </div>

    </div>

    <MediaPicker
      :open="pickerFor !== null"
      @update:open="open => { if (!open) pickerFor = null }"
      :title="pickerFor === 'logo' ? 'Choose site logo' : 'Choose favicon'"
      @select="onPicked"
    />
  </div>
</template>
