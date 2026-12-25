<template>
  <div class="w-64 shrink-0 bg-gray-900 text-gray-300 shadow-sm h-[calc(100vh-68px)] sticky top-[68px] overflow-y-auto hidden md:block select-none">
    
    <ul class="py-4 space-y-1">
      <li v-for="(item, index) in visibleMenuItems" :key="index" class="px-3">
        <!-- Single Item Link -->
        <template v-if="!item.children">
          <Link 
            :href="item.route"
            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition"
            :class="isActive(item.route) ? 'bg-teal-600 text-white' : 'hover:bg-gray-800 hover:text-white'"
          >
            <component :is="item.icon" :size="18" :class="isActive(item.route) ? 'text-white' : 'text-gray-400'" />
            <span>{{ item.name }}</span>
          </Link>
        </template>

        <!-- Dropdown Group Header -->
        <template v-else>
          <div>
            <button 
              @click="toggleGroup(item.name)"
              class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium transition text-left cursor-pointer"
              :class="isGroupActive(item) ? 'text-teal-400 font-bold hover:bg-gray-800/50' : 'hover:bg-gray-800 hover:text-white'"
            >
              <div class="flex items-center gap-3">
                <component :is="item.icon" :size="18" :class="isGroupActive(item) ? 'text-teal-400' : 'text-gray-400'" />
                <span>{{ item.name }}</span>
              </div>
              <ChevronDown 
                :size="16" 
                class="transition-transform duration-200 text-gray-500"
                :class="{ 'rotate-180 text-teal-400': openGroups[item.name] }"
              />
            </button>

            <!-- Dropdown Children Links -->
            <div 
              v-show="openGroups[item.name]" 
              class="pl-7 mt-1 space-y-1 overflow-hidden transition-all duration-300"
            >
              <Link 
                v-for="(child, cIdx) in item.children" 
                :key="cIdx"
                :href="child.route"
                class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold transition"
                :class="isActive(child.route) ? 'text-white bg-teal-600/30 font-bold border-l-2 border-teal-500' : 'text-gray-400 hover:bg-gray-800/40 hover:text-white'"
              >
                <component v-if="child.icon" :is="child.icon" :size="13" class="shrink-0 text-gray-400" />
                <span v-else class="w-1.5 h-1.5 rounded-full bg-gray-500 shrink-0"></span>
                <span>{{ child.name }}</span>
              </Link>
            </div>
          </div>
        </template>
      </li>
    </ul>
  </div>
</template>

<script>
import { Link } from '@inertiajs/vue3';
import {
  LayoutDashboard, ShoppingCart, Package, Users, Settings, Image, ChevronDown,
  FileChartColumn, Truck, ClipboardX, RotateCcw, FileText, Boxes, CircleDollarSign,
  Warehouse, FolderTree, Tag, SlidersHorizontal, Database, BookMarked, Tags, Award,
  Megaphone, Star, Zap, TicketPercent, Receipt, UserRound, ShoppingBasket, Store,
  Headset, Bell, Images, Video, Handshake, Settings2, Server,
  Table2, Folder, LayoutList, PanelsTopLeft, ChartNoAxesColumn, Banknote, UserRoundSearch,
  MessagesSquare, CreditCard, List, Building2, UsersRound, Globe, Flag, MapIcon, MapPin, Import,
  PackageOpen, PanelBottom, ChartColumn, ClipboardList, ArrowLeftRight, Factory, PackageSearch, Calculator,
  BookOpen, NotebookPen, TrendingUp, Scale, ListChecks, HandCoins, PiggyBank, ChartPie, FileBadge, Ship, BadgePercent, Coins, Landmark, UserCheck,
  SearchCheck, FileWarning, KeyRound, ImagePlay, FolderOpen, Bot
} from '@lucide/vue';

const icons = {
  LayoutDashboard, ShoppingCart, Package, Users, Settings, Image, ChevronDown,
  FileChartColumn, Truck, ClipboardX, RotateCcw, FileText, Boxes, CircleDollarSign,
  Warehouse, FolderTree, Tag, SlidersHorizontal, Database, BookMarked, Tags, Award,
  Megaphone, Star, Zap, TicketPercent, Receipt, UserRound, ShoppingBasket, Store,
  Headset, Bell, Images, Video, Handshake, Settings2, Server,
  Table2, Folder, LayoutList, PanelsTopLeft, ChartNoAxesColumn, Banknote, UserRoundSearch,
  MessagesSquare, CreditCard, List, Building2, UsersRound, Globe, Flag, MapIcon, MapPin, Import,
  PackageOpen, PanelBottom, ChartColumn, ClipboardList, ArrowLeftRight, Factory, PackageSearch, Calculator,
  BookOpen, NotebookPen, TrendingUp, Scale, ListChecks, HandCoins, PiggyBank, ChartPie, FileBadge, Ship, BadgePercent, Coins, Landmark, UserCheck,
  SearchCheck, FileWarning, KeyRound, ImagePlay, FolderOpen, Bot
};

export default {
  name: 'AdminSidebar',
  components: { Link, ...icons },
  data() {
    return {
      menuItems: [
        { name: 'Dashboard', route: '/admin/dashboard', icon: 'LayoutDashboard', permission: 'dashboard' },
        {
          name: 'Reports',
          icon: 'FileChartColumn',
          permission: 'accounting',
          children: [
            { name: 'Sales', route: '/admin/reports/sales', icon: 'ChartColumn' },
            { name: 'Revenue', route: '/admin/reports/revenue', icon: 'CircleDollarSign' },
            { name: 'Orders', route: '/admin/reports/orders', icon: 'ClipboardList' },
            { name: 'Products', route: '/admin/reports/products', icon: 'Boxes' },
            { name: 'Categories', route: '/admin/reports/categories', icon: 'FolderTree' },
            { name: 'Customers', route: '/admin/reports/customers', icon: 'UserRound' },
            { name: 'Inventory', route: '/admin/reports/inventory', icon: 'Warehouse' },
            { name: 'Returns', route: '/admin/reports/returns', icon: 'RotateCcw' },
            { name: 'Payments', route: '/admin/reports/payments', icon: 'CreditCard' },
            { name: 'Vendors', route: '/admin/reports/vendors', icon: 'Store' },
            { name: 'Abandoned carts', route: '/admin/reports/abandoned-carts', icon: 'ShoppingCart' }
          ]
        },
        {
          name: 'Sales',
          icon: 'ShoppingCart',
          permission: 'sales',
          children: [
            { name: 'Orders', route: '/admin/orders', icon: 'Truck' },
            { name: 'Incomplete orders', route: '/admin/orders/incomplete', icon: 'ClipboardX' },
            { name: 'Order returns', route: '/admin/orders/returns', icon: 'RotateCcw' },
            { name: 'Shipments', route: '/admin/orders/tracking', icon: 'ShoppingBasket' },
            { name: 'Invoices', route: '/admin/invoices', icon: 'FileText' }
          ]
        },
        {
          name: 'Payments',
          icon: 'CreditCard',
          permission: 'payments',
          children: [
            { name: 'Transactions', route: '/admin/payments/transactions', icon: 'List' },
            { name: 'Payment Logs', route: '/admin/payments/logs', icon: 'FileText' },
            { name: 'Payment methods', route: '/admin/payments/methods', icon: 'Settings' }
          ]
        },
        {
          name: 'Catalog',
          icon: 'Package',
          permission: 'catalog',
          children: [
            { name: 'Products', route: '/admin/products', icon: 'Boxes' },
            { name: 'Product Prices', route: '/admin/product-prices', icon: 'CircleDollarSign' },
            { name: 'Product categories', route: '/admin/categories', icon: 'FolderTree' },
            { name: 'Product tags', route: '/admin/product-tags', icon: 'Tag' },
            { name: 'Product attributes', route: '/admin/product-attributes', icon: 'SlidersHorizontal' },
            { name: 'Product options', route: '/admin/product-options', icon: 'Database' },
            { name: 'Product collections', route: '/admin/product-collections', icon: 'BookMarked' },
            { name: 'Product labels', route: '/admin/product-labels', icon: 'Tags' },
            { name: 'Brands', route: '/admin/brands', icon: 'Award' }
          ]
        },
        {
          name: 'Product Specification',
          icon: 'Table2',
          permission: 'specifications',
          children: [
            { name: 'Groups', route: '/admin/specification-groups', icon: 'Folder' },
            { name: 'Attributes', route: '/admin/specification-attributes', icon: 'LayoutList' },
            { name: 'Tables', route: '/admin/specification-tables', icon: 'PanelsTopLeft' }
          ]
        },
        {
          name: 'Marketing',
          icon: 'Megaphone',
          permission: 'marketing',
          children: [
            { name: 'Reviews', route: '/admin/reviews', icon: 'Star' },
            { name: 'Flash sales', route: '/admin/flash-sales', icon: 'Zap' },
            { name: 'Discounts', route: '/admin/discounts', icon: 'TicketPercent' }
          ]
        },
        {
          name: 'Inventory',
          icon: 'Boxes',
          permission: 'inventory',
          children: [
            { name: 'Stock overview', route: '/admin/inventory', icon: 'Boxes' },
            { name: 'Stock movements', route: '/admin/inventory/movements', icon: 'ArrowLeftRight' },
            { name: 'Stock adjustments', route: '/admin/inventory/adjustments', icon: 'SlidersHorizontal' },
            { name: 'Purchase orders', route: '/admin/inventory/purchase-orders', icon: 'ClipboardList' },
            { name: 'Suppliers', route: '/admin/inventory/suppliers', icon: 'Factory' },
            { name: 'Supplier payments', route: '/admin/inventory/supplier-payments', icon: 'Banknote' }
          ]
        },
        {
          name: 'Warehouses',
          icon: 'Warehouse',
          permission: 'warehouses',
          children: [
            { name: 'Warehouses', route: '/admin/warehouses', icon: 'Warehouse' },
            { name: 'Warehouse stock', route: '/admin/warehouses/stock', icon: 'PackageSearch' },
            { name: 'Stock transfers', route: '/admin/warehouses/transfers', icon: 'Truck' }
          ]
        },
        {
          name: 'Shipping',
          icon: 'Ship',
          permission: 'shipping',
          children: [
            { name: 'Shipping rates', route: '/admin/shipping/rates', icon: 'Calculator' },
            { name: 'Carriers', route: '/admin/shipping/carriers', icon: 'Truck' },
            { name: 'Shipping categories', route: '/admin/shipping/categories', icon: 'Tags' },
            { name: 'Content types', route: '/admin/shipping/content-types', icon: 'Boxes' },
            { name: 'Calculator searches', route: '/admin/shipping/quotes', icon: 'ChartColumn' },
            { name: 'Calculator settings', route: '/admin/shipping/settings', icon: 'Settings2' }
          ]
        },
        {
          name: 'Accounting',
          icon: 'Calculator',
          permission: 'accounting',
          children: [
            { name: 'Chart of accounts', route: '/admin/accounting/accounts', icon: 'BookOpen' },
            { name: 'Journal entries', route: '/admin/accounting/journal', icon: 'NotebookPen' },
            { name: 'Expenses', route: '/admin/accounting/expenses', icon: 'Receipt' },
            { name: 'Profit & loss', route: '/admin/reports/profit-loss', icon: 'TrendingUp' },
            { name: 'Balance sheet', route: '/admin/reports/balance-sheet', icon: 'Scale' },
            { name: 'Trial balance', route: '/admin/reports/trial-balance', icon: 'ListChecks' },
            { name: 'General ledger', route: '/admin/reports/general-ledger', icon: 'BookMarked' }
          ]
        },
        {
          name: 'Company',
          icon: 'Landmark',
          permission: 'company',
          children: [
            { name: 'Company profile', route: '/admin/company', icon: 'Building2' },
            { name: 'Shareholders', route: '/admin/company/shareholders', icon: 'Users' },
            { name: 'Share register', route: '/admin/company/share-register', icon: 'BookOpen' },
            { name: 'Investments & loans', route: '/admin/company/investments', icon: 'HandCoins' },
            { name: 'Dividends', route: '/admin/company/dividends', icon: 'PiggyBank' },
            { name: 'Cap table', route: '/admin/reports/cap-table', icon: 'ChartPie' }
          ]
        },
        {
          name: 'Tax & Compliance',
          icon: 'FileBadge',
          permission: 'taxes',
          children: [
            { name: 'VAT return', route: '/admin/reports/vat-return', icon: 'Receipt' },
            { name: 'Tax summary', route: '/admin/reports/tax-summary', icon: 'Scale' },
            { name: 'Customs declarations', route: '/admin/tax/customs', icon: 'Ship' },
            { name: 'HS codes & duty rates', route: '/admin/tax/hs-codes', icon: 'ListChecks' },
            { name: 'Tax payments', route: '/admin/tax/payments', icon: 'Banknote' },
            { name: 'Rebates & incentives', route: '/admin/tax/rebates', icon: 'BadgePercent' }
          ]
        },
        {
          name: 'Customers',
          icon: 'Users',
          permission: 'customers',
          children: [
            { name: 'Customers', route: '/admin/customers', icon: 'UserRound' },
            { name: 'Customer Carts', route: '/admin/customer-carts', icon: 'ShoppingCart' },
            { name: 'Support Tickets', route: '/admin/contacts', icon: 'Headset' },
            { name: 'Customer Chats', route: '/admin/chats', icon: 'MessagesSquare' },
            { name: 'Chat assistant', route: '/admin/chatbot', icon: 'Bot' },
            { name: 'Notifications', route: '/admin/notifications', icon: 'Bell' }
          ]
        },
        {
          name: 'Marketplace',
          icon: 'Store',
          permission: 'marketplace',
          children: [
            { name: 'Stores', route: '/admin/marketplace/stores', icon: 'Store' },
            { name: 'Product reviews', route: '/admin/marketplace/product-reviews', icon: 'ListChecks' },
            { name: 'Withdrawals', route: '/admin/marketplace/withdrawals', icon: 'Banknote' },
            { name: 'Vendors', route: '/admin/sellers', icon: 'Users' },
            { name: 'Unverified vendors', route: '/admin/marketplace/unverified-vendors', icon: 'UserRoundSearch' },
            { name: 'Messages', route: '/admin/marketplace/messages', icon: 'MessagesSquare' },
            { name: 'Marketplace settings', route: '/admin/marketplace/settings', icon: 'Settings2' }
          ]
        },
        {
          name: 'Affiliates',
          icon: 'BadgePercent',
          permission: 'marketplace',
          children: [
            { name: 'Affiliates', route: '/admin/affiliates', icon: 'UsersRound' },
            { name: 'Commissions', route: '/admin/affiliates/commissions', icon: 'Coins' },
            { name: 'Payouts', route: '/admin/affiliates/payouts', icon: 'Banknote' }
          ]
        },
        {
          name: 'Wholesale',
          icon: 'Building2',
          permission: 'wholesale',
          children: [
            { name: 'Customer Groups', route: '/admin/wholesale/customer-groups', icon: 'UsersRound' },
            { name: 'Pricing Rules', route: '/admin/wholesale/pricing-rules', icon: 'Receipt' },
            { name: 'Wholesale Products', route: '/admin/wholesale/products', icon: 'Boxes' },
            { name: 'Wholesale Applications', route: '/admin/wholesale/applications', icon: 'FileText' },
            { name: 'Wholesale Settings', route: '/admin/wholesale/settings', icon: 'Settings' }
          ]
        },
        {
          name: 'Content',
          icon: 'Image',
          permission: 'content',
          children: [
            { name: 'Media Library', route: '/admin/media', icon: 'FolderOpen' },
            { name: 'Hero Sliders', route: '/admin/sliders', icon: 'Images' },
            { name: 'Video Carousel', route: '/admin/videos', icon: 'Video' },
            { name: 'Partners', route: '/admin/partners', icon: 'Handshake' },
            { name: 'Pages', route: '/admin/pages', icon: 'FileText' },
            { name: 'Footer', route: '/admin/footer', icon: 'PanelBottom' }
          ]
        },
        {
          name: 'SEO',
          icon: 'SearchCheck',
          permission: 'seo',
          children: [
            { name: 'SEO manager', route: '/admin/seo/manager', icon: 'Globe' },
            { name: 'SEO settings', route: '/admin/seo/settings', icon: 'Settings2' },
            { name: 'Tracking events', route: '/admin/seo/tracking', icon: 'ChartColumn' },
            { name: 'Custom events', route: '/admin/seo/custom-events', icon: 'ListChecks' },
            { name: 'Redirects', route: '/admin/seo/redirects', icon: 'ArrowLeftRight' },
            { name: '404 monitor', route: '/admin/seo/404-monitor', icon: 'FileWarning' }
          ]
        },
        {
          name: 'Locations',
          icon: 'Globe',
          permission: 'locations',
          children: [
            { name: 'Countries', route: '/admin/locations/countries', icon: 'Flag' },
            { name: 'States', route: '/admin/locations/states', icon: 'MapIcon' },
            { name: 'Cities', route: '/admin/locations/cities', icon: 'MapPin' },
            { name: 'Location Importer', route: '/admin/locations/import', icon: 'Import' },
            { name: 'Location Exporter', route: '/admin/locations/export', icon: 'PackageOpen' }
          ]
        },
        {
          name: 'Settings',
          icon: 'Settings',
          permission: 'settings',
          children: [
            { name: 'General', route: '/admin/settings', icon: 'Settings2' },
            { name: 'Staff & Roles', route: '/admin/staff', icon: 'UserCheck', permission: 'staff' },
            { name: 'Store rules', route: '/admin/store-settings', icon: 'SlidersHorizontal' },
            { name: 'Retail shop', route: '/admin/retail-settings', icon: 'Store' },
            { name: 'System', route: '/admin/system-settings', icon: 'Server' },
            { name: 'Login methods', route: '/admin/login-settings', icon: 'KeyRound' },
            { name: 'Images & photo search', route: '/admin/image-settings', icon: 'ImagePlay' },
            { name: 'Chat assistant', route: '/admin/chatbot-settings', icon: 'MessagesSquare' },
            { name: 'Claude', route: '/admin/claude', icon: 'Bot', adminOnly: true },
            { name: 'Currencies', route: '/admin/settings/currencies', icon: 'Coins' },
            { name: 'Exchange rates', route: '/admin/settings/exchange-rates', icon: 'ArrowLeftRight' },
            { name: 'Currency converter', route: '/admin/tools/converter', icon: 'Calculator' },
            { name: 'Taxes', route: '/admin/taxes', icon: 'Receipt' }
          ]
        }
      ],
      openGroups: {}
    };
  },
  computed: {
    currentAdmin() {
      return this.$page?.props?.auth?.admin;
    },
    visibleMenuItems() {
      const admin = this.currentAdmin;
      if (!admin) return this.menuItems;
      if (admin.role === 'admin' || admin.role === 'superadmin') {
        return this.menuItems;
      }
      const menuItems = this.menuItems.map(item => item.children ? { ...item, children: item.children.filter(c => !c.adminOnly) } : item);
      const userPerms = admin.permissions || [];
      if (userPerms.includes('*')) {
        return menuItems;
      }

      return menuItems
        .filter(item => {
          if (!item.children) {
            return !item.permission || userPerms.includes(item.permission);
          }
          if (item.permission && userPerms.includes(item.permission)) {
            return true;
          }
          return item.children.some(c => (c.permission && userPerms.includes(c.permission)) || (item.permission && userPerms.includes(item.permission)));
        })
        .map(item => {
          if (!item.children) return item;
          if (item.permission && userPerms.includes(item.permission)) {
            return item;
          }
          const filteredChildren = item.children.filter(c => (c.permission && userPerms.includes(c.permission)) || (item.permission && userPerms.includes(item.permission)));
          return { ...item, children: filteredChildren };
        });
    },
    activeRoute() {
      const path = this.$page.url.split('?')[0];
      const routes = this.visibleMenuItems.flatMap(item => item.children ? item.children.map(c => c.route) : [item.route]);
      return routes
        .filter(route => path === route || path.startsWith(route + '/'))
        .sort((a, b) => b.length - a.length)[0] ?? null;
    },
  },
  watch: {
    '$page.url': {
      immediate: true,
      handler() {
        const activeGroups = {};
        this.visibleMenuItems?.forEach(item => {
          if (item.children && this.isGroupActive(item)) {
            activeGroups[item.name] = true;
          }
        });
        this.openGroups = activeGroups;
      }
    }
  },
  mounted() {
    const activeGroups = {};
    this.visibleMenuItems?.forEach(item => {
      if (item.children && this.isGroupActive(item)) {
        activeGroups[item.name] = true;
      }
    });
    this.openGroups = activeGroups;
  },
  methods: {
    // The menu link with the longest route matching the current path is active,
    // so /admin/inventory doesn't also light up on /admin/inventory/movements.
    isActive(routePath) {
      return routePath === this.activeRoute;
    },
    isGroupActive(group) {
      return group.children.some(child => this.isActive(child.route));
    },
    toggleGroup(groupName) {
      this.openGroups[groupName] = !this.openGroups[groupName];
    }
  }
}
</script>
