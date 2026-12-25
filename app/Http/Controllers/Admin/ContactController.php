<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RunsBulkActions;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ContactController extends Controller
{
    use RunsBulkActions;

    public function index(Request $request)
    {
        if ($request->ajax() && !$request->header('X-Inertia')) {
            $query = ContactMessage::query()->with('order:id,order_number')
                ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type));

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('subject', 'like', "%{$search}%");
                });
            }

            $messages = $query->latest()->paginate(15);
            return response()->json(['messages' => $messages]);
        }

        return Inertia::render('admin/contacts/Index');
    }

    public function update(Request $request, ContactMessage $contact)
    {
        $request->validate([
            'is_read' => 'required|boolean'
        ]);

        $contact->update([
            'is_read' => $request->is_read
        ]);

        return back()->with('success', 'Message status updated.');
    }

    /** Answer a ticket or complaint; the customer sees the reply in their account. */
    public function reply(Request $request, ContactMessage $contact)
    {
        $validated = $request->validate([
            'reply' => 'nullable|string|max:5000',
            'status' => 'required|in:open,resolved',
        ]);

        $contact->update([
            'reply' => $validated['reply'] ?: null,
            'replied_at' => $validated['reply'] && $validated['reply'] !== $contact->reply ? now() : $contact->replied_at,
            'status' => $validated['status'],
            'is_read' => true,
        ]);

        return response()->json(['message' => 'Reply saved.', 'contact' => $contact->fresh('order:id,order_number')]);
    }

    public function destroy(ContactMessage $contact)
    {
        $contact->delete();
        return back()->with('success', 'Message deleted successfully.');
    }

    /** Bulk action on the rows ticked in the list. */
    public function bulk(Request $request)
    {
        return $this->runBulk($request, fn ($ids) => ContactMessage::findMany($ids), [
            'read' => ['marked as read', fn (ContactMessage $message) => $message->update(['is_read' => true])],
            'unread' => ['marked as unread', fn (ContactMessage $message) => $message->update(['is_read' => false])],
            'resolve' => ['marked as resolved', fn (ContactMessage $message) => $message->update(['status' => 'resolved', 'is_read' => true])],
            'delete' => ['deleted', fn (ContactMessage $message) => $message->delete()],
        ], 'message');
    }
}
