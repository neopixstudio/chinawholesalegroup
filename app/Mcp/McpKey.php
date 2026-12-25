<?php

namespace App\Mcp;

use App\Models\Admin;
use App\Models\McpAdminKey;
use App\Models\McpSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Str;

/**
 * Settings of the Claude connector (MCP), managed in Admin → Settings → Claude — nothing comes from .env:
 * - whether the connector is switched on, for everyone (off by default);
 * - one secret link per full admin, stored encrypted. Claude acts as the admin whose link is used. A link
 *   stops working when that account is deleted, deactivated or made staff.
 */
class McpKey
{
    public function enabled(): bool
    {
        return (bool) McpSetting::query()->find(1)?->enabled;
    }

    public function setEnabled(bool $enabled): void
    {
        McpSetting::query()->updateOrCreate(['id' => 1], ['enabled' => $enabled]);
    }

    /** Only full admins: staff permissions are per admin page and would not hold here. */
    public static function allowed(?Admin $admin): bool
    {
        return $admin !== null && $admin->isAdmin() && $admin->is_active;
    }

    /** Make a new key for this admin; their old link stops working at once, other admins' links stay. */
    public function regenerate(Admin $admin): string
    {
        $key = Str::random(64);

        McpAdminKey::query()->updateOrCreate(['admin_id' => $admin->getKey()], [
            'secret_key' => $key,
            'key_hash' => hash('sha256', $key),
            'key_generated_at' => now(),
        ]);

        return $key;
    }

    public function row(Admin $admin): ?McpAdminKey
    {
        return McpAdminKey::query()->where('admin_id', $admin->getKey())->first();
    }

    /** Null without a key, or when it was saved under another APP_KEY and cannot be shown any more. */
    public function link(Admin $admin): ?string
    {
        try {
            $key = $this->row($admin)?->secret_key;
        } catch (DecryptException) {
            return null;
        }

        return $key === null ? null : rtrim((string) config('app.url'), '/').'/mcp/'.$key;
    }

    /** The admin a link belongs to; null for a wrong key or an account that may not use one. */
    public function adminFor(string $key): ?Admin
    {
        if ($key === '') {
            return null;
        }
        $adminId = McpAdminKey::query()->where('key_hash', hash('sha256', $key))->value('admin_id');
        $admin = $adminId === null ? null : Admin::query()->whereKey($adminId)->first();

        return self::allowed($admin) ? $admin : null;
    }
}
