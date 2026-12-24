<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\SellerInquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

/** Customer inquiries sent to this seller; the first seller to claim one gets the customer's contact details. */
class InquiryController extends Controller
{
    public function index()
    {
        $seller = Auth::guard('seller')->user();

        $notifications = Notification::where('seller_id', $seller->id)
            ->with(['sellerInquiry.product'])
            ->latest()
            ->get()
            ->map(function ($item) use ($seller) {
                // The customer's contact details go only to the seller who claimed the inquiry.
                $mine = $item->sellerInquiry && (int) $item->sellerInquiry->claimed_by_seller_id === (int) $seller->id;

                return [
                    'id'        => $item->id,
                    'title'     => $item->title,
                    'message'   => $item->message,
                    'icon'      => $item->icon,
                    'color'     => $item->color,
                    'bg'        => $item->bg,
                    'isRead'    => $item->is_read,
                    'time'      => $item->created_at->diffForHumans(),
                    'inquiry'   => $item->sellerInquiry ? [
                        'id'             => $item->sellerInquiry->id,
                        'customer_name'  => $item->sellerInquiry->customer_name,
                        'customer_email' => $mine ? $item->sellerInquiry->customer_email : null,
                        'customer_phone' => $mine ? $item->sellerInquiry->customer_phone : null,
                        'status'         => $item->sellerInquiry->status,
                        'product_title'  => $item->sellerInquiry->product->title ?? 'N/A',
                        'claimed_by'     => $item->sellerInquiry->claimedBy->store_name ?? null,
                        'claimed_by_me'  => $mine,
                    ] : null
                ];
            });

        return Inertia::render('seller/inquiries/Index', [
            'notifications' => $notifications,
        ]);
    }

    public function claim($inquiryId)
    {
        $seller = Auth::guard('seller')->user();

        // Only sellers who were sent this inquiry can claim it.
        abort_unless(Notification::where('seller_inquiry_id', $inquiryId)->where('seller_id', $seller->id)->exists(), 404);
        $inquiry = SellerInquiry::findOrFail((int) $inquiryId);

        // Claim in one statement, so two sellers clicking at once can't both win.
        $claimed = SellerInquiry::whereKey($inquiry->id)->where('status', '!=', 'claimed')
            ->update(['status' => 'claimed', 'claimed_by_seller_id' => $seller->id]);

        if (! $claimed) {
            $inquiry->refresh();

            return back()->with('error', 'This inquiry was already claimed by ' . ($inquiry->claimedBy->store_name ?? 'another seller') . '.');
        }

        // Update all related notifications
        Notification::where('seller_inquiry_id', $inquiry->id)->each(function ($notif) use ($seller) {
            $notif->update([
                'message' => "Claimed by {$seller->store_name}. Representative: {$seller->name} ({$seller->email}).",
                'is_read' => true
            ]);
        });

        return back()->with('success', 'You have successfully claimed this inquiry. Please contact the customer.');
    }
}
