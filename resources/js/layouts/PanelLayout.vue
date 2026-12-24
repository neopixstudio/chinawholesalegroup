<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { LogOut, Menu, X, ExternalLink, CircleAlert, CircleCheck } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

export type PanelMenuItem = { name: string; href: string; icon: any };

const props = defineProps<{
    brand: string;
    menu: PanelMenuItem[];
    accountName: string;
    accountDetail: string;
    logoutHref: string;
    pendingApproval: boolean;
}>();

const page = usePage<any>();
const mobileOpen = ref(false);
const dismissed = ref(false);
const flash = computed(() => page.props.flash ?? {});

watch(() => page.url, () => {
    mobileOpen.value = false;
    dismissed.value = false;
});

const path = computed(() => page.url.split('?')[0]);
const active = computed(() => props.menu
    .map((item) => item.href)
    .filter((href) => path.value === href || path.value.startsWith(href + '/'))
    .sort((a, b) => b.length - a.length)[0] ?? null);

const siteLogo = computed(() => {
    const logo = page.props.siteSettings?.site_logo;
    return logo ? (logo.startsWith('http') || logo.startsWith('/') ? logo : `/storage/${logo}`) : null;
});
</script>

<template>
    <div class="min-h-screen bg-gray-50 font-sans flex flex-col">
        <header class="bg-gray-900 border-b border-gray-800 py-3 px-4 md:px-6 flex items-center justify-between text-white sticky top-0 z-50">
            <div class="flex items-center gap-3">
                <button class="md:hidden p-1 text-gray-300" type="button" aria-label="Menu" @click="mobileOpen = !mobileOpen">
                    <X v-if="mobileOpen" :size="22" />
                    <Menu v-else :size="22" />
                </button>
                <Link :href="menu[0]?.href ?? '/'" class="flex items-center gap-2">
                    <img v-if="siteLogo" :src="siteLogo" alt="" class="h-8 w-auto max-w-[140px] object-contain" />
                    <span class="text-lg font-black tracking-tight">{{ brand }}</span>
                </Link>
            </div>
            <div class="flex items-center gap-3">
                <a href="/" target="_blank" rel="noopener" class="hidden sm:flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-gray-800 hover:bg-gray-700 text-gray-300 text-xs font-semibold border border-gray-700">
                    <ExternalLink :size="14" /> View shop
                </a>
                <div class="text-right hidden md:block">
                    <div class="text-sm font-semibold leading-tight">{{ accountName }}</div>
                    <div class="text-xs text-gray-400">{{ accountDetail }}</div>
                </div>
                <Link :href="logoutHref" method="post" as="button" class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-red-300 hover:bg-red-500/10 border border-red-400/30 cursor-pointer">
                    <LogOut :size="14" /> Sign out
                </Link>
            </div>
        </header>

        <div class="flex flex-1">
            <nav
                class="w-60 shrink-0 bg-gray-900 text-gray-300 md:block md:sticky md:top-[57px] md:h-[calc(100vh-57px)] overflow-y-auto"
                :class="mobileOpen ? 'fixed inset-y-0 left-0 top-[57px] z-40 block' : 'hidden'"
            >
                <ul class="py-4 space-y-1 px-3">
                    <li v-for="item in menu" :key="item.href">
                        <Link
                            :href="item.href"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition"
                            :class="active === item.href ? 'bg-teal-600 text-white' : 'hover:bg-gray-800 hover:text-white'"
                        >
                            <component :is="item.icon" :size="18" :class="active === item.href ? 'text-white' : 'text-gray-400'" />
                            <span>{{ item.name }}</span>
                        </Link>
                    </li>
                </ul>
            </nav>

            <main class="flex-1 min-w-0 p-4 md:p-8">
                <div v-if="pendingApproval" class="mb-5 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    <CircleAlert :size="18" class="mt-0.5 shrink-0" />
                    <span>Your account is awaiting approval. You can set things up now; nothing goes live until an admin approves it.</span>
                </div>
                <div v-if="!dismissed && (flash.success || flash.error)" class="mb-5 flex items-start justify-between gap-3 rounded-xl border px-4 py-3 text-sm"
                    :class="flash.error ? 'border-red-200 bg-red-50 text-red-700' : 'border-teal-200 bg-teal-50 text-teal-800'">
                    <span class="flex items-start gap-2">
                        <CircleAlert v-if="flash.error" :size="18" class="mt-0.5 shrink-0" />
                        <CircleCheck v-else :size="18" class="mt-0.5 shrink-0" />
                        {{ flash.error || flash.success }}
                    </span>
                    <button type="button" class="opacity-60 hover:opacity-100" aria-label="Dismiss" @click="dismissed = true"><X :size="16" /></button>
                </div>
                <slot />
            </main>
        </div>
    </div>
</template>
