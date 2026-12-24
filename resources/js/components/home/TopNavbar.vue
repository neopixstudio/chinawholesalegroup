<script>
import { Search, Camera, ShoppingCart, User, Bell, Heart, Menu } from '@lucide/vue';
import { Link, router } from '@inertiajs/vue3';
import axios from 'axios';

export default {
  components: {
    Search, Camera, ShoppingCart, User, Bell, Heart, Link, Menu
  },
  emits: ['toggle-sidebar'],
  data() {
    return {
      searchQuery: new URLSearchParams(window.location.search).get('search') || '',
      suggestions: [],
      showSuggestions: false,
      searchTimeout: null
    };
  },
  mounted() {
    document.addEventListener('click', this.handleClickOutside);
  },
  unmounted() {
    document.removeEventListener('click', this.handleClickOutside);
  },
  watch: {
    '$page.url'() {
      const urlParams = new URLSearchParams(window.location.search);
      this.searchQuery = urlParams.get('search') || '';
    }
  },
  methods: {
    handleClickOutside(e) {
      if (this.$refs.searchContainer && !this.$refs.searchContainer.contains(e.target)) {
        this.showSuggestions = false;
      }
    },
    triggerImageSearch() {
      this.$refs.imageInput.click();
    },
    handleImageUpload(event) {
      const file = event.target.files[0];
      if (file) {
        router.post('/products/image-search', {
          image: file
        }, {
          onFinish: () => {
            event.target.value = '';
          }
        });
      }
    },
    fetchSuggestions() {
      if (this.searchTimeout) {
        clearTimeout(this.searchTimeout);
      }
      if (this.searchQuery.trim().length < 2) {
        this.suggestions = [];
        this.showSuggestions = false;
        return;
      }
      this.searchTimeout = setTimeout(async () => {
        try {
          const res = await axios.get('/products/suggestions', { params: { search: this.searchQuery } });
          this.suggestions = res.data.products;
          this.showSuggestions = this.suggestions.length > 0;
        } catch (e) {
          console.error("Failed to fetch suggestions", e);
        }
      }, 300);
    },
    submitSearch() {
      this.showSuggestions = false;
      if (this.searchQuery.trim()) {
        router.visit('/products', {
          data: { search: this.searchQuery }
        });
      } else {
        router.visit('/products');
      }
    }
  },
  computed: {
    siteSettings() {
      return this.$page?.props?.siteSettings || {};
    },
    siteName() {
      return this.siteSettings?.site_name || this.$page?.props?.name || 'ChinaShopping';
    },
    siteLogo() {
      const logo = this.siteSettings?.site_logo;
      return logo ? (logo.startsWith('http') || logo.startsWith('/') ? logo : `/storage/${logo}`) : null;
    }
  }
}
</script>

<template>
  <header class="bg-white/80 backdrop-blur-md border-b border-gray-200/50 py-3 px-4 md:px-6 flex flex-wrap items-center justify-between gap-y-3 sticky top-0 z-50 transition-all duration-300">
    
    <!-- Styled Text Logo & Hamburger -->
    <div class="flex items-center gap-2 md:mr-8 group order-1">
      <button @click="$emit('toggle-sidebar')" class="md:hidden p-1.5 -ml-2 text-gray-600 hover:text-teal-600 transition-colors">
        <Menu :size="24" />
      </button>
      <Link href="/" class="flex items-center gap-2">
        <template v-if="siteLogo">
          <img :src="siteLogo" :alt="siteName" class="h-9 w-auto max-w-[180px] object-contain" />
        </template>
        <template v-else>
          <div class="bg-gradient-to-tr from-teal-600 to-teal-700 text-white p-1.5 rounded-xl shadow-sm group-hover:shadow-md group-hover:-translate-y-0.5 transition-all duration-300">
            <ShoppingCart :size="24" stroke-width="2.5" />
          </div>
          <span class="text-xl font-extrabold bg-clip-text text-transparent bg-gradient-to-r from-teal-700 to-teal-800 tracking-tight">
            {{ siteName }}
          </span>
        </template>
      </Link>
    </div>

    <!-- Refined Search Bar -->
    <div ref="searchContainer" class="w-full order-3 md:order-2 md:flex-1 max-w-2xl mx-auto relative group">
      <input 
        v-model="searchQuery"
        @input="fetchSuggestions"
        @focus="showSuggestions = suggestions.length > 0"
        @keyup.enter="submitSearch"
        type="text" 
        placeholder="Search for products, brands and more..." 
        class="w-full h-11 rounded-full pl-5 pr-24 bg-gray-50 border border-gray-200 text-gray-800 outline-none focus:bg-white focus:border-teal-300 focus:ring-4 focus:ring-teal-500/10 transition-all duration-300 placeholder:text-gray-400 shadow-sm hover:border-teal-300/60"
      />
      <div class="absolute right-1.5 top-1/2 -translate-y-1/2 flex items-center gap-1.5">
        <!-- Hidden File Input -->
        <input 
          type="file" 
          ref="imageInput" 
          accept="image/*" 
          class="hidden" 
          @change="handleImageUpload"
        />
        <button @click="triggerImageSearch" class="text-gray-400 hover:text-teal-600 p-1.5 rounded-full hover:bg-teal-50 transition-colors" title="Search by image">
          <Camera :size="18" />
        </button>
        <button @click="submitSearch" class="bg-gradient-to-r from-teal-500 to-teal-600 text-white p-2 rounded-full hover:shadow-lg hover:shadow-teal-500/25 transition-all active:scale-95">
          <Search :size="18" />
        </button>
      </div>

      <!-- Suggestions Dropdown Grid -->
      <div 
        v-if="showSuggestions" 
        class="absolute left-0 right-0 top-full mt-2 bg-white rounded-2xl border border-gray-100 shadow-xl overflow-hidden z-[100]"
      >
        <div class="p-4 border-b border-gray-50 flex justify-between items-center bg-gray-50/50">
          <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Suggested Products</span>
          <button @click="showSuggestions = false" class="text-xs text-gray-400 hover:text-teal-600 font-bold">Close</button>
        </div>
        
        <!-- Suggestions Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 p-3 gap-2">
          <Link 
            v-for="product in suggestions" 
            :key="product.id"
            :href="`/product/${product.slug}`"
            @click="showSuggestions = false"
            class="flex items-center gap-3 p-2 hover:bg-teal-50/50 rounded-xl transition group/item border border-transparent hover:border-teal-100/50"
          >
            <div class="w-12 h-12 bg-gray-50 rounded-lg overflow-hidden border border-gray-100 flex-shrink-0">
              <img :src="product.image || 'https://placehold.co/48x48?text=Product'" class="w-full h-full object-cover" />
            </div>
            <div class="min-w-0 flex-1">
              <h4 class="text-xs font-bold text-gray-700 truncate group-hover/item:text-teal-700 transition">{{ product.title }}</h4>
              <p class="text-xs font-bold text-red-500 mt-0.5">৳{{ product.price }}</p>
            </div>
          </Link>
        </div>

        <div class="bg-gray-50 p-2.5 text-center border-t border-gray-50">
          <button @click="submitSearch" class="text-xs font-bold text-teal-700 hover:text-teal-800 transition">
            View all results for "{{ searchQuery }}"
          </button>
        </div>
      </div>
    </div>

    <!-- Interactive Icons (Hidden on Mobile) -->
    <div class="hidden md:flex items-center gap-4 ml-8 order-3">
      
      <!-- Notifications -->
      <Link href="/notifications" class="relative text-gray-600 hover:text-teal-600 transition-colors group">
        <div class="p-2 rounded-full group-hover:bg-teal-50 transition-colors">
          <Bell :size="22" />
        </div>
        <span class="absolute top-1.5 right-1.5 w-2.5 h-2.5 bg-red-500 rounded-full animate-pulse border-2 border-white"></span>
      </Link>

      <!-- Wishlist -->
      <Link href="/wishlist" class="relative text-gray-600 hover:text-pink-500 transition-colors group">
        <div class="p-2 rounded-full group-hover:bg-pink-50 transition-colors">
          <Heart :size="22" />
        </div>
        <span v-if="$page.props.wishlistCount > 0" class="absolute -top-1 -right-1 bg-gradient-to-r from-pink-500 to-red-500 text-[10px] text-white rounded-full h-5 w-5 flex items-center justify-center font-bold shadow-sm ring-2 ring-white group-hover:scale-110 transition-transform">
          {{ $page.props.wishlistCount }}
        </span>
      </Link>
      
      <!-- Cart -->
      <Link href="/cart" class="relative text-gray-600 hover:text-teal-600 transition-colors group">
        <div class="p-2 rounded-full group-hover:bg-teal-50 transition-colors">
          <ShoppingCart :size="22" />
        </div>
        <span v-if="$page.props.cartCount > 0" class="absolute -top-1 -right-1 bg-gradient-to-r from-teal-500 to-teal-600 text-[10px] text-white rounded-full h-5 w-5 flex items-center justify-center font-bold shadow-sm ring-2 ring-white group-hover:scale-110 transition-transform">
          {{ $page.props.cartCount }}
        </span>
      </Link>

      <!-- User Profile / Login -->
      <template v-if="$page.props.auth && $page.props.auth.user">
        <Link href="/dashboard" class="flex items-center gap-2 cursor-pointer bg-white p-1 rounded-full border border-gray-200 hover:border-teal-300 hover:shadow-md hover:shadow-teal-500/10 transition-all group ml-2">
          <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-teal-100 to-blue-100 flex items-center justify-center text-teal-700 group-hover:bg-gradient-to-tr group-hover:from-teal-600 group-hover:to-blue-600 group-hover:text-white transition-all duration-300">
            <User :size="16" />
          </div>
          <span class="hidden sm:inline-block text-sm font-semibold text-gray-700 pr-3 group-hover:text-teal-700 transition-colors">Dashboard</span>
        </Link>
      </template>
      <template v-else>
        <Link href="/login" class="flex items-center gap-2 cursor-pointer bg-white p-1 rounded-full border border-gray-200 hover:border-teal-300 hover:shadow-md hover:shadow-teal-500/10 transition-all group ml-2">
          <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-teal-100 to-blue-100 flex items-center justify-center text-teal-700 group-hover:bg-gradient-to-tr group-hover:from-teal-600 group-hover:to-blue-600 group-hover:text-white transition-all duration-300">
            <User :size="16" />
          </div>
          <span class="hidden sm:inline-block text-sm font-semibold text-gray-700 pr-3 group-hover:text-teal-700 transition-colors">Sign In</span>
        </Link>
      </template>
      
    </div>
  </header>
</template>
