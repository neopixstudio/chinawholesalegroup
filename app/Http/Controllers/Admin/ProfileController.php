<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Rules\MediaImage;
use App\Support\MediaInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $admin = $request->user('admin');

        return Inertia::render('admin/Profile', [
            'profile' => [
                'name'       => $admin->name,
                'email'      => $admin->email,
                'phone'      => $admin->phone,
                'role'       => $admin->role ?? 'admin',
                'avatar_url' => $admin->avatar ? asset('storage/' . $admin->avatar) : null,
            ],
            'twoFactor' => [
                'enabled' => $admin->hasEnabledTwoFactorAuthentication(),
                // Setup started but not confirmed yet: show QR + secret.
                'pending' => ! empty($admin->two_factor_secret) && is_null($admin->two_factor_confirmed_at),
                'qr_svg'  => ! empty($admin->two_factor_secret) && is_null($admin->two_factor_confirmed_at)
                    ? $admin->twoFactorQrCodeSvg() : null,
                'secret'  => ! empty($admin->two_factor_secret) && is_null($admin->two_factor_confirmed_at)
                    ? decrypt($admin->two_factor_secret) : null,
                // Only present right after enabling / regenerating.
                'recovery_codes' => $request->session()->get('admin_recovery_codes'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');

        $validated = $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('admins', 'email')->ignore($admin->id)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $admin->fill($validated)->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Profile updated.']);

        return back();
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');

        $request->validate([
            'avatar' => ['required', new MediaImage(2048)],
        ]);

        $admin->avatar = MediaInput::resolve($request, 'avatar', 'admins');
        $admin->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Profile photo updated.']);

        return back();
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');

        $validated = $request->validate([
            'current_password' => ['required', 'current_password:admin'],
            'password'         => ['required', 'confirmed', Password::defaults()],
        ]);

        $admin->password = $validated['password'];
        $admin->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Password updated.']);

        return back();
    }
}
