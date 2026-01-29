<?php

namespace App\Http\Middleware\PanelApp;

use Closure;
use App\Models\User;
use Illuminate\Http\Request;

class CheckMemberProfile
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
        $user = User::with('memberProfile')
            ->whereUserId($request->route('id'))
            ->first();
            
            if (!$user) {
                return redirect()->back()->with('error', __('User not found.'));
            }
                if (!$user->memberProfile) {
                    return redirect()->back()->with('error', __('You must complete your member profile to access this page.'));
                }
                    return $next($request);
    }
}