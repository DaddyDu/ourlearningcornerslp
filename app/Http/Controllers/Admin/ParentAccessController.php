<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class ParentAccessController extends Controller
{
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === UserRole::Parent, 403, 'Only parent accounts can be managed here.');

        $validated = $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user->update([
            'password' => $validated['password'],
        ]);

        ActivityLogger::log(
            module: 'parent_access',
            action: 'updated',
            description: "Reset password for parent {$user->name} ({$user->email})",
            subject: $user,
        );

        return back()->with('status', "Password updated for {$user->name}.");
    }
}
