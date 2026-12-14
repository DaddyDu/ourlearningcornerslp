<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserManagementController extends Controller
{
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $role = UserRole::from($validated['role']);
        $permissions = $this->normalizePermissions($role, $validated);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $role,
            'admin_permissions' => $permissions,
            'password' => $validated['password'],
            'timezone' => 'Asia/Manila',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        ActivityLogger::log(
            module: 'users',
            action: 'created',
            description: "Created {$role->value} account for {$user->name} ({$user->email})",
            subject: $user,
            properties: ['role' => $role->value, 'is_super_admin' => $permissions === null],
        );

        return back()->with('status', "Account created for {$user->name}.");
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $role = UserRole::from($validated['role']);
        $permissions = $this->normalizePermissions($role, $validated);

        /** @var User $actor */
        $actor = $request->user();

        if ($actor->id === $user->id && $role !== UserRole::Admin) {
            return back()->withErrors(['role' => 'You cannot remove your own admin role.']);
        }

        if ($actor->id === $user->id && $permissions !== null && ! ($permissions['users']['update'] ?? false)) {
            return back()->withErrors(['admin_permissions' => 'You cannot revoke your own user management access.']);
        }

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $role,
            'admin_permissions' => $permissions,
        ];

        if (filled($validated['password'] ?? null)) {
            $attributes['password'] = $validated['password'];
        }

        $user->update($attributes);

        ActivityLogger::log(
            module: 'users',
            action: 'updated',
            description: "Updated user {$user->name} ({$user->email})",
            subject: $user,
            properties: ['role' => $role->value, 'is_super_admin' => $permissions === null],
        );

        return back()->with('status', "Updated {$user->name}.");
    }

    public function verifyEmail(User $user): RedirectResponse
    {
        if ($user->hasVerifiedEmail()) {
            return back()->with('status', "{$user->name}'s email is already verified.");
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        ActivityLogger::log(
            module: 'users',
            action: 'verified_email',
            description: "Manually verified email for {$user->name} ({$user->email})",
            subject: $user,
        );

        return back()->with('status', "Email verified for {$user->name}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }

        $name = $user->name;
        $email = $user->email;

        ActivityLogger::log(
            module: 'users',
            action: 'deleted',
            description: "Deleted user {$name} ({$email})",
            subject: $user,
        );

        $user->delete();

        return back()->with('status', "Deleted user {$name}.");
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, array{read: bool, write: bool, update: bool, delete: bool}>|null
     */
    private function normalizePermissions(UserRole $role, array $validated): ?array
    {
        if ($role !== UserRole::Admin) {
            return null;
        }

        if ((bool) ($validated['is_super_admin'] ?? false)) {
            return null;
        }

        $input = is_array($validated['admin_permissions'] ?? null) ? $validated['admin_permissions'] : [];
        $normalized = [];

        foreach (User::ADMIN_MODULES as $module) {
            $moduleInput = is_array($input[$module] ?? null) ? $input[$module] : [];
            $write = (bool) ($moduleInput['write'] ?? false);
            $update = (bool) ($moduleInput['update'] ?? false);
            $delete = (bool) ($moduleInput['delete'] ?? false);
            $read = (bool) ($moduleInput['read'] ?? false) || $write || $update || $delete;

            $normalized[$module] = [
                'read' => $read,
                'write' => $write,
                'update' => $update,
                'delete' => $delete,
            ];
        }

        return $normalized;
    }
}
