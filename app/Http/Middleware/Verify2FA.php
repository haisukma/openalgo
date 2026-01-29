<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class Verify2FA
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return $next($request);
        }
            $user = Auth::user();
            if (!$user->is_2fa) {
                return $next($request);
            }
                if (session('2fa_verified') === true) {
                    return $next($request);
                }
        if ($request->is('login/otp') || $request->is('logout')) {
            return $next($request);
        }
            return redirect()->route('otp.show');
    }
}
