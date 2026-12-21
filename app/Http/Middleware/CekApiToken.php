<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) config('app.api_token');

        if ($token === '' || !hash_equals($token, (string) $request->bearerToken())) {
            return response()->json(['pesan' => 'Token tidak valid'], 401);
        }

        return $next($request);
    }
}