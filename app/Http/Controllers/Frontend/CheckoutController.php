<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Discount;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\State;
use App\Models\User;
use App\Services\CartService;
use App\Support\LoginMethods;
use App\Support\LoyaltyPoints;
use App\Support\OneTimeCode;
use App\Support\Pricing;
use App\Support\Seo;
use App\Support\Sms;
use App\Support\StoreSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function show(Request $request)
    {
        $items = $this->selectedItems($request);
        if (empty($items)) {
            return redirect()->route('cart')->with('error', 'Choose at least one item to check out.');
        }

        $coupon = $this->sessionCoupon($items);
        $summary = Pricing::summary($items, $coupon, pointsFrom: $this->pointsFrom($request));

        return view('frontend.checkout', [
            'items' => $items,
            'rows' => array_column($items, 'rowId'),
            'summary' => $summary,
            'points' => $this->pointsOffer($request->user(), $summary),
            'states' => $this->states(),
            'paymentMethods' => PaymentMethod::where('is_active', true)->orderBy('sort_order')->get(),
            'user' => $request->user(),
            'needsPhoneCode' => ! $request->user() && LoginMethods::guestCode(),
            'shippingOptions' => StoreSettings::shippingOptions(),
        ]);
    }

    public function applyCoupon(Request $request)
    {
        $request->validate(['coupon' => ['required', 'string', 'max:50'], 'rows' => ['array']]);
        $items = $this->selectedItems($request);
        $coupon = Pricing::coupon($request->coupon, collect($items)->sum('subtotal'), $request->user());
        session(['checkout_coupon' => $coupon->code]);

        return back()->with('success', "Coupon {$coupon->code} applied.");
    }

    public function removeCoupon()
    {
        session()->forget('checkout_coupon');

        return back();
    }

    /** Switches paying with points on or off for this checkout. */
    public function usePoints(Request $request)
    {
        session(['checkout_points' => $request->boolean('use') && $request->user()]);

        return back();
    }

    private function pointsFrom(Request $request): ?User
    {
        return session('checkout_points') ? $request->user() : null;
    }

    /**
     * What the checkout page offers a customer with points, or null while points cannot be used.
     *
     * @param  array<string, mixed>  $summary
     * @return ?array{balance: int, minimum: int, points: int, discount: float}
     */
    private function pointsOffer(?User $user, array $summary): ?array
    {
        if (! $user || StoreSettings::get('points_redeem_enabled') !== '1' || ($balance = LoyaltyPoints::balance($user)) === 0) {
            return null;
        }

        return [
            'balance' => $balance,
            'minimum' => (int) StoreSettings::get('points_min_redeem'),
            ...LoyaltyPoints::redeemable($user, $summary['product_total'] - $summary['offer_discount'] - $summary['coupon_discount']),
        ];
    }

    /** Texts a guest the code that proves the phone number is theirs. */
    public function sendPhoneCode(Request $request)
    {
        abort_unless(! $request->user() && LoginMethods::guestCode() && $this->cart->items(), 404);
        $phone = Order::mobile((string) $request->string('phone'));
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => 'Enter your full mobile number, such as 01712345678.']);
        }
        $this->checkGuestPhone($phone);

        // Many phones share one address on mobile networks, hence the generous limit.
        OneTimeCode::send("checkout:{$phone}", 'phone', "checkout:{$request->ip()}", 60, fn (string $code) => Sms::send(
            Sms::normalize($phone),
            "{$code} is your ".Seo::siteName().' order code. It expires in '.OneTimeCode::TTL_MINUTES.' minutes.',
        ));

        return response()->json(['message' => 'Code sent.']);
    }

    private function checkGuestPhone(string $phone): void
    {
        if (User::wherePhone($phone)->whereNotNull('blocked_at')->exists()) {
            throw ValidationException::withMessages(['phone' => 'We cannot take an order with this phone number. Please contact us.']);
        }
        if (Order::guestMustWait($phone)) {
            throw ValidationException::withMessages(['phone' => 'Earlier orders with this phone number are still waiting to be confirmed. Please contact us, or sign in to order more.']);
        }
    }

    /** A number proved once counts for the rest of the visit, so a later error on the form needs no new code. */
    private function confirmGuestPhone(string $phone, string $code): void
    {
        if (! LoginMethods::guestCode() || session('checkout_phone') === $phone) {
            return;
        }
        if ($problem = $code === '' ? 'Press "Send code" and enter the code we text you.' : OneTimeCode::problem("checkout:{$phone}", $code)) {
            throw ValidationException::withMessages(['phone_code' => $problem]);
        }
        session(['checkout_phone' => $phone]);
    }

    public function store(Request $request)
    {
        $usesLocations = $this->states()->isNotEmpty();
        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30', function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                if (! $request->user() && ! Order::mobile($value)) {
                    $fail('Enter your full mobile number, such as 01712345678.');
                }
            }],
            'phone_code' => ['nullable', 'string', 'max:10'],
            'emergency_phone' => ['nullable', 'string', 'max:30'],
            'state_id' => [$usesLocations ? 'required' : 'nullable', 'exists:states,id'],
            'city_id' => [$usesLocations ? 'required' : 'nullable', 'exists:cities,id'],
            'district' => [$usesLocations ? 'nullable' : 'required', 'string', 'max:100'],
            'city' => [$usesLocations ? 'nullable' : 'required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::exists('payment_methods', 'code')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'accept_terms' => ['accepted'],
        ], [
            'accept_terms.accepted' => 'Please agree to the Terms & Conditions, Refund Policy and Privacy Policy to place your order.',
        ]);

        $items = $this->selectedItems($request);
        if (empty($items)) {
            // The second click of a double click: a guest has no order list to find the first one in.
            $placed = $request->user() ? null : Order::where('is_guest', true)->where('order_number', session('guest_order'))->first();
            if ($placed) {
                return redirect()->to($placed->guestUrl());
            }

            return redirect()->route('cart')->with('error', 'Your cart has changed. Please check out again.');
        }

        $city = null;
        if ($usesLocations) {
            $city = City::with('state')->where('is_active', true)->find((int) $validated['city_id']);
            if (! $city || $city->state_id !== (int) $validated['state_id']) {
                throw ValidationException::withMessages(['city_id' => 'Choose a city in the selected district.']);
            }
        }

        $user = $request->user();
        // Where to send someone whose order may already be in.
        $fallback = $user ? 'orders' : 'cart';

        if (! $user) {
            // The number decides which customer record the order belongs to.
            $validated['phone'] = Order::mobile($validated['phone']);
        }

        // A double-click or a second tab must not place the same order twice.
        $lock = Cache::lock('checkout:' . ($user?->id ?? $validated['phone']), 30);
        if (! $lock->get()) {
            return redirect()->route($fallback)->with('error', 'Your order is already being placed. Please wait a moment before trying again.');
        }

        try {
            // Re-read the cart now that we hold the lock: a parallel checkout may have just emptied it.
            $items = $this->selectedItems($request);
            if (empty($items)) {
                return redirect()->route($fallback)->with('error', 'Your cart has changed. Please check it and try again.');
            }
            if (! $user) {
                $this->checkGuestPhone($validated['phone']);
                $this->confirmGuestPhone($validated['phone'], trim($validated['phone_code'] ?? ''));
            }

            $coupon = $this->sessionCoupon($items);
            $summary = Pricing::summary($items, $coupon, $city, pointsFrom: $this->pointsFrom($request));
            $orders = $this->placeOrders($items, $summary, $coupon, $city, $validated, $user);

            // Still under the lock, so a queued duplicate request finds the cart empty.
            foreach ($items as $item) {
                $this->cart->remove($item['rowId']);
            }
            session()->forget(['checkout_coupon', 'checkout_points']);
        } finally {
            $lock->release();
        }

        $this->trackPurchases($orders);

        $numbers = collect($orders)->pluck('order_number')->implode(' and ');
        $message = "Order {$numbers} placed. Pay the advance to confirm it.";

        if (! $user) {
            session(['guest_order' => $orders[0]->order_number]);

            // The page links to the other order when air and sea items were split.
            return redirect()->to($orders[0]->guestUrl())->with('success', $message);
        }

        return count($orders) === 1
            ? redirect()->route('orders.show', $orders[0]->order_number)->with('success', $message)
            : redirect()->route('orders')->with('success', "Orders {$numbers} placed — air and sea items ship separately. Pay the advance on each to confirm them.");
    }

    /**
     * Creates the order(s) in one transaction, re-checking under row locks what
     * may have changed since the cart was priced: stock, flash-sale units and
     * the coupon's usage limit.
     *
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $summary
     * @param  array<string, mixed>  $validated
     * @return list<Order>
     */
    private function placeOrders(array $items, array $summary, ?Discount $coupon, ?City $city, array $validated, ?User $user): array
    {
        return DB::transaction(function () use ($items, $summary, $coupon, $city, $validated, $user) {
            $this->lockPoints($summary, $user);
            $this->reserveStock($items);
            $customer = $user ?? User::forGuestOrder($validated['phone'], [
                'name' => $validated['name'],
                'district' => $city?->state->name ?? $validated['district'],
                'city' => $city?->name ?? $validated['city'],
                'address' => $validated['address'],
            ]);

            if ($coupon) {
                $coupon = Discount::lockForUpdate()->find($coupon->id);
                if (! $coupon || $coupon->status !== 'active' || ($coupon->per_customer_limit && $coupon->usesBy($customer) >= $coupon->per_customer_limit)) {
                    session()->forget('checkout_coupon');
                    throw ValidationException::withMessages(['coupon' => 'Your coupon can no longer be used. Review your order and place it again.']);
                }
            }

            $groups = collect($items)->groupBy('shipping_method');
            $affiliateId = \App\Models\Affiliate::fromCookie(request())?->id;
            $orders = [];
            $remaining = $summary;

            foreach ($groups->values() as $index => $lines) {
                $last = $index === $groups->count() - 1;
                $share = $summary['product_total'] > 0 ? $lines->sum('subtotal') / $summary['product_total'] : 1 / $groups->count();
                // Split order-level amounts by value; the last order takes the rounding remainder.
                $part = fn (string $key) => $last ? $remaining[$key] : round($summary[$key] * $share, 2);
                $delivery = $index === 0 ? $summary['delivery_fee'] : 0;
                $amounts = [
                    'offer_discount' => $part('offer_discount'),
                    'coupon_discount' => $part('coupon_discount'),
                    'points_discount' => $part('points_discount'),
                    'tax_total' => $part('tax_total'),
                ];
                $total = $last ? $remaining['final_price'] : round(($summary['final_price'] - $summary['delivery_fee']) * $share, 2) + $delivery;
                $payNow = $last ? $remaining['pay_now'] : round($total * $summary['advance_percent'] / 100, 2);
                $points = $last ? $remaining['points_used'] : (int) round($summary['points_used'] * $share);
                $remaining['points_used'] -= $points;
                foreach ($amounts as $key => $value) {
                    $remaining[$key] = round($remaining[$key] - $value, 2);
                }
                $remaining['final_price'] = round($remaining['final_price'] - $total, 2);
                $remaining['pay_now'] = round($remaining['pay_now'] - $payNow, 2);

                $order = Order::create([
                    'terms_accepted_at' => now(),
                    'user_id' => $customer->id,
                    'is_guest' => ! $user,
                    'order_number' => Order::newNumber(),
                    'customer_name' => $validated['name'],
                    'customer_email' => $user?->email,
                    'customer_phone' => $validated['phone'],
                    'emergency_phone' => $validated['emergency_phone'] ?? null,
                    'shipping_address' => $validated['address'],
                    'district' => $city?->state->name ?? $validated['district'],
                    'city' => $city?->name ?? $validated['city'],
                    'notes' => $validated['notes'] ?? null,
                    'shipping_method' => $lines->first()['shipping_method'],
                    'payment_method' => $validated['payment_method'],
                    'subtotal' => round($lines->sum('subtotal'), 2),
                    ...$amounts,
                    'coupon_code' => $coupon?->code,
                    'points_used' => $points,
                    'affiliate_id' => $affiliateId,
                    'tax_included' => $summary['tax_included'],
                    'tax_name' => $summary['tax_name'],
                    'tax_percent' => $summary['tax_name'] ? $summary['tax_percent'] : null,
                    'delivery_fee' => $delivery,
                    'free_shipping' => $summary['free_shipping'],
                    'total_price' => $total,
                    'pay_now_amount' => $payNow,
                    'pay_on_delivery_amount' => round($total - $payNow, 2),
                    'status' => 'pending',
                    'payment_status' => 'unpaid',
                ]);

                foreach ($lines as $line) {
                    $order->items()->create([
                        'product_id' => $line['product_id'],
                        'product_variant_id' => $line['variant_id'],
                        'options' => $line['options'] ?? null,
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'subtotal' => $line['subtotal'],
                    ]);

                    if (! Pricing::claimFlashPrice($line)) {
                        throw ValidationException::withMessages(['rows' => "The flash sale on {$line['product']['title']} has sold out. Your cart now shows the current price."]);
                    }
                }

                Product::refreshSoldFor(collect($lines)->pluck('product_id')->all());

                $orders[] = $order;
            }

            $coupon?->increment('used_count');

            // Remember the delivery details for next time.
            $user?->update(array_filter([
                'phone' => $user->phone ?: $validated['phone'],
                'emergency_phone' => $validated['emergency_phone'] ?? $user->emergency_phone,
                'district' => $city?->state->name ?? $validated['district'],
                'city' => $city?->name ?? $validated['city'],
                'address' => $validated['address'],
            ]));

            // Split orders from one checkout share a timestamp (coupon uses are counted per checkout).
            if (count($orders) > 1) {
                Order::whereIn('id', collect($orders)->pluck('id'))->update(['created_at' => $orders[0]->created_at]);
            }

            return $orders;
        });
    }

    /**
     * Locks each product/variant row and refuses the order if any line has run out.
     *
     * @param  list<array<string, mixed>>  $items
     */
    private function reserveStock(array $items): void
    {
        $errors = [];
        foreach (CartService::shortages($items) as ['line' => $line, 'available' => $available]) {
            $errors['rows'][] = $available > 0
                ? "Only {$available} of {$line['product']['title']} left in stock. Lower the quantity in your cart."
                : "{$line['product']['title']} is out of stock. Remove it from your cart to continue.";
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * One purchase event per order (air and sea items become separate orders).
     *
     * @param  list<Order>  $orders
     */
    private function trackPurchases(array $orders): void
    {
        foreach ($orders as $order) {
            $order->loadMissing('items');
            \App\Support\Tracking::flash('purchase', \App\Support\Tracking::ecommerce(
                $order->items->map(fn ($line) => \App\Support\Tracking::cartItem([
                    'product_id' => $line->product_id,
                    'variant_id' => $line->product_variant_id,
                    'quantity'   => $line->quantity,
                    'unit_price' => $line->unit_price,
                ]))->all(),
                (float) $order->total_price,
                array_filter([
                    'transaction_id' => $order->order_number,
                    'shipping'       => (float) $order->delivery_fee,
                    'tax'            => (float) $order->tax_total,
                    'coupon'         => $order->coupon_code,
                    'payment_type'   => $order->payment_method,
                ], fn ($v) => $v !== null && $v !== ''),
            ));
        }
    }

    /**
     * Points can be spent once: the customer's record is locked first, so a checkout running at the
     * same moment on the other site has to finish before the balance is read.
     *
     * @param  array<string, mixed>  $summary
     */
    private function lockPoints(array $summary, ?User $user): void
    {
        if ($summary['points_used'] > 0 && LoyaltyPoints::balance(User::lockForUpdate()->findOrFail($user->id)) < $summary['points_used']) {
            throw ValidationException::withMessages(['points' => 'Your points balance has changed. Review your order and place it again.']);
        }
    }

    /** Cart lines chosen on the cart page (all of them when none are named). */
    private function selectedItems(Request $request): array
    {
        $rows = array_filter((array) ($request->input('rows') ?? explode(',', (string) $request->query('items', ''))));
        $items = $this->cart->items();

        return $rows ? array_values(array_filter($items, fn ($item) => in_array($item['rowId'], $rows))) : $items;
    }

    private function sessionCoupon(array $items): ?Discount
    {
        if (! $code = session('checkout_coupon')) {
            return null;
        }

        try {
            return Pricing::coupon($code, collect($items)->sum('subtotal'), auth()->user());
        } catch (ValidationException) {
            session()->forget('checkout_coupon');

            return null;
        }
    }

    private function states()
    {
        return State::where('is_active', true)
            ->whereHas('country', fn ($q) => $q->where('is_active', true))
            ->with(['cities' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->orderBy('name')
            ->get(['id', 'name', 'country_id']);
    }
}
