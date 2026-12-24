<?php

namespace App\Mail;

use App\Support\Seo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class CartReminderMail extends Mailable
{
    use Queueable;

    /** @param list<array{title: string, quantity: int}> $items */
    public function __construct(public string $text, public array $items, public string $link, public string $unsubscribe) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'You left something in your cart at ' . Seo::siteName());
    }

    /** Gives Gmail, Yahoo and others their own unsubscribe button next to the sender. */
    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => "<{$this->unsubscribe}>",
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.cart_reminder');
    }
}
