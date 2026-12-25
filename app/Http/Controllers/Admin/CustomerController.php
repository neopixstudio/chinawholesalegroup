<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RunsBulkActions;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CustomerController extends Controller
{
    use RunsBulkActions;

    /** A customer whose last order is older than this is inactive. */
    private const ACTIVE_DAYS = 90;

    public function index(Request $request)
    {
        if ($request->ajax() && !$request->header('X-Inertia')) {
            // Counted as in the Customer Report: cancelled and returned orders are not sales.
            $query = User::query()
                ->withCount([
                    'orders' => fn ($q) => $q->whereNotIn('status', Order::VOID),
                    'orders as rto_count' => fn ($q) => $q->where('status', 'rto'),
                ])
                ->withSum(['orders as total_spent' => fn ($q) => $q->whereNotIn('status', Order::VOID)], 'total_price')
                ->withMax(['orders as last_order_at' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'created_at')
                ->addSelect(['order_district' => Order::select('district')->whereColumn('user_id', 'users.id')
                    ->whereNotNull('district')->where('district', '!=', '')->latest()->latest('id')->limit(1),
                    'order_phone' => Order::select('customer_phone')->whereColumn('user_id', 'users.id')
                        ->whereNotNull('customer_phone')->where('customer_phone', '!=', '')->latest()->latest('id')->limit(1)])
                ->withCasts(['total_spent' => 'float', 'last_order_at' => 'datetime']);

            if ($request->filled('search')) {
                $search = trim($request->search);
                // However the number is written: "+880 1712-345678" finds 01712345678.
                $digits = preg_match('/^[\d\s+().-]+$/', $search) ? Order::phoneDigits($search) : '';
                $query->where(function ($q) use ($search, $digits) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->when(strlen($digits) >= 3, fn ($q) => $q
                          ->orWhere(fn ($q) => $q->wherePhone($digits, exact: false))
                          // Without a number of their own, the list shows the one on their orders.
                          ->orWhere(fn ($q) => $q->where(fn ($q) => $q->whereNull('phone')->orWhere('phone', ''))
                              ->whereHas('orders', fn ($q) => $q->whereRaw("REPLACE(REPLACE(REPLACE(customer_phone, ' ', ''), '-', ''), '+', '') like ?", ["%{$digits}%"]))));
                });
            }

            $customers = $query->latest()->paginate(15)->through(fn (User $customer) => $customer
                ->setAttribute('phone', $customer->phone ?: (Order::phoneDigits($customer->login_phone) ?: $customer->order_phone))
                ->setAttribute('district', $customer->district ?: $customer->order_district)
                ->setAttribute('has_account', $customer->hasAccount())
                ->setAttribute('status', match (true) {
                    $customer->blocked_at !== null => 'blocked',
                    ! $customer->last_order_at => 'new',
                    $customer->last_order_at->gte(now()->subDays(self::ACTIVE_DAYS)) => 'active',
                    default => 'inactive',
                }));

            return response()->json(['customers' => $customers]);
        }

        return Inertia::render('admin/customers/Index');
    }

    /** For customers who ask staff to stop (or restart) reminders about their cart. */
    public function cartReminders(Request $request, User $customer)
    {
        $on = $request->validate(['on' => ['required', 'boolean']])['on'];
        $customer->forceFill(['cart_reminders_off_at' => $on ? null : ($customer->cart_reminders_off_at ?? now())])->save();

        return response()->json(['cart_reminders_off_at' => $customer->cart_reminders_off_at]);
    }

    /** A blocked customer is signed out and cannot sign in or order, on this site or the retail shop. */
    public function block(Request $request, User $customer)
    {
        $blocked = $request->validate(['blocked' => ['required', 'boolean']])['blocked'];
        $customer->forceFill(['blocked_at' => $blocked ? ($customer->blocked_at ?? now()) : null])->save();

        return response()->json(['blocked_at' => $customer->blocked_at]);
    }

    public function destroy(User $customer)
    {
        $customer->delete();
        return back()->with('success', 'Customer deleted successfully.');
    }

    /** Bulk action on the rows ticked in the list. */
    public function bulk(Request $request)
    {
        return $this->runBulk($request, fn ($ids) => User::findMany($ids), [
            'block' => ['blocked', fn (User $user) => $user->forceFill(['blocked_at' => $user->blocked_at ?? now()])->save()],
            'unblock' => ['unblocked', fn (User $user) => $user->forceFill(['blocked_at' => null])->save()],
            'delete' => ['deleted', fn (User $user) => $user->delete()],
        ], 'customer');
    }
}
