<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { LayoutDashboard, Link2, BadgePercent, Banknote, UserRound } from '@lucide/vue';
import { computed } from 'vue';
import PanelLayout from '@/layouts/PanelLayout.vue';

const page = usePage<any>();
const affiliate = computed(() => page.props.auth?.affiliate ?? {});

const menu = [
    { name: 'Dashboard', href: '/affiliate/dashboard', icon: LayoutDashboard },
    { name: 'Links', href: '/affiliate/links', icon: Link2 },
    { name: 'Commissions', href: '/affiliate/commissions', icon: BadgePercent },
    { name: 'Payouts', href: '/affiliate/payouts', icon: Banknote },
    { name: 'Profile', href: '/affiliate/profile', icon: UserRound },
];
</script>

<template>
    <PanelLayout
        brand="Affiliate Center"
        :menu="menu"
        :account-name="affiliate.name"
        :account-detail="`Code ${affiliate.code ?? ''}`"
        logout-href="/affiliate/logout"
        :pending-approval="affiliate.status === 'pending'"
    >
        <slot />
    </PanelLayout>
</template>
