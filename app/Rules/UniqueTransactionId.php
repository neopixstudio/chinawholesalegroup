<?php

namespace App\Rules;

use App\Models\Payment;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/** A transaction ID may be recorded only once per payment method, ignoring case and surrounding spaces. */
class UniqueTransactionId implements DataAwareRule, ValidationRule
{
    private array $data = [];

    /** @param  string  $channelField  the form field holding the payment method */
    public function __construct(private string $channelField, private ?int $ignoreId = null) {}

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $channel = $this->data[$this->channelField] ?? null;
        if (! is_string($value) || ! is_string($channel)) {
            return; // Their own rules report these.
        }

        $taken = Payment::where('payment_channel', $channel)
            ->whereRaw('LOWER(transaction_id) = ?', [mb_strtolower(trim($value))])
            ->when($this->ignoreId, fn ($q) => $q->whereKeyNot($this->ignoreId))
            ->exists();

        if ($taken) {
            $fail(self::message());
        }
    }

    public static function message(): string
    {
        return 'This transaction ID has already been used for this payment method.';
    }
}
