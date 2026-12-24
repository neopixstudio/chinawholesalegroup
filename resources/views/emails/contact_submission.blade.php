<x-mail::message>
# New Contact Form Submission

You have received a new contact message from **{{ $contactMessage->name }}** ({{ $contactMessage->email }}).

**Subject:**
{{ $contactMessage->subject }}

**Message:**
{{ $contactMessage->message }}

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
