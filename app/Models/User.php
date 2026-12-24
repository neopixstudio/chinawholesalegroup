<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'customer_group_id', 'phone', 'emergency_phone', 'district', 'city', 'address', 'avatar'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /** Each of these lets a customer sign in. */
    private const SIGN_IN = ['email', 'password', 'google_id', 'facebook_id', 'login_phone'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'cart_reminders_off_at' => 'datetime',
            'blocked_at' => 'datetime',
        ];
    }

    /** Customers with this phone number, however it was written; part of a number finds it too unless $exact. */
    public function scopeWherePhone(Builder $query, string $phone, bool $exact = true): void
    {
        $digits = Order::phoneDigits($phone);
        $sql = "REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', '')";

        $query->where(fn (Builder $q) => $exact
            ? $q->whereIn(DB::raw($sql), [$digits, "88{$digits}", "0088{$digits}"])->orWhere('login_phone', "88{$digits}")
            : $q->whereRaw("{$sql} like ?", ["%{$digits}%"])->orWhere('login_phone', 'like', "%{$digits}%"));
    }

    /** Customers known only from orders: they have never had a way to sign in. */
    public function scopeWithoutAccount(Builder $query): void
    {
        foreach (self::SIGN_IN as $column) {
            $query->whereNull($column);
        }
    }

    public function hasAccount(): bool
    {
        return collect(self::SIGN_IN)->contains(fn ($column) => filled($this->getAttribute($column)));
    }

    /**
     * The customer an order without an account belongs to: whoever already has this phone
     * number, or a new record. Nothing they saved is changed, as anyone can type a number.
     *
     * @param  array{name: string, district: ?string, city: ?string, address: string}  $details
     */
    public static function forGuestOrder(string $phone, array $details): self
    {
        $known = static::wherePhone($phone)->orderBy('id')->get();

        return $known->firstWhere('login_phone', "88{$phone}") ?? $known->first(fn (User $user) => ! $user->hasAccount()) ?? $known->first()
            ?? static::create(['phone' => $phone, ...$details]);
    }

    public function wishlists(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function customerGroup(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class);
    }

    public function cartItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function cartReminders(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CartReminder::class);
    }

    public function lastCartReminder(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CartReminder::class)->latestOfMany();
    }

    public function orders(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Orders the customer may open in their account. An order placed without signing in is
     * linked by the phone number typed at checkout, so it only shows to someone who has
     * proved that number is theirs.
     */
    public function ownOrders(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->orders()->where(fn (Builder $q) => $q->where('is_guest', false)
            ->when($this->login_phone, fn (Builder $q, string $phone) => $q->orWhere('customer_phone', substr($phone, 2))));
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function tickets(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ContactMessage::class);
    }

    public function chatMessages(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar ? asset('storage/' . $this->avatar) : null;
    }

    /** Loyalty points left to spend. */
    public function points(): int
    {
        return \App\Support\LoyaltyPoints::balance($this);
    }
}
