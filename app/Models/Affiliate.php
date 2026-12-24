<?php

namespace App\Models;

use App\Support\MarketplaceSettings;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/** Someone who refers buyers through ?ref= links and earns a share of their orders. */
class Affiliate extends Authenticatable
{
    use Notifiable;

    public const STATUSES = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'suspended' => 'Suspended'];

    /** The cookie that remembers which affiliate referred this browser. */
    public const COOKIE = 'aff_ref';

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'code', 'website', 'promo_method', 'status',
        'commission_rate', 'payout_method', 'payout_details', 'approved_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'password' => 'hashed',
        'approved_at' => 'datetime',
        'commission_rate' => 'float',
    ];

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /** This affiliate's own rate, or the store-wide default. */
    public function rate(): float
    {
        return $this->commission_rate ?? MarketplaceSettings::affiliateRate();
    }

    /** Up to 8 letters and digits from the name, then 4 random digits, e.g. RAHIMSTO4821. */
    public static function generateCode(string $name): string
    {
        $prefix = substr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($name))), 0, 8) ?: 'AFF';

        do {
            $code = $prefix . random_int(1000, 9999);
        } while (static::where('code', $code)->exists());

        return $code;
    }

    /** The approved affiliate whose referral cookie this request carries. */
    public static function fromCookie(Request $request): ?self
    {
        $id = $request->cookie(self::COOKIE);

        return ctype_digit((string) $id) ? static::where('status', 'approved')->find((int) $id) : null;
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(AffiliateCommission::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(AffiliatePayout::class);
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(AffiliateClick::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
