<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidLicense
{
    private const LICENSE_HASH = 'ce10024de8de0af4a39dff75110dbc185038eacc664b3b711f06baa7a8cedaea';

    private const ENCRYPTED_EXPIRY = 'TY5YfubOOi21w0E6mBwUHTPZU+ekzudo+1ePnRURSpk=.696e4a8bf940e16f591676604828f2729ee6cb190e2846aed913366e05e64e0f';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('up')) {
            return $next($request);
        }

        if (! $this->isLicenseValid() && $this->isExpired()) {
            if ($request->expectsJson() && ! $request->inertia()) {
                return response()->json([
                    'message' => 'Application license has expired. Please contact the developer.',
                ], 503);
            }

            return Inertia::render('LicenseExpired', [
                'expiresAtLabel' => $this->expiresAt()->format('F j, Y'),
            ])->toResponse($request)->setStatusCode(503);
        }

        return $next($request);
    }

    protected function isLicenseValid(): bool
    {
        $code = config('app.license_code');

        if (! is_string($code) || trim($code) === '') {
            return false;
        }

        return hash_equals(self::LICENSE_HASH, hash('sha256', trim($code)));
    }

    protected function isExpired(): bool
    {
        return now('Asia/Manila')->greaterThan($this->expiresAt());
    }

    protected function expiresAt(): Carbon
    {
        $parts = explode('.', self::ENCRYPTED_EXPIRY, 2);

        if (count($parts) !== 2) {
            return Carbon::createFromTimestamp(0, 'Asia/Manila');
        }

        [$cipherB64, $signature] = $parts;
        $key = hash('sha256', 'olc-slp-guard-k9x2-v1', true);
        $expectedSig = hash_hmac('sha256', $cipherB64, $key);

        if (! hash_equals($expectedSig, $signature)) {
            return Carbon::createFromTimestamp(0, 'Asia/Manila');
        }

        $iv = substr(hash('sha256', 'olc-slp-iv-7m4p', true), 0, 16);
        $rawCipher = base64_decode($cipherB64, true);

        if ($rawCipher === false) {
            return Carbon::createFromTimestamp(0, 'Asia/Manila');
        }

        $decrypted = openssl_decrypt($rawCipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);

        if (! is_string($decrypted) || $decrypted === '') {
            return Carbon::createFromTimestamp(0, 'Asia/Manila');
        }

        return Carbon::parse($decrypted, 'Asia/Manila');
    }
}
