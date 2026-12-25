<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RunsBulkActions;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class StaffController extends Controller
{
    use RunsBulkActions;

    public function index(Request $request)
    {
        $query = Admin::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $staff = $query->latest('id')->paginate(15)->withQueryString();

        return Inertia::render('admin/staff/Index', [
            'staff' => $staff,
            'filters' => [
                'search' => $request->input('search', ''),
                'role'   => $request->input('role', ''),
                'status' => $request->input('status', ''),
            ],
            'availablePermissions' => Admin::PERMISSIONS,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['required', 'string', 'email', 'max:255', 'unique:admins,email'],
            'password'    => ['required', 'string', Password::defaults()],
            'role'        => ['required', 'string', Rule::in(['admin', 'staff'])],
            'phone'       => ['nullable', 'string', 'max:50'],
            'is_active'   => ['boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(Admin::PERMISSIONS))],
        ]);

        // Only a full admin can create another full admin.
        $this->ensureCanGrantAdmin($validated['role']);

        Admin::create([
            'name'        => $validated['name'],
            'email'       => $validated['email'],
            'password'    => Hash::make($validated['password']),
            'role'        => $validated['role'],
            'phone'       => $validated['phone'] ?? null,
            'is_active'   => $validated['is_active'] ?? true,
            'permissions' => $validated['role'] === 'admin' ? null : ($validated['permissions'] ?? []),
        ]);

        return redirect()->back()->with('success', 'Staff account created successfully.');
    }

    public function update(Request $request, Admin $staff)
    {
        $currentAdmin = Auth::guard('admin')->user();

        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['required', 'string', 'email', 'max:255', Rule::unique('admins', 'email')->ignore($staff->id)],
            'password'    => ['nullable', 'string', Password::defaults()],
            'role'        => ['required', 'string', Rule::in(['admin', 'staff'])],
            'phone'       => ['nullable', 'string', 'max:50'],
            'is_active'   => ['boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(Admin::PERMISSIONS))],
        ]);

        // Full admin accounts can only be changed by a full admin.
        abort_if($staff->isAdmin() && ! $currentAdmin?->isAdmin(), 403, 'Only a full admin can change an admin account.');

        if ($currentAdmin && $currentAdmin->id === $staff->id) {
            // Nobody changes their own role or permissions, or deactivates themselves.
            if (isset($validated['is_active']) && !$validated['is_active']) {
                return redirect()->back()->withErrors(['is_active' => 'You cannot deactivate your own account.']);
            }
            $validated['role'] = $staff->role;
            $validated['permissions'] = $staff->permissions;
        } else {
            $this->ensureCanGrantAdmin($validated['role']);
        }

        $updateData = [
            'name'        => $validated['name'],
            'email'       => $validated['email'],
            'role'        => $validated['role'],
            'phone'       => $validated['phone'] ?? null,
            'is_active'   => $validated['is_active'] ?? true,
            'permissions' => $validated['role'] === 'admin' ? null : ($validated['permissions'] ?? []),
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $staff->update($updateData);

        // A new password or deactivation also drops the account's remember-me logins.
        if (!empty($validated['password']) || ! $staff->is_active) {
            $staff->forceFill(['remember_token' => null])->save();
        }

        return redirect()->back()->with('success', 'Staff account updated successfully.');
    }

    public function destroy(Admin $staff)
    {
        $currentAdmin = Auth::guard('admin')->user();

        if ($currentAdmin && $currentAdmin->id === $staff->id) {
            return redirect()->back()->withErrors(['error' => 'You cannot delete your own account.']);
        }
        abort_if($staff->isAdmin() && ! $currentAdmin?->isAdmin(), 403, 'Only a full admin can delete an admin account.');

        $staff->delete();

        return redirect()->back()->with('success', 'Staff account deleted successfully.');
    }

    private function ensureCanGrantAdmin(string $role): void
    {
        abort_if($role === 'admin' && ! Auth::guard('admin')->user()?->isAdmin(), 403, 'Only a full admin can grant full admin access.');
    }

    /** Bulk action on the accounts ticked in the list, with the same limits as changing one. */
    public function bulk(Request $request)
    {
        $current = Auth::guard('admin')->user();
        $guarded = fn (\Closure $change) => function (Admin $staff) use ($current, $change) {
            if ($current->id === $staff->id) {
                return 'You cannot do this to your own account.';
            }
            if ($staff->isAdmin() && ! $current->isAdmin()) {
                return 'Only a full admin can change an admin account.';
            }

            return $change($staff);
        };

        return $this->runBulk($request, fn ($ids) => Admin::findMany($ids), [
            'activate' => ['activated', $guarded(fn (Admin $staff) => $staff->update(['is_active' => true]))],
            // Deactivating also drops the account's remember-me logins.
            'deactivate' => ['deactivated', $guarded(fn (Admin $staff) => $staff->forceFill(['is_active' => false, 'remember_token' => null])->save())],
            'delete' => ['deleted', $guarded(fn (Admin $staff) => $staff->delete())],
        ], 'staff account');
    }
}
