<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction() && $request->getHost() === 'ourlearningcornerslp.com') {
            $url = 'https://www.ourlearningcornerslp.com'.$request->getRequestUri();

            return redirect()->to($url, 308);
        }

        return $next($request);
    }
}
