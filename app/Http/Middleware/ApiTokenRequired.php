<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
class ApiTokenRequired
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->user()?->currentAccessToken();
        if (!$request->bearerToken() || !($token instanceof PersonalAccessToken) || !$token->expires_at || $token->expires_at->isPast()) return response()->json(['message'=>'Token inválido o vencido.'], 401);
        return $next($request);
    }
}
