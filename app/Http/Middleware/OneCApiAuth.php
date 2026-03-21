<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OneCApiAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = config('services.1c.api_token');
        $allowedIps = config('services.1c.allowed_ips', []);

        // Check IP whitelist if configured
        if (!empty($allowedIps) && !in_array($request->ip(), $allowedIps)) {
            return response()->json(['error' => 'IP not allowed'], 403);
        }

        // Check API token if configured
        if ($token !== null) {
            $providedToken = $request->header('X-1C-API-Token') 
                ?? $request->bearerToken() 
                ?? $request->input('api_token');

            if ($providedToken !== $token) {
                return response()->json(['error' => 'Invalid or missing API token'], 401);
            }
        }

        return $next($request);
    }
}
