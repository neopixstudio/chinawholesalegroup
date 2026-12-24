<x-mail::message>
# Your login code

Use this code to sign in to {{ \App\Models\Setting::get('site_name') ?: config('app.name') }}:

<x-mail::panel>
<span style="font-size: 28px; font-weight: bold; letter-spacing: 6px;">{{ $code }}</span>
</x-mail::panel>

The code expires in {{ $minutes }} minutes and can only be used once.

If you didn't try to sign in, you can ignore this email. Never share this code with anyone, including our staff.
</x-mail::message>
