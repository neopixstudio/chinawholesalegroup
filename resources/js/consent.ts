/**
 * GDPR cookie consent (vanilla-cookieconsent v3) + Google Consent Mode v2.
 *
 * The default consent state ("denied" until the visitor opts in) is set inline in
 * frontend/partials/seo.blade.php before GTM loads. Here we show the banner, update
 * Consent Mode when the visitor decides, and let the library enable the
 * <script type="text/plain" data-category="..."> tags (GA4, Clarity, Meta, TikTok).
 * The choice is stored in the `cc_cookie` cookie, which PHP reads via App\Support\Consent.
 */
import 'vanilla-cookieconsent/dist/cookieconsent.css';
import '../css/consent.css';
import * as CookieConsent from 'vanilla-cookieconsent';

type ConsentConfig = { enabled: boolean; privacyUrl: string; site: string };

declare global {
    interface Window {
        __consent?: ConsentConfig;
    }
}

const cfg = window.__consent!;

// Defined inline in the page <head> together with the Consent Mode defaults.
const gtag = (...args: unknown[]) => window.gtag?.(...args);

const updateGoogleConsent = () => {
    const analytics = CookieConsent.acceptedCategory('analytics') ? 'granted' : 'denied';
    const marketing = CookieConsent.acceptedCategory('marketing') ? 'granted' : 'denied';

    gtag('consent', 'update', {
        analytics_storage: analytics,
        ad_storage: marketing,
        ad_user_data: marketing,
        ad_personalization: marketing,
    });
    gtag('set', 'ads_data_redaction', marketing === 'denied');
    window.dataLayer.push({ event: 'consent_update', consent_analytics: analytics, consent_marketing: marketing });
};

void CookieConsent.run({
    cookie: { name: 'cc_cookie', expiresAfterDays: 182, sameSite: 'Lax' },
    revision: 1,
    autoClearCookies: true,
    manageScriptTags: true,
    hideFromBots: true,

    guiOptions: {
        consentModal: { layout: 'box inline', position: 'bottom left', equalWeightButtons: true, flipButtons: false },
        preferencesModal: { layout: 'box', equalWeightButtons: true, flipButtons: false },
    },

    categories: {
        // Session, CSRF token, cart, checkout, wishlist and login cookies: never blocked.
        necessary: { enabled: true, readOnly: true },
        analytics: {
            autoClear: { cookies: [{ name: /^_ga/ }, { name: '_gid' }, { name: /^_clck/ }, { name: /^_clsk/ }, { name: 'CLID' }] },
        },
        marketing: {
            autoClear: { cookies: [{ name: '_fbp' }, { name: '_fbc' }, { name: /^_ttp/ }, { name: /^_tt_/ }, { name: /^_gcl/ }] },
        },
    },

    onFirstConsent: () => updateGoogleConsent(),

    onChange: ({ changedCategories }) => {
        updateGoogleConsent();
        // Already-running trackers can't be unloaded; reload so revoked ones stay off.
        const revoked = changedCategories.some((c) => !CookieConsent.acceptedCategory(c));
        if (revoked) window.location.reload();
    },

    language: {
        default: 'en',
        translations: {
            en: {
                consentModal: {
                    title: 'We use cookies 🍪',
                    description: `${cfg.site} uses essential cookies to run the shop (your cart, login and checkout). With your permission we also use analytics cookies to understand how the site is used and marketing cookies to show you relevant ads. <a href="${cfg.privacyUrl}">Privacy policy</a>`,
                    acceptAllBtn: 'Accept all',
                    acceptNecessaryBtn: 'Reject all',
                    showPreferencesBtn: 'Manage preferences',
                },
                preferencesModal: {
                    title: 'Cookie preferences',
                    acceptAllBtn: 'Accept all',
                    acceptNecessaryBtn: 'Reject all',
                    savePreferencesBtn: 'Save preferences',
                    closeIconLabel: 'Close',
                    sections: [
                        {
                            description: 'Choose which cookies you allow. You can change this at any time from the "Cookie settings" link at the bottom of every page.',
                        },
                        {
                            title: 'Strictly necessary <span class="pm__badge">Always on</span>',
                            description: 'Needed for the site to work: your session, security token, shopping cart, checkout and login. These can\'t be switched off.',
                            linkedCategory: 'necessary',
                        },
                        {
                            title: 'Analytics',
                            description: 'Help us understand how visitors use the site so we can improve it (Google Analytics, Microsoft Clarity). No data is used to identify you.',
                            linkedCategory: 'analytics',
                        },
                        {
                            title: 'Marketing',
                            description: 'Used by Meta (Facebook/Instagram), TikTok and Google Ads to measure ads and show you relevant offers.',
                            linkedCategory: 'marketing',
                        },
                        {
                            title: 'More information',
                            description: `Read our <a href="${cfg.privacyUrl}">privacy policy</a> for details.`,
                        },
                    ],
                },
            },
        },
    },
});
