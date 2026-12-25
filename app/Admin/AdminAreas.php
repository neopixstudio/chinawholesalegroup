<?php

namespace App\Admin;

use App\Models\Admin;

/**
 * Which staff permission each part of the admin panel needs, by URL path
 * under /admin. The longest matching prefix wins. Mirrors the sidebar in
 * resources/js/components/admin/AdminSidebar.vue — keep the two in step.
 *
 * Paths that match nothing are closed to staff (full admins pass everywhere),
 * so a new module stays private until it is given a permission here.
 */
class AdminAreas
{
    /** Open to every signed-in admin account. */
    public const OPEN = [
        'logout',
        'profile',
        // The media library backs every image field, so any module can use it.
        // Deleting media is guarded by the route itself (admin.can:content).
        'media',
    ];

    /** @var array<string, list<string>> path prefix => permissions (any one grants access) */
    public const AREAS = [
        'dashboard' => ['dashboard'],

        // Reports (each group of reports follows the sidebar).
        'reports' => ['accounting'],
        'marketplace/reports' => ['accounting'],
        'reports/vendors' => ['accounting', 'marketplace'],
        'reports/cap-table' => ['company'],
        'reports/vat-return' => ['taxes'],
        'reports/tax-summary' => ['taxes'],

        // Sales
        'orders' => ['sales'],
        'invoices' => ['sales'],

        // Payments
        'payments' => ['payments'],

        // Catalog
        'products' => ['catalog'],
        'product-prices' => ['catalog'],
        'categories' => ['catalog'],
        'sub-categories' => ['catalog'],
        'product-tags' => ['catalog'],
        'product-attributes' => ['catalog'],
        'product-options' => ['catalog'],
        'product-collections' => ['catalog'],
        'product-labels' => ['catalog'],
        'brands' => ['catalog'],

        // Specifications
        'specification-groups' => ['specifications'],
        'specification-attributes' => ['specifications'],
        'specification-tables' => ['specifications'],

        // Marketing
        'reviews' => ['marketing'],
        'flash-sales' => ['marketing'],
        'discounts' => ['marketing'],

        // Inventory & warehouses
        'inventory' => ['inventory'],
        'warehouses' => ['warehouses'],

        // Shipping
        'shipping' => ['shipping'],

        // Accounting
        'accounting' => ['accounting'],

        // Company
        'company' => ['company'],

        // Taxes
        'tax' => ['taxes'],
        'taxes' => ['settings', 'taxes'],

        // Customers
        'customers' => ['customers'],
        'customer-carts' => ['customers'],
        'contacts' => ['customers'],
        'chats' => ['customers'],
        'chatbot' => ['customers'],
        'notifications' => ['customers'],

        // Marketplace
        'marketplace' => ['marketplace'],
        'sellers' => ['marketplace'],
        'affiliates' => ['marketplace'],

        // Wholesale
        'wholesale' => ['wholesale'],

        // Content
        'sliders' => ['content'],
        'videos' => ['content'],
        'partners' => ['content'],
        'pages' => ['content'],
        'footer' => ['content'],

        // SEO
        'seo' => ['seo'],

        // Locations
        'locations' => ['locations'],

        // Settings
        'settings' => ['settings'],
        'store-settings' => ['settings'],
        'retail-settings' => ['settings'],
        'system-settings' => ['settings'],
        'login-settings' => ['settings'],
        'image-settings' => ['settings'],
        'chatbot-settings' => ['settings'],
        'tools' => ['settings'],

        // Staff
        'staff' => ['staff'],
    ];

    /** Path under /admin, e.g. "orders/12/tracking". */
    public static function normalize(string $path): string
    {
        return trim(preg_replace('#^/?admin/?#', '', '/'.ltrim($path, '/')), '/');
    }

    /**
     * The permissions that open this path: [] when it is open to all admins,
     * null when no area claims it (closed to staff).
     *
     * @return list<string>|null
     */
    public static function permissionsFor(string $path): ?array
    {
        $path = self::normalize($path);

        foreach (self::OPEN as $open) {
            if ($path === $open || str_starts_with($path, $open.'/')) {
                return [];
            }
        }

        $best = null;
        foreach (self::AREAS as $prefix => $permissions) {
            if (($path === $prefix || str_starts_with($path, $prefix.'/')) && ($best === null || strlen($prefix) > strlen($best))) {
                $best = $prefix;
            }
        }

        return $best === null ? null : self::AREAS[$best];
    }

    public static function allows(Admin $admin, string $path): bool
    {
        if ($admin->isAdmin()) {
            return true;
        }

        $permissions = self::permissionsFor($path);

        return $permissions === [] || ($permissions !== null && $admin->hasAnyPermission($permissions));
    }

    /** The first admin page this account may open, used as its landing page. */
    public static function home(Admin $admin): ?string
    {
        foreach (array_keys(self::AREAS) as $prefix) {
            if (self::allows($admin, $prefix) && ! str_contains($prefix, '/')) {
                return '/admin/'.($prefix === 'reports' ? 'reports/sales' : $prefix);
            }
        }

        return null;
    }
}
