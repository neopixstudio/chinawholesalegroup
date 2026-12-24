<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Setting;
use App\Models\Admin;
use App\Mail\ContactSubmissionMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function index()
    {
        return view('frontend.pages.contact');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        $message = ContactMessage::create($validated);

        $adminEmail = Setting::get('contact_email') ?: (Admin::first()->email);

        try {
            Mail::to($adminEmail)->send(new ContactSubmissionMail($message));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("Failed to send admin contact email: " . $e->getMessage());
        }

        \App\Support\Tracking::flash('generate_lead', ['form' => 'contact']);

        return back()->with('success', 'Message sent successfully.');
    }
}
