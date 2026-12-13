<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Session\Middleware\AuthenticateSession;

class AuthenticateWmsSession extends AuthenticateSession
{
    public function handle($request, Closure $next)
    {
        // Sessions created before session authentication was enabled must reauthenticate.
        if ($request->hasSession() && $request->user() && !$request->session()->has('password_hash_'.$this->auth->getDefaultDriver())) {
            $this->logout($request);
        }
        return parent::handle($request, $next);
    }
}
