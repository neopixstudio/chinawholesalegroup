<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class Admin extends Authenticatable
{
    use Notifiable, TwoFactorAuthenticatable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_STAFF = 'staff';

    /**
     * All available permission modules that can be granted to staff.
     */
    public const PERMISSIONS = [
        'dashboard'      => 'Dashboard & Analytics',
        'sales'          => 'Sales (Orders, Returns, Invoices, Tracking)',
        'payments'       => 'Payments (Transactions, Logs, Methods)',
        'catalog'        => 'Catalog (Products, Categories, Prices, Brands)',
        'specifications' => 'Specifications (Tables, Attributes)',
        'marketing'      => 'Marketing (Flash sales, Discounts, Reviews)',
        'inventory'      => 'Inventory & Suppliers (Stock, POs, Adjustments)',
        'warehouses'     => 'Warehouses & Stock Transfers',
        'shipping'       => 'Shipping Calculator (Rates, Carriers, Categories)',
        'accounting'     => 'Accounting & Financial Reports',
        'company'        => 'Company Profile & Equity',
        'taxes'          => 'Taxes, Customs & HS Codes',
        'customers'      => 'Customers, Carts & Inquiries',
        'marketplace'    => 'Marketplace & Vendors',
        'wholesale'      => 'Wholesale Management',
        'content'        => 'Content & Pages (Sliders, Videos, Partners, Footer)',
        'locations'      => 'Locations (Countries, States, Cities)',
        'settings'       => 'Store & General Settings',
        'seo'            => 'SEO (Settings, Manager, Redirects, 404s)',
        'staff'          => 'Staff & Roles Management',
    ];

    /** Same defaults as the admins table, so a freshly created model reads like a saved one. */
    protected $attributes = [
        'role' => 'admin',
        'is_active' => true,
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'permissions',
        'is_active',
        'phone',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'permissions'       => 'array',
            'is_active'         => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'superadmin'], true);
    }

    public function isStaff(): bool
    {
        return $this->role === self::ROLE_STAFF;
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if (!$this->is_active) {
            return false;
        }

        $perms = $this->permissions ?? [];
        return in_array($permission, $perms, true) || in_array('*', $perms, true);
    }

    public function hasAnyPermission(array $permissions): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if (!$this->is_active) {
            return false;
        }

        $perms = $this->permissions ?? [];
        if (in_array('*', $perms, true)) {
            return true;
        }

        return !empty(array_intersect($permissions, $perms));
    }
}
