import { createInertiaApp } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import FrontendLayout from '@/layouts/FrontendLayout.vue';
import SellerLayout from '@/layouts/SellerLayout.vue';
import AffiliateLayout from '@/layouts/AffiliateLayout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'ChinaShopping';
import { createApp, h } from 'vue';

createInertiaApp({
    title: (title) => {
        const pageProps = (typeof window !== 'undefined' && (window as any).__inertiaPage?.props) || {};
        const siteName = (typeof window !== 'undefined' && (window as any).__siteName) || pageProps.name || pageProps.siteSettings?.site_name || appName;
        if (!title || title === 'Laravel') return siteName;
        if (title.includes(siteName) || title.includes('|')) return title;
        return `${title} | ${siteName}`;
    },
    resolve: (name) => {
        const pages = import.meta.glob<any>('./pages/**/*.vue', { eager: true });
        const page = pages[`./pages/${name}.vue`];
        
        if (page && page.default && page.default.layout === undefined) {
            if (name.startsWith('seller/auth/') || name.startsWith('affiliate/auth/')) {
                page.default.layout = FrontendLayout;
            } else if (name.startsWith('seller/')) {
                page.default.layout = SellerLayout;
            } else if (name.startsWith('affiliate/')) {
                page.default.layout = AffiliateLayout;
            } else if (name.startsWith('admin/auth/')) {
                page.default.layout = FrontendLayout;
            } else if (name.startsWith('admin/')) {
                page.default.layout = AdminLayout;
            } else if (name.startsWith('auth/')) {
                page.default.layout = AuthLayout;
            } else if (name.startsWith('settings/')) {
                page.default.layout = [AppLayout, SettingsLayout];
            } else {
                page.default.layout = FrontendLayout;
            }
        }
        
        return page;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});

if (typeof window !== 'undefined') {
    // This will set light / dark mode on page load...
    initializeTheme();

    // This will listen for flash toast data from the server...
    initializeFlashToast();
}
