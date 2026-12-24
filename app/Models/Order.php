<?php

namespace App\Models;

use App\Support\LoyaltyPoints;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class Order extends Model
{
    /** customer_phone without the usual separators. */
    private const PHONE_SQL = "REPLACE(REPLACE(REPLACE(customer_phone, ' ', ''), '-', ''), '+', '')";

    /** Where the customer placed it. Staff enter everything except website orders. */
    public const SOURCES = ['website' => 'Website', 'facebook' => 'Facebook', 'whatsapp' => 'WhatsApp', 'phone' => 'Phone', 'other' => 'Other'];

    /** In the order they normally happen. */
    public const STATUSES = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'processing' => 'Processing',
        'packed' => 'Packed',
        'handed_to_courier' => 'Handed to courier',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'rto' => 'RTO (Returned to origin)',
        'cancelled' => 'Cancelled',
    ];

    /** Still on their way to the customer. */
    public const OPEN = ['pending', 'confirmed', 'processing', 'packed', 'handed_to_courier', 'shipped'];

    /** No longer sales: the goods are back in stock and the sale is reversed in the books. */
    public const VOID = ['cancelled', 'rto'];

    /** Air and sea come from China; local orders are delivered from stock in Bangladesh. */
    public const SHIPPING = ['air' => 'Air', 'sea' => 'Sea', 'local' => 'Local delivery'];

    /** Couriers offered by name. Any other can be typed on an order. */
    public const COURIERS = ['Pathao', 'Steadfast', 'RedX', 'Sundarban Courier', 'SA Paribahan', 'Paperfly', 'eCourier'];

    protected $fillable = [
        'user_id',
        'order_number',
        'customer_name',
        'customer_email',
        'customer_phone',
        'shipping_address',
        'shipping_method',
        'payment_method',
        'total_price',
        'pay_now_amount',
        'pay_on_delivery_amount',
        'status',
        'payment_status',
        'tracking_number',
        'courier_name',
        'tracking_status',
        'estimated_delivery',
        'tracking_notes',
        'return_status',
        'return_reason',
        'return_notes',
        'subtotal',
        'offer_discount',
        'coupon_code',
        'coupon_discount',
        'tax_total',
        'tax_included',
        'tax_name',
        'tax_percent',
        'delivery_fee',
        'free_shipping',
        'amount_paid',
        'emergency_phone',
        'district',
        'city',
        'notes',
        'currency',
        'exchange_rate',
        'terms_accepted_at',
        'source',
        'created_by',
        'manual_discount',
        'is_guest',
        'points_used',
        'affiliate_id',
        'points_discount',
    ];

    /** @var list<int> Products whose sold count to refresh once this order is deleted. */
    public array $soldProductIds = [];

    /** Date for the next receipt posting when it is not today; not a column. */
    public ?string $receiptDate = null;

    protected $casts = [
        'tax_included' => 'boolean',
        'free_shipping' => 'boolean',
        'is_guest' => 'boolean',
    ];

    protected $appends = ['status_label', 'shipping_label'];

    /** Null when the status column was not loaded. */
    public function getStatusLabelAttribute(): ?string
    {
        $status = $this->attributes['status'] ?? null;

        return self::STATUSES[$status] ?? $status;
    }

    /** Null when the shipping method was not loaded. */
    public function getShippingLabelAttribute(): ?string
    {
        $method = $this->attributes['shipping_method'] ?? null;

        return self::SHIPPING[$method] ?? $method;
    }

    /** Typing "redx " or "PATHAO" saves the usual spelling, so reports keep one courier together. */
    public function setCourierNameAttribute(?string $name): void
    {
        $name = trim((string) $name);
        $known = collect(self::COURIERS)->first(fn ($courier) => strcasecmp($courier, $name) === 0);

        $this->attributes['courier_name'] = $known ?? ($name === '' ? null : $name);
    }

    /** The couriers offered by name plus every other one used on an order, as [lowercase name => name]. */
    public static function couriers(): array
    {
        return collect(self::COURIERS)
            ->concat(static::query()->whereNotNull('courier_name')->distinct()->orderBy('courier_name')->pluck('courier_name'))
            ->map(fn ($name) => trim($name))
            ->filter()
            ->unique(fn ($name) => mb_strtolower($name))
            ->mapWithKeys(fn ($name) => [mb_strtolower($name) => $name])
            ->all();
    }

    public static function newNumber(): string
    {
        return 'ORD-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
    }

    public function isVoid(): bool
    {
        return in_array($this->status, self::VOID, true);
    }

    /**
     * What the customer has paid so far. Verified payments set amount_paid;
     * otherwise it follows the payment status. Pass attributes (such as
     * getOriginal()) to work it out for another state of the order.
     */
    public function collectedAmount(?array $attributes = null): float
    {
        $a = $attributes ?? $this->getAttributes();

        return match ($a['payment_status'] ?? null) {
            'paid' => (float) ($a['total_price'] ?? 0),
            'partially_paid' => (float) ($a['amount_paid'] ?? $a['pay_now_amount'] ?? 0),
            default => 0.0,
        };
    }

    public function dueAmount(): float
    {
        return round(max((float) $this->total_price - $this->collectedAmount(), 0), 2);
    }

    /**
     * Find orders by order number, customer name, email, phone or tracking number.
     *
     * Phone numbers match however either side is written: "+880 1712-345678"
     * finds "01712345678" and the other way round.
     */
    public function scopeSearch(Builder $query, string $search, array $alsoIn = []): void
    {
        $search = trim($search);

        if ($search === '') {
            return;
        }

        $query->where(function (Builder $q) use ($search, $alsoIn) {
            $columns = ['order_number', 'customer_name', 'customer_email', 'customer_phone', 'tracking_number', ...$alsoIn];

            foreach ($columns as $column) {
                $q->orWhere($column, 'like', "%{$search}%");
            }

            if (preg_match('/^[\d\s+().-]+$/', $search)) {
                $digits = self::phoneDigits($search);

                if (strlen($digits) >= 4) {
                    $q->orWhereRaw(self::PHONE_SQL.' like ?', ["%{$digits}%"]);
                }
            }
        });
    }

    /** Only the digits, without the country code: "+880 1712-345678" becomes "01712345678". */
    public static function phoneDigits(?string $phone): string
    {
        return preg_replace('/^(00)?88(?=01)/', '', preg_replace('/\D/', '', (string) $phone));
    }

    /** A Bangladeshi mobile number as 01XXXXXXXXX, or null when it is not one. */
    public static function mobile(?string $phone): ?string
    {
        $digits = self::phoneDigits($phone);

        return preg_match('/^01[3-9]\d{8}$/', $digits) ? $digits : null;
    }

    /** Unpaid orders one phone number can have waiting for confirmation without an account: each one holds stock. */
    private const OPEN_GUEST_ORDERS = 3;

    public static function guestMustWait(string $phone): bool
    {
        // Air and sea orders of one checkout share a timestamp and count once.
        return static::where('is_guest', true)->where('customer_phone', $phone)
            ->where('status', 'pending')->where('payment_status', 'unpaid')
            ->distinct()->count('created_at') >= self::OPEN_GUEST_ORDERS;
    }

    /** Private link to an order placed without an account. Signed without the domain, like the reminder links. */
    public function guestUrl(string $route = 'orders.guest'): string
    {
        return url(URL::signedRoute($route, ['number' => $this->order_number], absolute: false));
    }

    /** The other orders of the same checkout: air and sea items ship separately. */
    public function checkoutSiblings(): Collection
    {
        return static::where('user_id', $this->user_id)->where('is_guest', $this->is_guest)
            ->where('customer_phone', $this->customer_phone)->where('created_at', $this->created_at)
            ->whereKeyNot($this->id)->whereNotNull('user_id')->orderBy('id')->get();
    }

    /** The phone's digits when it is a full number; "N/A" or "0" does not identify anyone. */
    private function fullPhone(): ?string
    {
        $digits = self::phoneDigits($this->customer_phone);

        return strlen($digits) >= 10 ? $digits : null;
    }

    /** Orders with the same phone number as any of these, however it was written. */
    private static function wherePhoneOf(Builder $query, Collection $orders, string $boolean = 'and'): Builder
    {
        $phones = $orders->map(fn (Order $order) => $order->fullPhone())->filter()->unique()
            ->flatMap(fn ($digits) => [$digits, "88{$digits}", "0088{$digits}"])->values()->all();

        return $query->whereIn(DB::raw(self::PHONE_SQL), $phones, $boolean);
    }

    /**
     * Set possible_duplicates on each order: the numbers of other orders from
     * the same phone placed within 24 hours of it, before or after. Cancelled
     * and returned orders are settled, so they neither give nor get a warning.
     *
     * @param  Collection<int, Order>  $orders
     */
    public static function loadPossibleDuplicates(Collection $orders): void
    {
        $nearby = $orders->isEmpty() ? collect() : self::wherePhoneOf(static::query(), $orders)
            ->whereNotIn('status', self::VOID)
            ->whereBetween('created_at', [$orders->min('created_at')->copy()->subDay(), $orders->max('created_at')->copy()->addDay()])
            ->orderBy('created_at')->orderBy('id')
            ->get(['id', 'order_number', 'user_id', 'customer_phone', 'shipping_method', 'created_at']);

        foreach ($orders as $order) {
            $phone = $order->isVoid() ? null : $order->fullPhone();

            $order->setAttribute('possible_duplicates', $phone === null ? [] : $nearby->filter(fn (Order $other) => $other->id !== $order->id
                && $other->fullPhone() === $phone
                && $other->created_at->between($order->created_at->copy()->subDay(), $order->created_at->copy()->addDay())
                && ! $order->isSameCheckoutAs($other)
            )->pluck('order_number')->values()->all());
        }
    }

    /** Checkout splits a mixed cart into one order per shipping method, all with the same timestamp. */
    private function isSameCheckoutAs(Order $other): bool
    {
        return $this->user_id && $this->user_id === $other->user_id
            && $this->created_at->equalTo($other->created_at)
            && $this->shipping_method !== $other->shipping_method;
    }

    /**
     * Set customer_rto_count on each order: how many other orders by the same
     * customer came back undelivered. The same account, phone or email is the
     * same customer, so a new account with a known phone number still counts.
     *
     * @param  Collection<int, Order>  $orders
     */
    public static function loadCustomerRtoCounts(Collection $orders): void
    {
        $email = fn (Order $order) => mb_strtolower(trim((string) $order->customer_email)) ?: null;

        $returned = $orders->isEmpty() ? collect() : static::query()
            ->where('status', 'rto')
            ->where(fn (Builder $q) => self::wherePhoneOf($q
                ->whereIn('user_id', $orders->pluck('user_id')->filter()->unique()->all())
                ->orWhereIn(DB::raw('LOWER(customer_email)'), $orders->map($email)->filter()->unique()->all()), $orders, 'or'))
            ->get(['id', 'user_id', 'customer_email', 'customer_phone']);

        foreach ($orders as $order) {
            $order->setAttribute('customer_rto_count', $returned->filter(fn (Order $other) => $other->id !== $order->id && (
                ($order->user_id && $other->user_id === $order->user_id)
                || ($order->fullPhone() && $other->fullPhone() === $order->fullPhone())
                || ($email($order) && $email($other) === $email($order))
            ))->count());
        }
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(ContactMessage::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The staff member who entered the order; null when the customer placed it. */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    public function affiliateCommission(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(AffiliateCommission::class);
    }

    public function sellerEarnings(): HasMany
    {
        return $this->hasMany(SellerEarning::class);
    }

    /** Reversing the books and restocking (see OrderObserver) happens with the delete, or not at all. */
    public function delete(): ?bool
    {
        return DB::transaction(fn () => parent::delete());
    }

    protected static function booted(): void
    {
        // Points are fixed at delivery; an order that turns out not to be delivered earns none.
        static::saving(function (Order $order) {
            if ($order->isDirty('status')) {
                $order->points_earned = $order->status === 'delivered' ? LoyaltyPoints::earned($order) : null;
            }
        });
        // Keep the public "sold" count real: cancelling / restoring an order changes it.
        static::updated(function (Order $order) {
            if ($order->wasChanged('status')) {
                Product::refreshSoldFor($order->items()->pluck('product_id')->all());
            }
        });
        // Read the products before the delete cascades to the order lines.
        static::deleting(function (Order $order) {
            $order->soldProductIds = $order->items()->pluck('product_id')->map(fn ($id) => (int) $id)->values()->all();
        });
        static::deleted(fn (Order $order) => Product::refreshSoldFor($order->soldProductIds));
    }
}
