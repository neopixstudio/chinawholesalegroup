<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RunsBulkActions;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class OrderController extends Controller
{
    use RunsBulkActions;

    protected function getOrderCounts(): array
    {
        return [
            'total'      => Order::count(),
            'tracking'   => Order::where(function ($q) {
                                $q->whereNotNull('tracking_number')
                                  ->orWhereIn('status', ['processing', 'packed', 'handed_to_courier', 'shipped']);
                            })->count(),
            'returns'    => Order::where(function ($q) {
                                $q->whereIn('return_status', ['requested', 'approved', 'rejected', 'refunded'])
                                  ->orWhereIn('status', Order::VOID);
                            })->count(),
            'incomplete' => Order::where('payment_status', 'unpaid')
                                ->orWhere('payment_status', 'partially_paid')
                                ->orWhere('status', 'pending')
                                ->count(),
        ];
    }

    public function index(Request $request)
    {
        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            $query = Order::query()->with(['items.product.images', 'items.variant', 'staff:id,name']);

            if ($request->filled('search')) {
                $query->search($request->string('search'));
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $orders = $query->latest()->paginate(15);
            $orders->getCollection()->where('is_guest', true)->each(fn (Order $order) => $order->setAttribute('guest_url', $order->guestUrl()));
            Order::loadCustomerRtoCounts($orders->getCollection());
            Order::loadPossibleDuplicates($orders->getCollection());

            return response()->json([
                'orders' => $orders,
                'counts' => $this->getOrderCounts(),
            ]);
        }

        return Inertia::render('admin/orders/Index', [
            'statuses' => Order::STATUSES,
            'shippingMethods' => Order::SHIPPING,
            'sources' => Order::SOURCES,
            // The order staff just entered, to confirm it was saved.
            'created' => $request->filled('created') ? Order::where('order_number', (string) $request->string('created'))->first(['id', 'order_number']) : null,
            'initialCounts' => $this->getOrderCounts(),
        ]);
    }

    public function tracking(Request $request)
    {
        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            $query = Order::query()->with(['items.product.images', 'items.variant']);

            if ($request->filled('search')) {
                $query->search($request->string('search'), ['courier_name']);
            }

            if ($request->filled('tracking_status')) {
                $query->where('tracking_status', $request->tracking_status);
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $orders = $query->latest()->paginate(15);
            return response()->json([
                'orders' => $orders,
                'counts' => $this->getOrderCounts(),
            ]);
        }

        return Inertia::render('admin/orders/Tracking', [
            'couriers' => array_values(Order::couriers()),
            'initialCounts' => $this->getOrderCounts(),
        ]);
    }

    public function updateTracking(Request $request, Order $order)
    {
        $validated = $request->validate([
            'tracking_number'    => 'nullable|string|max:255',
            'courier_name'       => 'nullable|string|max:255',
            'tracking_status'    => 'nullable|string|in:order_placed,processing,in_transit,customs,out_for_delivery,delivered',
            'estimated_delivery' => 'nullable|string|max:255',
            'tracking_notes'     => 'nullable|string',
            'status'             => ['nullable', Rule::in(array_keys(Order::STATUSES))],
        ]);

        $this->applyTracking($order, $validated);

        return back()->with('success', 'Order tracking updated successfully.');
    }

    private function applyTracking(Order $order, array $data): void
    {
        $order->update($data);

        // Only a new stage moves the order along: saving a courier name must not change its
        // status, and a cancelled or returned order stays that way.
        if ($order->wasChanged('tracking_status') && ! $order->isVoid()) {
            if ($order->tracking_status === 'delivered') {
                $order->status = 'delivered';
            } elseif (in_array($order->tracking_status, ['in_transit', 'customs', 'out_for_delivery'])) {
                $order->status = 'shipped';
            }
            $order->save();
        }
    }

    public function returns(Request $request)
    {
        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            $query = Order::query()->with(['items.product.images', 'items.variant']);

            if ($request->filled('return_status')) {
                $query->where('return_status', $request->return_status);
            } else {
                $query->where(function ($q) {
                    $q->whereIn('return_status', ['requested', 'approved', 'rejected', 'refunded'])
                      ->orWhereIn('status', Order::VOID);
                });
            }

            if ($request->filled('search')) {
                $query->search($request->string('search'), ['return_reason']);
            }

            $orders = $query->latest()->paginate(15);
            return response()->json([
                'orders' => $orders,
                'counts' => $this->getOrderCounts(),
            ]);
        }

        return Inertia::render('admin/orders/Returns', [
            'initialCounts' => $this->getOrderCounts(),
        ]);
    }

    public function updateReturn(Request $request, Order $order)
    {
        $validated = $request->validate([
            'return_status' => 'required|in:none,requested,approved,rejected,refunded',
            'return_reason' => 'nullable|string',
            'return_notes'  => 'nullable|string',
        ]);

        $this->applyReturn($order, $validated);

        return back()->with('success', 'Order return status updated successfully.');
    }

    private function applyReturn(Order $order, array $data): void
    {
        $order->update($data);

        if ($order->return_status === 'refunded') {
            $order->payment_status = 'unpaid';
            $order->status = $order->isVoid() ? $order->status : 'cancelled';
            $order->save();
        }
    }

    public function incomplete(Request $request)
    {
        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            $query = Order::query()->with(['items.product.images', 'items.variant'])
                ->where(function ($q) {
                    $q->where('payment_status', 'unpaid')
                      ->orWhere('payment_status', 'partially_paid')
                      ->orWhere('status', 'pending');
                });

            if ($request->filled('search')) {
                $query->search($request->string('search'));
            }

            if ($request->filled('payment_status')) {
                $query->where('payment_status', $request->payment_status);
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $orders = $query->latest()->paginate(15);
            Order::loadCustomerRtoCounts($orders->getCollection());
            Order::loadPossibleDuplicates($orders->getCollection());

            return response()->json([
                'orders' => $orders,
                'counts' => $this->getOrderCounts(),
            ]);
        }

        return Inertia::render('admin/orders/Incomplete', [
            'initialCounts' => $this->getOrderCounts(),
        ]);
    }

    public function update(Request $request, Order $order)
    {
        $request->validate([
            'status'         => ['nullable', Rule::in(array_keys(Order::STATUSES))],
            'payment_status' => 'nullable|in:unpaid,partially_paid,paid',
            'shipping_method' => ['nullable', Rule::in(array_keys(Order::SHIPPING))],
        ]);

        if ($request->filled('status')) {
            $order->status = $request->status;
        }

        if ($request->filled('payment_status')) {
            $order->payment_status = $request->payment_status;
        }

        if ($request->filled('shipping_method')) {
            $order->shipping_method = $request->shipping_method;
        }

        $order->save();

        return back()->with('success', 'Order updated successfully.');
    }

    public function destroy(Order $order)
    {
        if ($reason = $this->cannotDelete($order)) {
            return back()->withErrors(['order' => $reason]);
        }

        $order->delete();
        return back()->with('success', 'Order deleted successfully.');
    }

    /** Live orders hold stock and sit in the books; cancelling reverses both, deleting would not. */
    private function cannotDelete(Order $order): ?string
    {
        return match (true) {
            ! $order->isVoid() => 'Cancel this order before deleting it, so its stock and sale are reversed.',
            $order->collectedAmount() > 0 => 'Refund this order (set its payment status to unpaid) before deleting it.',
            default => null,
        };
    }

    /** Bulk action on the orders ticked in any of the order lists. */
    public function bulk(Request $request)
    {
        return $this->runBulk($request, fn ($ids) => Order::findMany($ids), [
            'status' => ['updated', fn (Order $order, $status) => $order->update(['status' => $status]),
                ['required', Rule::in(array_keys(Order::STATUSES))]],
            'payment_status' => ['updated', fn (Order $order, $status) => $order->update(['payment_status' => $status]),
                ['required', 'in:unpaid,partially_paid,paid']],
            // Orders already further along keep their status.
            'confirm_paid' => ['marked as paid', fn (Order $order) => $order->isVoid()
                ? 'Cancelled and returned orders cannot be marked as paid here.'
                : $order->update(['payment_status' => 'paid'] + (in_array($order->status, ['pending', 'confirmed'], true) ? ['status' => 'processing'] : []))],
            'tracking_status' => ['updated', fn (Order $order, $stage) => $this->applyTracking($order, ['tracking_status' => $stage]),
                ['required', 'in:order_placed,processing,in_transit,customs,out_for_delivery,delivered']],
            'return_status' => ['updated', fn (Order $order, $status) => $this->applyReturn($order, ['return_status' => $status]),
                ['required', 'in:none,requested,approved,rejected,refunded']],
            'delete' => ['deleted', fn (Order $order) => $this->cannotDelete($order) ?? $order->delete()],
        ], 'order');
    }
}
