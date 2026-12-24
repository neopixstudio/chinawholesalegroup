<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Panel\PanelAuth;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AuthController extends Controller
{
    use PanelAuth;

    protected function guardName(): string
    {
        return 'seller';
    }

    public function create()
    {
        return Inertia::render('seller/auth/Login', ['status' => session('status')]);
    }

    public function store(Request $request)
    {
        return $this->attemptLogin($request, 'The provided credentials do not match our seller records.');
    }
}
