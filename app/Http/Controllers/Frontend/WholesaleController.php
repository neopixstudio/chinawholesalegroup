<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\WholesaleApplication;
use Illuminate\Http\Request;

class WholesaleController extends Controller
{
    public function create(Request $request)
    {
        abort_unless(Setting::get('wholesale_enabled', '1') === '1', 404);

        return view('frontend.wholesale-apply', [
            'note' => Setting::get('wholesale_application_note'),
            'user' => $request->user(),
            'existing' => $request->user()?->email
                ? WholesaleApplication::where('email', $request->user()->email)->latest()->first()
                : null,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(Setting::get('wholesale_enabled', '1') === '1', 404);

        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'business_type' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'tax_id' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        WholesaleApplication::create($validated + ['user_id' => $request->user()?->id, 'status' => 'pending']);

        \App\Support\Tracking::flash('generate_lead', ['form' => 'wholesale_application']);

        return back()->with('success', 'Application received. We will contact you once it has been reviewed.');
    }
}
