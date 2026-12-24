<script>
import { Link } from '@inertiajs/vue3';
import { Home, Bell, Heart, ShoppingCart, User } from '@lucide/vue';

export default {
  name: 'MobileBottomNav',
  components: {
    Link,
    Home,
    Bell,
    Heart,
    ShoppingCart,
    User
  }
}
</script>

<template>
  <nav class="md:hidden fixed bottom-0 left-0 right-0 bg-white/90 backdrop-blur-lg border-t border-gray-200/50 flex items-center justify-around z-50 px-2 py-2 safe-area-bottom shadow-[0_-4px_20px_-10px_rgba(0,0,0,0.1)]">
    
    <Link href="/" class="flex flex-col items-center p-2 text-gray-500 hover:text-teal-600 transition-colors" :class="{ 'text-teal-600': $page.url === '/' }">
      <Home :size="24" :stroke-width="$page.url === '/' ? 2.5 : 2" />
      <span class="text-[10px] font-semibold mt-1">Home</span>
    </Link>

    <Link href="/notifications" class="relative flex flex-col items-center p-2 text-gray-500 hover:text-teal-600 transition-colors" :class="{ 'text-teal-600': $page.url.startsWith('/notifications') }">
      <Bell :size="24" :stroke-width="$page.url.startsWith('/notifications') ? 2.5 : 2" />
      <span class="text-[10px] font-semibold mt-1">Updates</span>
      <!-- Notification Badge -->
      <span class="absolute top-1 right-2 w-2 h-2 bg-red-500 rounded-full border-2 border-white"></span>
    </Link>

    <Link href="/wishlist" class="flex flex-col items-center p-2 text-gray-500 hover:text-pink-500 transition-colors" :class="{ 'text-pink-500': $page.url.startsWith('/wishlist') }">
      <Heart :size="24" :stroke-width="$page.url.startsWith('/wishlist') ? 2.5 : 2" />
      <span class="text-[10px] font-semibold mt-1">Wishlist</span>
    </Link>

    <Link href="/cart" class="relative flex flex-col items-center p-2 text-gray-500 hover:text-teal-600 transition-colors" :class="{ 'text-teal-600': $page.url.startsWith('/cart') }">
      <ShoppingCart :size="24" :stroke-width="$page.url.startsWith('/cart') ? 2.5 : 2" />
      <span class="text-[10px] font-semibold mt-1">Cart</span>
      <!-- Cart Badge -->
      <span class="absolute top-0 right-1 bg-gradient-to-r from-teal-500 to-teal-600 text-[9px] text-white rounded-full h-4 w-4 flex items-center justify-center font-bold ring-2 ring-white">
        3
      </span>
    </Link>

    <!-- User / Dashboard -->
    <template v-if="$page.props.auth && $page.props.auth.user">
      <Link href="/dashboard" class="flex flex-col items-center p-2 text-gray-500 hover:text-teal-600 transition-colors" :class="{ 'text-teal-600': $page.url.startsWith('/dashboard') }">
        <User :size="24" :stroke-width="$page.url.startsWith('/dashboard') ? 2.5 : 2" />
        <span class="text-[10px] font-semibold mt-1">Account</span>
      </Link>
    </template>
    <template v-else>
      <Link href="/login" class="flex flex-col items-center p-2 text-gray-500 hover:text-teal-600 transition-colors" :class="{ 'text-teal-600': $page.url.startsWith('/login') }">
        <User :size="24" :stroke-width="$page.url.startsWith('/login') ? 2.5 : 2" />
        <span class="text-[10px] font-semibold mt-1">Login</span>
      </Link>
    </template>

  </nav>
</template>

<style scoped>
/* Support for iOS safe area at the bottom */
.safe-area-bottom {
  padding-bottom: env(safe-area-inset-bottom, 0.5rem);
}
</style>
