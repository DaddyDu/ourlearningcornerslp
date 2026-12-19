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
    public function verifyEmail(User $user): RedirectResponse
    {
        abort_unless($user->role === UserRole::Parent, 403, 'Only parent accounts can be managed here.');

        if ($user->hasVerifiedEmail()) {
            return back()->with('status', "{$user->name}'s email is already verified.");
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        ActivityLogger::log(
            module: 'parent_access',
            action: 'verified_email',
            description: "Manually verified email for parent {$user->name} ({$user->email})",
            subject: $user,
        );

        return back()->with('status', "Email verified for {$user->name}.");
    }

    public function setLocked(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === UserRole::Parent, 403, 'Only parent accounts can be managed here.');

        $validated = $request->validate([
            'is_locked' => ['required', 'boolean'],
        ]);

        $isLocked = (bool) $validated['is_locked'];
        $user->update(['is_locked' => $isLocked]);

        ActivityLogger::log(
            module: 'parent_access',
            action: $isLocked ? 'locked' : 'unlocked',
            description: ($isLocked ? 'Locked' : 'Unlocked')." parent account {$user->name} ({$user->email})",
            subject: $user,
        );

        return back()->with('status', $isLocked ? "{$user->name}'s account is now locked." : "{$user->name}'s account is now unlocked.");
    }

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
