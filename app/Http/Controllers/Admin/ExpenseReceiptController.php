<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Support\Facades\Storage;

class ExpenseReceiptController extends Controller
{
    public function __invoke(Expense $expense)
    {
        abort_unless($expense->receipt && Storage::disk('local')->exists($expense->receipt), 404);

        return Storage::disk('local')->response(
            $expense->receipt,
            "expense-{$expense->id}-receipt." . pathinfo($expense->receipt, PATHINFO_EXTENSION),
            ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'],
        );
    }
}
