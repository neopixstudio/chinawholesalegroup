<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * The lines of customers' orders that are this seller's products. Sellers see who
 * ordered and where it goes (city only), never the customer's phone, email or address.
 */
class OrderController extends Controller
{
    public function index(Request $request)
    {
        $lines = $this->lines()
            ->with(['order:id,order_number,status,customer_name,city,created_at', 'product:id,title,slug', 'product.images', 'earning'])
            ->when($request->filled('status'), fn ($q) => $q->where('fulfilment_status', $request->string('status')))
            ->when($request->filled('search'), fn ($q) => $q->whereHas('order', fn ($o) => $o->where('order_number', 'like', '%' . $request->string('search') . '%')))
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (OrderItem $item) => self::present($item));

        return Inertia::render('seller/orders/Index', [
            'lines' => $lines,
            'filters' => $request->only(['status', 'search']),
            'fulfilment' => OrderItem::FULFILMENT,
        ]);
    }

    public function update(Request $request, int $item)
    {
        $item = $this->lines()->with('order')->findOrFail($item);
        $steps = array_keys(OrderItem::FULFILMENT);

        $validated = $request->validate([
            'fulfilment_status' => ['required', Rule::in($steps)],
            'fulfilment_tracking' => ['nullable', 'string', 'max:120'],
            'fulfilment_note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($item->order->isVoid()) {
            throw ValidationException::withMessages(['fulfilment_status' => 'This order was cancelled, so there is nothing to send.']);
        }
        if (array_search($validated['fulfilment_status'], $steps) < array_search($item->fulfilment_status, $steps)) {
            throw ValidationException::withMessages(['fulfilment_status' => 'Fulfilment can only move forward.']);
        }

        $item->update($validated + [
            'dispatched_at' => $validated['fulfilment_status'] === 'dispatched' ? ($item->dispatched_at ?? now()) : null,
        ]);

        return back()->with('success', 'Order line updated.');
    }

    /** One line as the seller sees it. */
    public static function present(OrderItem $item): array
    {
        return [
            'id' => $item->id,
            'order_number' => $item->order?->order_number,
            'ordered_at' => $item->order?->created_at?->toIso8601String(),
            'order_status' => $item->order?->status,
            'order_status_label' => $item->order?->status_label,
            'customer_name' => $item->order?->customer_name,
            'city' => $item->order?->city,
            'product_title' => $item->product?->title,
            'image' => $item->product?->images->sortByDesc('is_primary')->first()?->image_url,
            'options' => $item->options,
            'quantity' => (int) $item->quantity,
            'unit_price' => (float) $item->unit_price,
            'subtotal' => (float) $item->subtotal,
            'fulfilment_status' => $item->fulfilment_status,
            'fulfilment_tracking' => $item->fulfilment_tracking,
            'fulfilment_note' => $item->fulfilment_note,
            'net' => $item->earning?->net,
            'earning_status' => $item->earning?->display_status,
            'is_void' => in_array($item->order?->status, Order::VOID, true),
        ];
    }

    private function lines()
    {
        return OrderItem::where('seller_id', Auth::guard('seller')->id());
    }
}
