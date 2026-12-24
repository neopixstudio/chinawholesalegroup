<script>
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ShieldCheck, KeyRound, Shield } from '@lucide/vue';

export default {
  components: { Head, Link, ShieldCheck, KeyRound, Shield },
  props: {
    errors: Object,
  },
  data() {
    return {
      useRecovery: false,
      form: useForm({ code: '', recovery_code: '' }),
    };
  },
  computed: {
    siteSettings() {
      return this.$page?.props?.siteSettings || {};
    },
    siteName() {
      return this.siteSettings?.site_name || this.$page?.props?.name || 'China Wholesale Group';
    },
    siteLogo() {
      const logo = this.siteSettings?.site_logo;
      return logo ? (logo.startsWith('http') || logo.startsWith('/') ? logo : `/storage/${logo}`) : null;
    },
  },
  methods: {
    toggleMode() {
      this.useRecovery = !this.useRecovery;
      this.form.reset();
      this.form.clearErrors();
      this.$nextTick(() => this.$refs.input?.focus());
    },
    submit() {
      this.form
        .transform((data) => (this.useRecovery
          ? { recovery_code: data.recovery_code }
          : { code: data.code }))
        .post('/admin/two-factor-challenge', {
          onError: () => this.form.reset(),
        });
    },
  },
};
</script>

<template>
  <Head :title="`Two-Factor Verification | ${siteName}`" />

  <div class="flex-1 flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-md p-8 md:p-12 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center relative overflow-hidden">
      <div class="absolute top-0 right-0 bg-red-500 text-white text-[10px] font-bold px-3 py-1 rounded-bl-lg uppercase tracking-wider">
        Admin Portal
      </div>

      <div class="mb-6 flex items-center justify-center">
        <Link href="/" class="flex items-center justify-center">
          <img v-if="siteLogo" :src="siteLogo" :alt="siteName" class="h-12 w-auto max-w-[220px] object-contain" />
          <div v-else class="flex items-center gap-2.5">
            <div class="bg-gradient-to-tr from-teal-600 to-teal-700 text-white p-2 rounded-xl shadow-sm">
              <Shield :size="24" class="text-white" />
            </div>
            <span class="text-2xl font-black bg-clip-text text-transparent bg-gradient-to-r from-teal-700 to-teal-800 tracking-tight">
              {{ siteName }}
            </span>
          </div>
        </Link>
      </div>

      <h1 class="text-2xl font-black text-gray-900 w-full mb-1">Two-Factor Verification</h1>
      <p class="text-sm text-gray-700 font-medium w-full mb-6">
        <template v-if="!useRecovery">Enter the 6-digit code from your authenticator app.</template>
        <template v-else>Enter one of your emergency recovery codes.</template>
      </p>

      <form @submit.prevent="submit" class="w-full">
        <div class="mb-6">
          <label class="block text-xs font-bold text-gray-800 mb-2">
            {{ useRecovery ? 'Recovery Code' : 'Authentication Code' }}
          </label>
          <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
              <KeyRound v-if="useRecovery" :size="16" class="text-gray-500" />
              <ShieldCheck v-else :size="16" class="text-gray-500" />
            </div>
            <input
              v-if="!useRecovery"
              ref="input"
              v-model="form.code"
              type="text"
              inputmode="numeric"
              autocomplete="one-time-code"
              maxlength="6"
              placeholder="123456"
              autofocus
              required
              class="w-full pl-10 pr-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-teal-600 focus:ring-1 focus:ring-teal-600 transition text-sm font-mono tracking-widest"
              :class="{ 'border-red-500': errors.code }"
            />
            <input
              v-else
              ref="input"
              v-model="form.recovery_code"
              type="text"
              autocomplete="off"
              placeholder="xxxxxxxxxx-xxxxxxxxxx"
              required
              class="w-full pl-10 pr-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-teal-600 focus:ring-1 focus:ring-teal-600 transition text-sm font-mono"
              :class="{ 'border-red-500': errors.recovery_code }"
            />
          </div>
          <div v-if="errors.code" class="text-red-500 text-xs mt-1.5 font-medium">{{ errors.code }}</div>
          <div v-if="errors.recovery_code" class="text-red-500 text-xs mt-1.5 font-medium">{{ errors.recovery_code }}</div>
        </div>

        <button
          type="submit"
          :disabled="form.processing"
          class="w-full bg-teal-700 hover:bg-teal-800 text-white font-medium py-3 rounded-lg transition shadow-sm disabled:opacity-70 disabled:cursor-not-allowed"
        >
          Verify
        </button>

        <div class="mt-5 flex items-center justify-between text-sm">
          <button type="button" @click="toggleMode" class="text-teal-700 hover:underline font-medium">
            {{ useRecovery ? 'Use authenticator code' : 'Use a recovery code' }}
          </button>
          <Link href="/admin/login" class="text-gray-500 hover:text-gray-700">Back to login</Link>
        </div>
      </form>
    </div>
  </div>
</template>
