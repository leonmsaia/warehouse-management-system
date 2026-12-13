<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyApiToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get token from header or query parameter
        $token = $request->header('X-API-Token') 
            ?? $request->header('Authorization') 
            ?? $request->query('api_token');
        
        // Remove 'Bearer ' prefix if present
        if ($token && str_starts_with($token, 'Bearer ')) {
            $token = substr($token, 7);
        }
        
        // Get valid token from settings
        $validToken = \App\Modules\Settings\Models\Setting::get('api_token', null);
        
        // If no token is configured, allow access (for development)
        if (!$validToken) {
            return $next($request);
        }
        
        // Verify token
        if (!$token || !hash_equals($validToken, (string) $token)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Invalid or missing API token.',
            ], 401);
        }
        
        return $next($request);
    }
}

