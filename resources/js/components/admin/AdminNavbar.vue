<template>

  <header class="bg-gray-900 border-b border-gray-800 py-3 px-6 flex items-center justify-between shadow-md text-white sticky top-0 z-50">
    <!-- Logo -->
    <div class="flex items-center gap-2 mr-8">
      <Link href="/admin/dashboard" class="flex items-center gap-2">
        <img v-if="siteLogo" :src="siteLogo" :alt="siteName" class="h-9 w-auto max-w-[180px] object-contain" />
        <template v-else>
          <Shield :size="28" class="text-red-500" />
          <span class="text-xl font-black tracking-tight">Admin<span class="text-gray-400 font-medium ml-1">Portal</span></span>
        </template>
      </Link>
    </div>

    <!-- Search Bar -->
    <div class="flex-1 max-w-xl mx-auto relative">
      <input 
        type="text" 
        placeholder="Search orders, users, or products..." 
        class="w-full h-10 rounded-lg bg-gray-800 border border-gray-700 pl-4 pr-10 text-gray-200 placeholder-gray-500 outline-none focus:ring-1 focus:ring-red-500 focus:border-red-500 text-sm transition"
      />
      <div class="absolute right-3 top-1/2 -translate-y-1/2 flex items-center">
        <Search :size="16" class="text-gray-400" />
      </div>
    </div>

    <!-- Icons -->
    <div class="flex items-center gap-4 ml-8">
      <!-- View Site Button -->
      <a 
        href="/" 
        target="_blank" 
        rel="noopener noreferrer"
        class="group flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-gray-800 hover:bg-gray-700 text-gray-300 hover:text-white text-xs font-semibold border border-gray-700 hover:border-gray-600 transition shadow-sm"
        title="View storefront in a new tab"
      >
        <ExternalLink :size="14" class="text-gray-400 group-hover:text-teal-400 transition-colors" />
        <span>View Site</span>
      </a>

      <Link href="/admin/notifications" class="relative text-gray-400 hover:text-white transition p-1" title="Notifications">
        <Bell :size="20" />
        <span v-if="notificationsCount > 0" class="absolute -top-1 -right-1 bg-teal-500 text-[9px] text-white rounded-full h-4 w-4 flex items-center justify-center font-bold border-2 border-gray-900">
          {{ notificationsCount }}
        </span>
      </Link>
      
      <div class="relative flex items-center gap-3 pl-4 border-l border-gray-700">
        
        <button @click="isDropdownOpen = !isDropdownOpen" class="flex items-center gap-3 focus:outline-none rounded-lg p-1 hover:bg-gray-800 transition">
          <div class="text-right hidden md:block">
            <div class="text-sm font-semibold text-white leading-tight">{{ currentAdmin?.name || 'Admin User' }}</div>
            <div class="text-xs text-gray-400 flex items-center justify-end gap-1.5">
              <span>{{ currentAdmin?.email || 'admin@example.com' }}</span>
              <span v-if="currentAdmin?.role === 'staff'" class="bg-amber-500/20 text-amber-300 text-[10px] px-1.5 py-0.5 rounded font-semibold uppercase">Staff</span>
            </div>
          </div>
          <div class="w-9 h-9 rounded-full bg-gradient-to-tr from-red-600 to-orange-500 flex items-center justify-center text-white font-bold shadow-inner uppercase">
            {{ (currentAdmin?.name || 'A').charAt(0) }}
          </div>
        </button>

        <!-- Dropdown Overlay -->
        <div v-if="isDropdownOpen" @click="isDropdownOpen = false" class="fixed inset-0 z-40"></div>

        <!-- Dropdown Menu -->
        <div v-if="isDropdownOpen" class="absolute right-0 top-full mt-2 w-48 bg-white rounded-lg shadow-lg py-1 z-50 border border-gray-100 overflow-hidden">
          <Link 
            href="/admin/profile" 
            class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-teal-600 transition"
            @click="isDropdownOpen = false"
          >
            <User :size="16" />
            My Profile
          </Link>
          <div class="border-t border-gray-100 my-1"></div>
          <Link 
            href="/admin/logout" 
            method="post" 
            as="button"
            class="w-full flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition"
            @click="isDropdownOpen = false"
          >
            <LogOut :size="16" />
            Logout
          </Link>
        </div>
        
      </div>
    </div>
  </header>

</template>

<script>
import { Search, Bell, Shield, User, LogOut, ExternalLink } from '@lucide/vue';
import { Link } from '@inertiajs/vue3';

export default {
  name: 'AdminNavbar',
  components: {
    Search,
    Bell,
    Shield,
    User,
    LogOut,
    Link,
    ExternalLink
  },
  data() {
    return {
      isDropdownOpen: false
    }
  },
  computed: {
    currentAdmin() {
      return this.$page?.props?.auth?.admin;
    },
    notificationsCount() {
      return this.$page?.props?.admin?.notificationsCount ?? 0;
    },
    siteName() {
      return this.$page?.props?.siteSettings?.site_name || this.$page?.props?.name || 'Admin';
    },
    siteLogo() {
      const logo = this.$page?.props?.siteSettings?.site_logo;
      return logo ? (logo.startsWith('http') || logo.startsWith('/') ? logo : `/storage/${logo}`) : null;
    }
  }
}
</script>
