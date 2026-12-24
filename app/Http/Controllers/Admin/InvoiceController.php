<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->ajax() || $request->header('X-Inertia')) {
            return Inertia::render('admin/invoices/Index');
        }

        $orders = Order::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where(fn ($q) => $q->where('order_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%")
                    ->orWhere('customer_email', 'like', "%{$request->search}%"));
            })
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->payment_status))
            ->latest()
            ->paginate(15, ['id', 'order_number', 'customer_name', 'customer_email', 'total_price', 'pay_now_amount', 'payment_status', 'status', 'created_at'])
            ->withQueryString();

        return response()->json(['invoices' => $orders]);
    }

    public function show(Order $order)
    {
        return Inertia::render('admin/invoices/Show', [
            'order' => $order->load('items.product:id,title', 'items.variant:id,name'),
            'paid' => $order->collectedAmount(),
            'due' => $order->dueAmount(),
            'store' => [
                'name' => Setting::get('site_name', config('app.name')),
                'address' => Setting::get('contact_address'),
                'phone' => Setting::get('contact_phone'),
                'email' => Setting::get('contact_email'),
                'legal_name' => \App\Support\Company::get('company_legal_name'),
                'bin' => \App\Support\Company::get('company_bin'),
                'tin' => \App\Support\Company::get('company_tin'),
            ],
        ]);
    }
}
