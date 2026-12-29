<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class ValidateVerificationSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            URL::hasValidSignature($request) || URL::hasValidRelativeSignature($request),
            403,
            'Invalid or expired email verification link.',
        );

        return $next($request);
    }
}
