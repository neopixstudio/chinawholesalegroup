<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { LayoutDashboard, Boxes, Truck, Wallet, Banknote, MessagesSquare, Store } from '@lucide/vue';
import { computed } from 'vue';
import PanelLayout from '@/layouts/PanelLayout.vue';

const page = usePage<any>();
const seller = computed(() => page.props.auth?.seller ?? {});

const menu = [
    { name: 'Dashboard', href: '/seller/dashboard', icon: LayoutDashboard },
    { name: 'Products', href: '/seller/products', icon: Boxes },
    { name: 'Orders', href: '/seller/orders', icon: Truck },
    { name: 'Earnings', href: '/seller/earnings', icon: Wallet },
    { name: 'Withdrawals', href: '/seller/withdrawals', icon: Banknote },
    { name: 'Inquiries', href: '/seller/inquiries', icon: MessagesSquare },
    { name: 'Store profile', href: '/seller/profile', icon: Store },
];
</script>

<template>
    <PanelLayout
        brand="Seller Center"
        :menu="menu"
        :account-name="seller.store_name"
        :account-detail="seller.name"
        logout-href="/seller/logout"
        :pending-approval="seller.verified === false"
    >
        <slot />
    </PanelLayout>
</template>
