<script>
import { Head, useForm, router } from '@inertiajs/vue3';
import { User, Lock, Mail, Phone, ShieldCheck, Camera, KeyRound } from '@lucide/vue';
import MediaPicker from '@/components/admin/media/MediaPicker.vue';

export default {
  name: 'AdminProfile',
  components: { Head, User, Lock, Mail, Phone, ShieldCheck, Camera, KeyRound, MediaPicker },
  props: {
    profile: { type: Object, default: () => ({}) },
    twoFactor: { type: Object, default: () => ({}) },
  },
  data() {
    return {
      activeTab: 'personal',
      avatarUploading: false,
      avatarError: null,
      avatarPicker: false,
      profileSaved: false,
      passwordSaved: false,
      profileForm: useForm({
        name: this.profile.name || '',
        email: this.profile.email || '',
        phone: this.profile.phone || '',
      }),
      passwordForm: useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
      }),
      // 2FA: which password prompt is open ('enable' | 'disable' | 'regenerate' | null)
      tfaAction: null,
      tfaPasswordForm: useForm({ password: '' }),
      tfaConfirmForm: useForm({ code: '' }),
    };
  },
  computed: {
    siteName() {
      return this.$page?.props?.name || this.$page?.props?.siteSettings?.site_name || 'Admin';
    },
    initial() {
      return (this.profile.name || 'A').trim().charAt(0).toUpperCase();
    },
    roleLabel() {
      const role = this.profile.role || 'admin';
      if (role === 'superadmin') return 'Super Admin';
      if (role === 'staff') return 'Staff';
      return 'Admin';
    },
  },
  methods: {
    updateProfile() {
      this.profileSaved = false;
      this.profileForm.put('/admin/profile', {
        preserveScroll: true,
        onSuccess: () => { this.profileSaved = true; },
      });
    },
    updatePassword() {
      this.passwordSaved = false;
      this.passwordForm.put('/admin/profile/password', {
        preserveScroll: true,
        onSuccess: () => {
          this.passwordForm.reset();
          this.passwordSaved = true;
        },
        onError: () => this.passwordForm.reset('password', 'password_confirmation'),
      });
    },
    openTfaPrompt(action) {
      this.tfaAction = action;
      this.tfaPasswordForm.reset();
      this.tfaPasswordForm.clearErrors();
    },
    submitTfaPassword() {
      const opts = {
        preserveScroll: true,
        onSuccess: () => { this.tfaAction = null; this.tfaPasswordForm.reset(); },
        onError: () => this.tfaPasswordForm.reset(),
      };
      if (this.tfaAction === 'enable') {
        this.tfaPasswordForm.post('/admin/profile/two-factor', opts);
      } else if (this.tfaAction === 'regenerate') {
        this.tfaPasswordForm.post('/admin/profile/two-factor/recovery-codes', opts);
      } else if (this.tfaAction === 'disable') {
        this.tfaPasswordForm.delete('/admin/profile/two-factor', opts);
      }
    },
    confirmTfa() {
      this.tfaConfirmForm.post('/admin/profile/two-factor/confirm', {
        preserveScroll: true,
        onSuccess: () => this.tfaConfirmForm.reset(),
      });
    },
    cancelTfaSetup() {
      router.delete('/admin/profile/two-factor', { preserveScroll: true });
    },
    copyRecoveryCodes() {
      navigator.clipboard?.writeText((this.twoFactor.recovery_codes || []).join('\n'));
    },
    pickAvatar() {
      this.avatarPicker = true;
    },
    onAvatarPicked([item]) {
      this.avatarError = null;
      this.avatarUploading = true;
      router.post('/admin/profile/avatar', { avatar: item.path }, {
        preserveScroll: true,
        onError: (errors) => { this.avatarError = errors.avatar || 'Could not update the photo.'; },
        onFinish: () => { this.avatarUploading = false; },
      });
    },
  },
};
</script>

<template>
  <Head :title="`Admin Profile | ${siteName}`" />

  <div class="space-y-6 max-w-5xl">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Admin Profile</h1>
        <p class="text-gray-500 text-sm mt-1">Manage your account settings and preferences.</p>
      </div>
    </div>

    <!-- Main Content -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      
      <!-- Left Sidebar Profile Card -->
      <div class="md:col-span-1 space-y-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
          <div class="h-24 bg-gradient-to-r from-gray-900 to-gray-700"></div>
          <div class="px-6 pb-6 relative text-center">
            <div class="relative inline-block -mt-12 mb-3 group">
              <img
                v-if="profile.avatar_url"
                :src="profile.avatar_url"
                alt="Profile photo"
                class="w-24 h-24 rounded-full object-cover shadow-lg border-4 border-white"
              />
              <div v-else class="w-24 h-24 rounded-full bg-gradient-to-tr from-red-600 to-orange-500 flex items-center justify-center text-white font-bold text-3xl shadow-lg border-4 border-white">
                {{ initial }}
              </div>
              <button
                type="button"
                @click="pickAvatar"
                :disabled="avatarUploading"
                title="Change photo"
                class="absolute bottom-0 right-0 p-1.5 bg-gray-900 text-white rounded-full border-2 border-white shadow hover:bg-black transition"
              >
                <Camera :size="14" />
              </button>
              <MediaPicker v-model:open="avatarPicker" title="Choose a profile photo" @select="onAvatarPicked" />
            </div>
            <p v-if="avatarUploading" class="text-xs text-gray-500 mb-2">Saving…</p>
            <p v-if="avatarError" class="text-xs text-red-600 mb-2">{{ avatarError }}</p>

            <h2 class="text-lg font-bold text-gray-900">{{ profile.name }}</h2>
            <div class="flex items-center justify-center gap-1.5 text-sm text-teal-600 font-semibold mt-1">
              <ShieldCheck :size="16" />
              {{ roleLabel }}
            </div>
            
            <div class="mt-6 flex flex-col gap-3 text-sm text-gray-600 text-left">
              <div class="flex items-center gap-3 px-3 py-2 bg-gray-50 rounded-lg">
                <Mail :size="16" class="text-gray-400" />
                <span class="truncate">{{ profile.email }}</span>
              </div>
              <div class="flex items-center gap-3 px-3 py-2 bg-gray-50 rounded-lg">
                <Phone :size="16" class="text-gray-400" />
                <span>{{ profile.phone || 'No phone added' }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Side Tabs & Forms -->
      <div class="md:col-span-2 space-y-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
          
          <!-- Tabs -->
          <div class="flex border-b border-gray-100">
            <button 
              @click="activeTab = 'personal'"
              class="flex-1 py-4 text-sm font-semibold transition"
              :class="activeTab === 'personal' ? 'text-teal-600 border-b-2 border-teal-600' : 'text-gray-500 hover:text-gray-700'"
            >
              <div class="flex items-center justify-center gap-2">
                <User :size="18" />
                Personal Info
              </div>
            </button>
            <button 
              @click="activeTab = 'security'"
              class="flex-1 py-4 text-sm font-semibold transition"
              :class="activeTab === 'security' ? 'text-teal-600 border-b-2 border-teal-600' : 'text-gray-500 hover:text-gray-700'"
            >
              <div class="flex items-center justify-center gap-2">
                <Lock :size="18" />
                Security
              </div>
            </button>
          </div>

          <!-- Personal Info Form -->
          <div v-if="activeTab === 'personal'" class="p-6">
            <form @submit.prevent="updateProfile" class="space-y-5">
              
              <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                  <input 
                    type="text" 
                    v-model="profileForm.name"
                    class="bg-gray-50"
                  />
                  <p v-if="profileForm.errors.name" class="text-xs text-red-600 mt-1">{{ profileForm.errors.name }}</p>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                  <input 
                    type="email" 
                    v-model="profileForm.email"
                    class="bg-gray-50"
                  />
                  <p v-if="profileForm.errors.email" class="text-xs text-red-600 mt-1">{{ profileForm.errors.email }}</p>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                  <input 
                    type="text" 
                    v-model="profileForm.phone"
                    class="bg-gray-50"
                  />
                  <p v-if="profileForm.errors.phone" class="text-xs text-red-600 mt-1">{{ profileForm.errors.phone }}</p>
                </div>
              </div>

              <div class="pt-4 flex items-center justify-end gap-3">
                <span v-if="profileSaved && !profileForm.isDirty" class="text-sm text-teal-600">Saved.</span>
                <button 
                  type="submit" 
                  :disabled="profileForm.processing"
                  class="bg-gray-900 hover:bg-black text-white font-medium py-2 px-6 rounded-lg transition shadow-sm"
                >
                  {{ profileForm.processing ? 'Saving…' : 'Save Changes' }}
                </button>
              </div>
            </form>
          </div>

          <!-- Security Form -->
          <div v-if="activeTab === 'security'" class="p-6">
            <form @submit.prevent="updatePassword" class="space-y-5 max-w-md">
              
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                <input 
                  type="password" 
                  v-model="passwordForm.current_password"
                  placeholder="Enter current password"
                />
                <p v-if="passwordForm.errors.current_password" class="text-xs text-red-600 mt-1">{{ passwordForm.errors.current_password }}</p>
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                <input 
                  type="password" 
                  v-model="passwordForm.password"
                  placeholder="Create new password"
                />
                <p v-if="passwordForm.errors.password" class="text-xs text-red-600 mt-1">{{ passwordForm.errors.password }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                <input 
                  type="password" 
                  v-model="passwordForm.password_confirmation"
                  placeholder="Confirm new password"
                />
                <p v-if="passwordForm.errors.password_confirmation" class="text-xs text-red-600 mt-1">{{ passwordForm.errors.password_confirmation }}</p>
              </div>

              <div class="pt-4 flex items-center gap-3">
                <button 
                  type="submit" 
                  :disabled="passwordForm.processing"
                  class="bg-gray-900 hover:bg-black text-white font-medium py-2 px-6 rounded-lg transition shadow-sm"
                >
                  {{ passwordForm.processing ? 'Updating…' : 'Update Password' }}
                </button>
                <span v-if="passwordSaved" class="text-sm text-teal-600">Password updated.</span>
              </div>
            </form>

            <hr class="my-8 border-gray-100" />

            <!-- Two-Factor Authentication -->
            <div class="max-w-xl">
              <div class="flex items-center gap-2 mb-2">
                <h3 class="text-sm font-bold text-gray-900">Two-Factor Authentication</h3>
                <span v-if="twoFactor.enabled" class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-teal-50 text-teal-700">Enabled</span>
                <span v-else class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">Disabled</span>
              </div>
              <p class="text-sm text-gray-500 mb-4">
                When enabled, you'll be asked for a 6-digit code from an authenticator app (Google Authenticator, Microsoft Authenticator, Authy, etc.) each time you sign in.
              </p>

              <!-- Setup in progress: QR + confirm -->
              <div v-if="twoFactor.pending" class="border border-gray-200 rounded-lg p-5 space-y-4">
                <p class="text-sm text-gray-700 font-medium">1. Scan this QR code with your authenticator app:</p>
                <div class="inline-block bg-white p-3 border border-gray-100 rounded-lg" v-html="twoFactor.qr_svg"></div>
                <p class="text-xs text-gray-500">
                  Can't scan? Enter this key manually:
                  <code class="ml-1 px-2 py-0.5 bg-gray-100 rounded text-gray-800 font-mono tracking-wider select-all">{{ twoFactor.secret }}</code>
                </p>
                <form @submit.prevent="confirmTfa" class="space-y-2">
                  <label class="block text-sm text-gray-700 font-medium">2. Enter the 6-digit code from the app:</label>
                  <div class="flex items-center gap-3">
                    <input
                      v-model="tfaConfirmForm.code"
                      type="text"
                      inputmode="numeric"
                      autocomplete="one-time-code"
                      maxlength="6"
                      placeholder="123456"
                      class="max-w-[160px] font-mono tracking-widest"
                    />
                    <button type="submit" :disabled="tfaConfirmForm.processing" class="bg-gray-900 hover:bg-black text-white font-medium py-2 px-4 rounded-lg text-sm transition shadow-sm">
                      Confirm &amp; Enable
                    </button>
                    <button type="button" @click="cancelTfaSetup" class="text-sm text-gray-500 hover:text-gray-700">Cancel</button>
                  </div>
                  <p v-if="tfaConfirmForm.errors.code" class="text-xs text-red-600">{{ tfaConfirmForm.errors.code }}</p>
                </form>
              </div>

              <!-- Recovery codes (shown once after enabling / regenerating) -->
              <div v-if="twoFactor.recovery_codes && twoFactor.recovery_codes.length" class="mt-4 border border-amber-200 bg-amber-50 rounded-lg p-5">
                <div class="flex items-center gap-2 mb-2">
                  <KeyRound :size="16" class="text-amber-700" />
                  <p class="text-sm font-semibold text-amber-900">Save your recovery codes</p>
                </div>
                <p class="text-xs text-amber-800 mb-3">
                  Store these somewhere safe. Each code can be used once to sign in if you lose your phone. They won't be shown again.
                </p>
                <div class="grid grid-cols-2 gap-2 font-mono text-sm bg-white border border-amber-100 rounded p-3 mb-3">
                  <span v-for="c in twoFactor.recovery_codes" :key="c" class="text-gray-800">{{ c }}</span>
                </div>
                <button type="button" @click="copyRecoveryCodes" class="text-xs font-medium text-amber-900 underline">Copy codes</button>
              </div>

              <!-- Actions -->
              <div v-if="!twoFactor.pending" class="mt-4 flex flex-wrap gap-3">
                <button
                  v-if="!twoFactor.enabled"
                  type="button"
                  @click="openTfaPrompt('enable')"
                  class="bg-white hover:bg-gray-50 text-gray-700 font-medium py-2 px-4 border border-gray-300 rounded-lg shadow-sm text-sm transition"
                >
                  Enable 2FA
                </button>
                <template v-else>
                  <button
                    type="button"
                    @click="openTfaPrompt('regenerate')"
                    class="bg-white hover:bg-gray-50 text-gray-700 font-medium py-2 px-4 border border-gray-300 rounded-lg shadow-sm text-sm transition"
                  >
                    New Recovery Codes
                  </button>
                  <button
                    type="button"
                    @click="openTfaPrompt('disable')"
                    class="bg-white hover:bg-red-50 text-red-600 font-medium py-2 px-4 border border-red-200 rounded-lg shadow-sm text-sm transition"
                  >
                    Disable 2FA
                  </button>
                </template>
              </div>

              <!-- Password prompt for sensitive 2FA actions -->
              <form v-if="tfaAction" @submit.prevent="submitTfaPassword" class="mt-4 border border-gray-200 rounded-lg p-4 space-y-3">
                <label class="block text-sm font-medium text-gray-700">
                  Enter your password to
                  {{ tfaAction === 'enable' ? 'enable 2FA' : tfaAction === 'disable' ? 'disable 2FA' : 'generate new recovery codes' }}
                </label>
                <input v-model="tfaPasswordForm.password" type="password" placeholder="Current password" autocomplete="current-password" />
                <p v-if="tfaPasswordForm.errors.password" class="text-xs text-red-600">{{ tfaPasswordForm.errors.password }}</p>
                <div class="flex items-center gap-3">
                  <button type="submit" :disabled="tfaPasswordForm.processing" class="bg-gray-900 hover:bg-black text-white font-medium py-2 px-4 rounded-lg text-sm transition shadow-sm">
                    Continue
                  </button>
                  <button type="button" @click="tfaAction = null" class="text-sm text-gray-500 hover:text-gray-700">Cancel</button>
                </div>
              </form>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</template>
