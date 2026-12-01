<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\WorkshopSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class SessionJoinController extends Controller
{
    public function __invoke(WorkshopSession $session): RedirectResponse
    {
        Gate::authorize('join', $session);

        abort_if($session->meeting_url === null, 403);

        return redirect()->away($session->meeting_url);
    }
}
