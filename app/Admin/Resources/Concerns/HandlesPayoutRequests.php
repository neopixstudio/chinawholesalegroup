<?php

namespace App\Admin\Resources\Concerns;

use Illuminate\Database\Eloquent\Model;

/** Quick actions on a payout request; completing it goes through the form, with the transaction ID. */
trait HandlesPayoutRequests
{
    public function actions(): array
    {
        return [
            'processing' => ['Mark processing', 'Mark this request as being paid?'],
            'reject' => ['Reject', 'Reject this request? The amount goes back to the balance.'],
        ];
    }

    public function actionsFor(Model $model): array
    {
        return match ($model->status) {
            'pending' => ['processing', 'reject'],
            'processing' => ['reject'],
            default => [],
        };
    }

    public function runAction(string $action, Model $model): string
    {
        $model->update(['status' => $action === 'reject' ? 'rejected' : 'processing']);

        return $action === 'reject' ? 'Request rejected.' : 'Request marked as processing.';
    }

    public function rules(?Model $model): array
    {
        return ['transaction_id' => ['nullable', 'string', 'max:255', 'required_if:status,completed']];
    }
}
