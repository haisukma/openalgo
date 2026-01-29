<?php

namespace App\Http\Middleware\PanelApp;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureMemberProfileExists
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
        $user = Auth::user();
        if (!$user->hasRole('member')) {
            return $next($request);
        }
            if (!$user) {
                return redirect()->route('login')->withErrors([
                    'email' => 'You must be logged in to access this page.',
                ]);
            }
                if (!$user->memberProfile) {
                    return redirect()->route('member.profile.index')->with('error', __('You must complete your member profile to access this page.'));
                }
                    return $next($request);
    }
}
