<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RunsBulkActions;
use App\Http\Controllers\Controller;
use App\Inventory\StockLevel;
use App\Models\ContactMessage;
use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class NotificationController extends Controller
{
    use RunsBulkActions;

    public function index(Request $request)
    {
        // 1. Gather Real-Time Admin Alerts
        $adminAlerts = [];

        // Pending orders requiring processing
        $pendingOrders = Order::with('user')->where('status', 'pending')->latest()->take(15)->get();
        foreach ($pendingOrders as $order) {
            $customerName = $order->customer_name ?: ($order->user->name ?? 'Customer');
            $adminAlerts[] = [
                'id' => 'order_' . $order->id,
                'category' => 'Orders',
                'title' => 'Pending Order #' . $order->order_number,
                'message' => "Order from {$customerName} totaling ৳" . number_format($order->total_price, 2) . " is awaiting processing.",
                'link' => '/admin/orders',
                'link_text' => 'Process Order',
                'icon' => 'Package',
                'color' => 'text-amber-600',
                'bg' => 'bg-amber-50',
                'created_at' => $order->created_at?->toISOString(),
            ];
        }

        // Out of stock and low stock warnings, one per product or variant
        foreach ([StockLevel::OUT, StockLevel::LOW] as $level) {
            $isOut = $level === StockLevel::OUT;

            foreach (StockLevel::latest($level, 10) as $item) {
                $adminAlerts[] = [
                    'id' => 'stock_' . $item['key'],
                    'category' => 'Inventory',
                    'title' => ($isOut ? 'Out of Stock: ' : 'Low Stock: ') . $item['name'],
                    'message' => $isOut
                        ? 'No units left in inventory. Please restock soon.'
                        : "Only {$item['stock']} unit(s) remaining in inventory. Please restock soon.",
                    'link' => "/admin/inventory?stock={$level}&active=1",
                    'link_text' => 'View Stock',
                    'icon' => 'AlertCircle',
                    'color' => $isOut ? 'text-red-600' : 'text-amber-600',
                    'bg' => $isOut ? 'bg-red-50' : 'bg-amber-50',
                    'created_at' => $item['updated_at']?->toISOString(),
                ];
            }
        }

        // Unread customer contact messages
        $unreadMessages = ContactMessage::where('is_read', false)->latest()->take(10)->get();
        foreach ($unreadMessages as $msg) {
            $adminAlerts[] = [
                'id' => 'contact_' . $msg->id,
                'category' => 'Inquiries',
                'title' => 'Customer Message: ' . ($msg->subject ?: 'Customer Inquiry'),
                'message' => "From {$msg->name} ({$msg->email}): " . Str::limit($msg->message, 80),
                'link' => '/admin/contacts',
                'link_text' => 'Read Message',
                'icon' => 'Bell',
                'color' => 'text-teal-600',
                'bg' => 'bg-teal-50',
                'created_at' => $msg->created_at?->toISOString(),
            ];
        }

        if ($request->ajax() && ! $request->header('X-Inertia')) {
            $query = Notification::query()->with('user');

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('message', 'like', "%{$search}%");
                });
            }

            // Only show announcements/broadcasts dispatched from admin
            if ($request->input('scope') === 'broadcasts_only') {
                $query->whereNull('user_id');
            }

            $notifications = $query->latest()->paginate(15);
            return response()->json([
                'notifications' => $notifications,
                'adminAlerts' => $adminAlerts,
            ]);
        }

        // Get customers list for sending selective notifications
        $users = User::select('id', 'name', 'email')->latest()->get();

        return Inertia::render('admin/notifications/Index', [
            'users' => $users,
            'initialAdminAlerts' => $adminAlerts,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'title'   => 'required|string|max:255',
            'message' => 'required|string|max:1000',
            'icon'    => 'required|string|in:Package,Tag,AlertCircle,Info,Bell',
            'color'   => 'required|string|max:100',
            'bg'      => 'required|string|max:100',
        ]);

        Notification::create($validated);

        return back()->with('success', 'Notification dispatched successfully.');
    }

    public function destroy(Notification $notification)
    {
        $notification->delete();
        return back()->with('success', 'Notification deleted successfully.');
    }

    /** Bulk action on the rows ticked in the list. */
    public function bulk(Request $request)
    {
        return $this->runBulk($request, fn ($ids) => Notification::findMany($ids), [
            'delete' => ['deleted', fn (Notification $notification) => $notification->delete()],
        ], 'notification');
    }
}
