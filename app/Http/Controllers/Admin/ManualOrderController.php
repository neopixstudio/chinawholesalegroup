<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\ManualOrder;
use App\Support\StoreSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Throwable;

/** Entering orders received by Facebook, WhatsApp or phone. */
class ManualOrderController extends Controller
{
    private const FIELD_NAMES = ['items' => 'products', 'items.*.quantity' => 'quantity', 'discount_value' => 'discount', 'delivery_fee' => 'delivery charge'];

    public function create()
    {
        return Inertia::render('admin/orders/Create', [
            'sources' => Arr::except(Order::SOURCES, 'website'),
            'shippingMethods' => Order::SHIPPING,
            'paymentMethods' => PaymentMethod::where('is_active', true)->orderBy('sort_order')->get(['code', 'name']),
            'offer' => ['title' => StoreSettings::get('offer_title'), 'percent' => StoreSettings::offerPercent()],
            'cities' => City::where('is_active', true)
                ->whereHas('state', fn ($q) => $q->where('is_active', true)->whereHas('country', fn ($q) => $q->where('is_active', true)))
                ->with('state:id,name')->orderBy('name')->get()
                ->map(fn ($city) => ['name' => $city->name, 'district' => $city->state->name, 'fee' => (float) $city->shipping_fee]),
        ]);
    }

    /** Customers by name, email or phone, however the number is written. */
    public function customers(Request $request)
    {
        $search = trim((string) $request->string('search'));
        if (mb_strlen($search) < 2) {
            return response()->json(['customers' => []]);
        }

        $isPhone = preg_match('/^[\d\s+().-]+$/', $search) && strlen(Order::phoneDigits($search)) >= 4;
        $customers = User::query()
            ->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")
                ->when($isPhone, fn ($q) => $q->orWhere(fn ($q) => $q->wherePhone($search, exact: false))))
            ->latest()->limit(10)->get(['id', 'name', 'email', 'phone', 'login_phone', 'district', 'city', 'address']);

        // Warn before taking another order from someone whose parcels came back.
        $orders = $customers->map(fn ($user) => new Order(['user_id' => $user->id, 'customer_email' => $user->email, 'customer_phone' => $user->phone]));
        Order::loadCustomerRtoCounts(new Collection($orders->all()));

        return response()->json(['customers' => $customers->map(fn ($user, $i) => [
            ...$user->only(['id', 'name', 'email', 'district', 'city', 'address']),
            'phone' => $user->phone ?: ($user->login_phone ? Order::phoneDigits($user->login_phone) : null),
            'rto_count' => $orders[$i]->customer_rto_count,
        ])->values()]);
    }

    /** Products on sale by name, SKU or 1688 ID, with what is needed to choose one. */
    public function products(Request $request)
    {
        $search = trim((string) $request->string('search'));
        if (mb_strlen($search) < 2) {
            return response()->json(['products' => []]);
        }

        $products = Product::with(['images', 'variants', 'options'])->where('is_active', true)
            ->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('external_id', $search)
                ->orWhereHas('variants', fn ($q) => $q->where('sku', 'like', "%{$search}%")))
            ->orderBy('title')->limit(15)->get();

        return response()->json(['products' => $products->map(fn ($product) => [
            'id' => $product->id,
            'title' => $product->title,
            'image' => $product->primary_image_url,
            'price' => (float) $product->base_price,
            'stock' => (int) ($product->variants->isEmpty() ? $product->stock : $product->variants->sum('stock')),
            'minimum' => $product->minOrderQuantity(),
            'variants' => $product->variants->map(fn ($variant) => [
                ...$variant->only(['id', 'name', 'sku']),
                'price' => (float) ($variant->price ?? $product->base_price),
                'stock' => (int) $variant->stock,
            ])->values(),
            'options' => $product->options->map(fn ($option) => [
                ...$option->only(['id', 'name', 'type', 'is_required']),
                'values' => $option->values ?? [],
            ])->values(),
        ])]);
    }

    public function quote(Request $request)
    {
        $data = $request->validate($this->priceRules($request), [], self::FIELD_NAMES);

        return response()->json(ManualOrder::quote($data, empty($data['customer_id']) ? null : User::find($data['customer_id'])));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            ...$this->priceRules($request),
            'expected_total' => ['required', 'numeric'],
            'key' => ['required', 'uuid'],
            'source' => ['required', Rule::in(array_keys(Arr::except(Order::SOURCES, 'website')))],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30', $this->newToUs($request, 'phone')],
            'email' => ['nullable', 'email', 'max:255', $this->newToUs($request, 'email')],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:1000'],
            'shipping_method' => ['required', Rule::in(array_keys(Order::SHIPPING))],
            'payment_method' => ['required', Rule::exists('payment_methods', 'code')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], self::FIELD_NAMES);

        // A double click, or trying again after a lost connection, must not place the order twice.
        $key = "manual-order:{$data['key']}";
        if (! Cache::add($key, true, now()->addDay())) {
            return response()->json(['message' => 'This order was already submitted. Check the order list before entering it again.'], 409);
        }

        try {
            $order = ManualOrder::place($data, $request->user('admin'));
        } catch (Throwable $e) {
            Cache::forget($key);

            throw $e;
        }

        return response()->json(['order_number' => $order->order_number], 201);
    }

    /** @return array<string, mixed> */
    private function priceRules(Request $request): array
    {
        return [
            'customer_id' => ['nullable', 'integer', 'exists:users,id', function (string $attribute, mixed $value, \Closure $fail) {
                if (User::whereKey($value)->whereNotNull('blocked_at')->exists()) {
                    $fail('This customer is blocked. Unblock them under Customers to take an order.');
                }
            }],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.options' => ['nullable', 'array'],
            'apply_offer' => ['boolean'],
            'discount_type' => ['required', 'in:fixed,percent'],
            'discount_value' => ['nullable', 'numeric', 'min:0', $request->input('discount_type') === 'percent' ? 'max:100' : 'max:99999999'],
            'delivery_fee' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ];
    }

    /** A new customer must not be a second account for someone already in the list. */
    private function newToUs(Request $request, string $field): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($request, $field) {
            if ($request->filled('customer_id') || ! is_string($value)) {
                return;
            }
            if ($field === 'phone' && strlen(Order::phoneDigits($value)) < 10) {
                $fail('Enter the full phone number.');

                return;
            }

            $existing = $field === 'phone'
                ? User::wherePhone($value)->first()
                : User::whereRaw('LOWER(email) = ?', [mb_strtolower($value)])->first();
            if ($existing) {
                $fail("{$existing->name} is already a customer with this ".($field === 'phone' ? 'phone number' : 'email').'. Choose them under Existing customer; you can still change the name on this order.');
            }
        };
    }
}
