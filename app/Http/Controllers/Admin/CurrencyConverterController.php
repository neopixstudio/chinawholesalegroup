<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Support\Currencies;
use Inertia\Inertia;

class CurrencyConverterController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/tools/Converter', [
            'currencies' => Currency::where('is_active', true)->orderByDesc('is_base')->orderBy('code')->get()
                ->map(function ($currency) {
                    try {
                        $rate = Currencies::rate($currency->code);
                    } catch (\Illuminate\Validation\ValidationException) {
                        $rate = null;
                    }

                    return ['code' => $currency->code, 'name' => $currency->name, 'symbol' => $currency->symbol, 'rate' => $rate];
                }),
            'base' => Currencies::base(),
        ]);
    }
}
