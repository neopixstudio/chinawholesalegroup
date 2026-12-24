<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Support\Money;
use Illuminate\Http\Request;

class CurrencyController extends Controller
{
    /** Shows storefront prices in another market's currency; orders are still charged in the base currency. */
    public function update(Request $request)
    {
        $request->validate([
            'currency' => ['required', 'in:' . Money::storefrontCurrencies()->pluck('code')->implode(',')],
        ]);

        session(['currency' => $request->currency]);

        return back();
    }
}
