<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Support\LoyaltyPoints;
use App\Support\StoreSettings;
use App\Rules\UniqueTransactionId;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The signed-in customer's account pages. */
class AccountController extends Controller
{
    public function dashboard(Request $request)
    {
        $orders = $request->user()->ownOrders();
        $total = (clone $orders)->count();
        $counts = [
            'Pending' => (clone $orders)->where('status', 'pending')->count(),
            'Processing' => (clone $orders)->whereIn('status', array_diff(Order::OPEN, ['pending']))->count(),
            'Completed' => (clone $orders)->where('status', 'delivered')->count(),
        ];
        $monthSpend = (float) (clone $orders)->whereNotIn('status', Order::VOID)->where('created_at', '>=', now()->startOfMonth())->sum('total_price');

        return view('frontend.account.dashboard', [
            'stats' => collect($counts)->map(fn ($count) => ['count' => $count, 'percent' => $total ? round($count / $total * 100) : 0]),
            'recentOrders' => (clone $orders)->latest()->limit(5)->get(),
            'monthSpend' => $monthSpend,
            'vipThreshold' => (float) StoreSettings::get('vip_threshold'),
            'isVip' => LoyaltyPoints::isVip($request->user(), now()),
        ]);
    }

    public function orders(Request $request)
    {
        $orders = $request->user()->ownOrders()->with('items.product:id,title,slug', 'items.product.images')
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->search, fn ($q, $search) => $q->where('order_number', 'like', "%{$search}%"))
            ->latest()->paginate(10)->withQueryString();

        return view('frontend.account.orders', ['orders' => $orders]);
    }

    public function showOrder(Request $request, string $number)
    {
        return $this->orderPage($request->user()->ownOrders()->where('order_number', $number)->firstOrFail());
    }

    /** An order placed without an account. The signed link is the proof that it is theirs. */
    public function showGuestOrder(string $number)
    {
        return $this->orderPage(Order::where('is_guest', true)->where('order_number', $number)->firstOrFail(), guest: true);
    }

    private function orderPage(Order $order, bool $guest = false)
    {
        return view('frontend.account.order', [
            'order' => $order->load(['items.product.images', 'items.variant', 'payments' => fn ($q) => $q->latest()]),
            'paymentMethods' => PaymentMethod::where('is_active', true)->orderBy('sort_order')->get(),
            'guest' => $guest,
        ]);
    }

    /** The customer reports a payment they made; an admin verifies it under Payments → Transactions. */
    public function pay(Request $request, string $number)
    {
        return $this->submitPayment($request, $request->user()->ownOrders()->where('order_number', $number)->firstOrFail());
    }

    public function payGuestOrder(Request $request, string $number)
    {
        return $this->submitPayment($request, Order::where('is_guest', true)->where('order_number', $number)->firstOrFail());
    }

    private function submitPayment(Request $request, Order $order)
    {
        abort_if($order->isVoid() || $order->payment_status === 'paid', 422, 'This order cannot take payments.');

        $validated = $request->validate([
            'payment_method' => ['required', Rule::exists('payment_methods', 'code')->where('is_active', true)],
            'amount' => ['required', 'numeric', 'min:1', 'max:' . $order->dueAmount()],
            'transaction_id' => ['required', 'string', 'max:100', new UniqueTransactionId('payment_method')],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            Payment::create([
                'order_id' => $order->id,
                // A guest order may be under the account of whoever has that phone number.
                'user_id' => $order->is_guest ? $request->user()?->id : $order->user_id,
                'payment_channel' => $validated['payment_method'],
                'transaction_id' => $validated['transaction_id'],
                'amount' => $validated['amount'],
                'type' => 'payment',
                'status' => 'pending',
                'description' => $validated['note'] ?? 'Submitted by the customer',
            ]);
        } catch (UniqueConstraintViolationException) {
            // A double click can get past the check above; the database still refuses the second copy.
            throw ValidationException::withMessages(['transaction_id' => UniqueTransactionId::message()]);
        }

        return back()->with('success', 'Payment submitted. We will confirm it shortly.');
    }

    public function requestReturn(Request $request, string $number)
    {
        $order = $request->user()->ownOrders()->where('order_number', $number)->firstOrFail();
        abort_unless($order->status === 'delivered' && in_array($order->return_status, [null, 'none']), 422, 'This order cannot be returned.');

        $validated = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $order->update(['return_status' => 'requested', 'return_reason' => $validated['reason']]);

        return back()->with('success', 'Return requested. We will review it and get back to you.');
    }

    public function payments(Request $request)
    {
        return view('frontend.account.payments', [
            'payments' => $request->user()->payments()->with('order:id,order_number')->latest('paid_at')->latest('id')->paginate(15),
            'methods' => PaymentMethod::pluck('name', 'code'),
        ]);
    }

    /** Quality check: where each order stands, from in progress to passed. */
    public function qc(Request $request)
    {
        $filter = $request->query('filter', 'ongoing');
        $orders = $request->user()->ownOrders()->withCount('complaints')
            ->with(['complaints' => fn ($q) => $q->latest()])
            ->when($filter === 'ongoing', fn ($q) => $q->whereIn('status', Order::OPEN))
            ->when($filter === 'complained', fn ($q) => $q->whereHas('complaints', fn ($q) => $q->where('status', 'open')))
            ->when($filter === 'resolved', fn ($q) => $q->whereHas('complaints')->whereDoesntHave('complaints', fn ($q) => $q->where('status', 'open')))
            ->when($filter === 'passed', fn ($q) => $q->where('status', 'delivered')->whereDoesntHave('complaints'))
            ->latest()->paginate(10)->withQueryString();

        return view('frontend.account.qc', ['orders' => $orders]);
    }

    public function complaints(Request $request)
    {
        return $this->tickets($request, 'complaint', 'frontend.account.complain');
    }

    public function support(Request $request)
    {
        return $this->tickets($request, 'support', 'frontend.account.support');
    }

    public function storeTicket(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'type' => ['required', 'in:support,complaint'],
            'order' => ['nullable', 'string', 'max:50'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);
        $order = filled($validated['order'] ?? null) ? $user->ownOrders()->where('order_number', $validated['order'])->first() : null;

        ContactMessage::create([
            'user_id' => $user->id,
            'order_id' => $order?->id,
            'type' => $validated['type'],
            'name' => $user->name,
            'email' => $user->email ?? '',
            'subject' => $validated['subject'],
            'message' => $validated['message'],
        ]);

        return back()->with('success', $validated['type'] === 'complaint' ? 'Complaint submitted. We will look into it right away.' : 'Ticket opened. We will reply here soon.');
    }

    public function points(Request $request)
    {
        $user = $request->user();

        return view('frontend.account.points', [
            'orders' => $user->ownOrders()->whereNotIn('status', Order::VOID)->where('payment_status', '!=', 'refunded')
                ->where(fn ($q) => $q->where('points_earned', '>', 0)->orWhere('points_used', '>', 0))->latest()->get(),
            'total' => $user->points(),
            'isVip' => LoyaltyPoints::isVip($user, now()),
        ]);
    }

    public function delivery(Request $request)
    {
        return view('frontend.account.delivery', [
            'orders' => $request->user()->ownOrders()->whereIn('status', ['processing', 'packed', 'handed_to_courier', 'shipped', 'delivered'])->latest('updated_at')->paginate(10),
        ]);
    }

    public function refunds(Request $request)
    {
        $user = $request->user();

        return view('frontend.account.refunds', [
            'returns' => $user->ownOrders()->whereNotIn('return_status', ['none'])->whereNotNull('return_status')->latest('updated_at')->get(),
            'returnable' => $user->ownOrders()->where('status', 'delivered')->where(fn ($q) => $q->whereNull('return_status')->orWhere('return_status', 'none'))->latest()->get(),
        ]);
    }

    public function settings(Request $request)
    {
        return view('frontend.account.settings', ['user' => $request->user()]);
    }

    public function updateSettings(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'emergency_phone' => ['nullable', 'string', 'max:30'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $validated['avatar'] = $request->file('avatar')->store('avatars', 'public');
        } else {
            unset($validated['avatar']);
        }

        $user->update($validated);

        return back()->with('success', 'Your details have been saved.');
    }

    public function chat(Request $request)
    {
        $user = $request->user();
        $user->chatMessages()->where('sender', 'admin')->whereNull('read_at')->update(['read_at' => now()]);

        return view('frontend.account.chat', ['messages' => $user->chatMessages()->oldest()->get()]);
    }

    public function sendChat(Request $request)
    {
        $validated = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $request->user()->chatMessages()->create(['sender' => 'customer', 'body' => $validated['body']]);

        return back();
    }

    private function tickets(Request $request, string $type, string $view)
    {
        $filter = $request->query('filter', 'all');
        $user = $request->user();

        return view($view, [
            'tickets' => $user->tickets()->where('type', $type)->with('order:id,order_number')
                ->when($filter !== 'all', fn ($q) => $q->where('status', $filter))
                ->latest()->paginate(10)->withQueryString(),
            'orders' => $user->ownOrders()->latest()->limit(50)->get(['id', 'order_number', 'created_at']),
        ]);
    }
}
