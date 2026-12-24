<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
    {
        $userId = auth()->id();
        // Seller notifications live on the seller portal, not here.
        $notifications = Notification::whereNull('seller_id')->where(function($q) use ($userId) {
            $q->whereNull('user_id');
            if ($userId) {
                $q->orWhere('user_id', $userId);
            }
        })->latest()->get()->map(function($item) use ($userId) {
            $isRead = false;
            if ($item->user_id) {
                $isRead = $item->is_read;
            } else {
                if ($userId) {
                    $isRead = in_array($userId, $item->read_by_user_ids ?? []);
                } else {
                    $isRead = in_array($item->id, session('read_broadcast_ids', []));
                }
            }

            return [
                'uuid'    => $item->uuid,
                'title'   => $item->title,
                'message' => $item->message,
                'icon'    => $item->icon,
                'color'   => $item->color,
                'bg'      => $item->bg,
                'isRead'  => $isRead,
                'time'    => $item->created_at->diffForHumans()
            ];
        });

        return view('frontend.notifications', [
            'notifications' => $notifications
        ]);
    }

    public function read(Notification $notification)
    {
        $userId = auth()->id();

        if ($notification->user_id) {
            if ($notification->user_id === $userId) {
                $notification->update(['is_read' => true]);
            }
        } else {
            if ($userId) {
                $readBy = $notification->read_by_user_ids ?? [];
                if (!in_array($userId, $readBy)) {
                    $readBy[] = $userId;
                    $notification->update(['read_by_user_ids' => $readBy]);
                }
            } else {
                $readIds = session('read_broadcast_ids', []);
                if (!in_array($notification->id, $readIds)) {
                    $readIds[] = $notification->id;
                    session(['read_broadcast_ids' => $readIds]);
                }
            }
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function readAll()
    {
        $userId = auth()->id();
        // Seller notifications live on the seller portal, not here.
        $notifications = Notification::whereNull('seller_id')->where(function($q) use ($userId) {
            $q->whereNull('user_id');
            if ($userId) {
                $q->orWhere('user_id', $userId);
            }
        })->get();

        foreach ($notifications as $notification) {
            if ($notification->user_id) {
                if ($notification->user_id === $userId) {
                    $notification->update(['is_read' => true]);
                }
            } else {
                if ($userId) {
                    $readBy = $notification->read_by_user_ids ?? [];
                    if (!in_array($userId, $readBy)) {
                        $readBy[] = $userId;
                        $notification->update(['read_by_user_ids' => $readBy]);
                    }
                } else {
                    $readIds = session('read_broadcast_ids', []);
                    if (!in_array($notification->id, $readIds)) {
                        $readIds[] = $notification->id;
                    }
                    session(['read_broadcast_ids' => $readIds]);
                }
            }
        }

        return back()->with('success', 'All notifications marked as read.');
    }
}
