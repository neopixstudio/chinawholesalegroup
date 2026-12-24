<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Panel\PanelAuth;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AuthController extends Controller
{
    use PanelAuth;

    protected function guardName(): string
    {
        return 'affiliate';
    }

    public function create()
    {
        return Inertia::render('affiliate/auth/Login', ['status' => session('status')]);
    }

    public function store(Request $request)
    {
        return $this->attemptLogin($request, 'The provided credentials do not match our affiliate records.');
    }
}
