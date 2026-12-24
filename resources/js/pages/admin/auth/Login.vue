<script>
import { Head, useForm, Link } from '@inertiajs/vue3';
import { User, Lock, Shield } from '@lucide/vue';
import TopNavbar from '@/components/home/TopNavbar.vue';
import SidebarMenu from '@/components/home/SidebarMenu.vue';

export default {
  components: {
    Head,
    User,
    Lock,
    Shield,
    TopNavbar,
    SidebarMenu,
    Link
  },
  props: {
    status: {
      type: String,
    },
    errors: Object,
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
    }
  },
  setup() {
    const form = useForm({
      email: '',
      password: '',
      remember: false,
    });

    const submit = () => {
      form.post('/admin/login', {
        onFinish: () => form.reset('password'),
      });
    };

    return { form, submit };
  }
}
</script>

<template>
  <Head :title="`Admin Login | ${$page.props.name || $page.props.siteSettings?.site_name || 'Admin'}`" />
  
  <div class="flex-1 flex items-center justify-center p-4">
    <!-- Login Card -->
    <div class="bg-white w-full max-w-md p-8 md:p-12 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center relative overflow-hidden">
          
          <!-- Admin Badge -->
          <div class="absolute top-0 right-0 bg-red-500 text-white text-[10px] font-bold px-3 py-1 rounded-bl-lg uppercase tracking-wider">
            Admin Portal
          </div>
          
          <!-- Logo -->
          <div class="mb-6 flex items-center justify-center">
            <Link href="/" class="flex items-center justify-center">
              <template v-if="siteLogo">
                <img :src="siteLogo" :alt="siteName" class="h-12 w-auto max-w-[220px] object-contain" />
              </template>
              <template v-else>
                <div class="flex items-center gap-2.5">
                  <div class="bg-gradient-to-tr from-teal-600 to-teal-700 text-white p-2 rounded-xl shadow-sm">
                    <Shield :size="24" class="text-white" />
                  </div>
                  <span class="text-2xl font-black bg-clip-text text-transparent bg-gradient-to-r from-teal-700 to-teal-800 tracking-tight">
                    {{ siteName }}
                  </span>
                </div>
              </template>
            </Link>
          </div>
          
          <!-- Headings -->
          <h1 class="text-2xl font-black text-gray-900 w-full mb-1">Admin Login</h1>
          <p class="text-sm text-gray-700 font-medium w-full mb-6">Secure access for staff members</p>
          
          <!-- Status Message -->
          <div v-if="status" class="w-full mb-4 font-medium text-sm text-green-600">
            {{ status }}
          </div>
          
          <!-- Form -->
          <form @submit.prevent="submit" class="w-full">
            <div class="mb-5">
              <label class="block text-xs font-bold text-gray-800 mb-2">
                <span class="text-red-500">*</span> Email Address
              </label>
              
              <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <User :size="16" class="text-gray-500" />
                </div>
                <input 
                  type="email" 
                  v-model="form.email"
                  class="w-full pl-10 pr-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-teal-600 focus:ring-1 focus:ring-teal-600 transition text-sm"
                  :class="{'border-red-500': errors.email}"
                  placeholder="admin@example.com"
                  required
                  autofocus
                />
              </div>
              <div v-if="errors.email" class="text-red-500 text-xs mt-1.5 font-medium">{{ errors.email }}</div>
            </div>
            
            <div class="mb-6">
              <label class="block text-xs font-bold text-gray-800 mb-2">
                <span class="text-red-500">*</span> Password
              </label>
              
              <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <Lock :size="16" class="text-gray-500" />
                </div>
                <input 
                  type="password" 
                  v-model="form.password"
                  class="w-full pl-10 pr-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-teal-600 focus:ring-1 focus:ring-teal-600 transition text-sm"
                  :class="{'border-red-500': errors.password}"
                  placeholder="••••••••"
                  required
                />
              </div>
              <div v-if="errors.password" class="text-red-500 text-xs mt-1.5 font-medium">{{ errors.password }}</div>
            </div>
            
            <button 
              type="submit" 
              :disabled="form.processing"
              class="w-full bg-teal-700 hover:bg-teal-800 text-white font-medium py-3 rounded-lg transition shadow-sm disabled:opacity-70 disabled:cursor-not-allowed"
            >
              Sign In
            </button>
          </form>
          
        </div>
  </div>
</template>
