<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\MembershipSuspension;

class CheckSuspension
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

        if (!$user || !$user->hasRole('member')) {
            return $next($request);
        }
            if (!$user->memberProfile) {
                return $next($request);
            }
                $activeSuspension = MembershipSuspension::whereMemberId($user->memberProfile->id)
                    ->where(function ($query) {
                        $query->where('status', 'Permanent')
                            ->orWhere(function ($q) {
                                $q->whereDate('start_date', '<=', now()->toDateString())
                                    ->whereDate('end_date', '>=', now()->toDateString());
                            });
                    })
                    ->whereNotIn('status', ['Rejected', 'Pending'])
                    ->first();

                if ($activeSuspension) {
                    Auth::logout();
                    return redirect()->route('login')->withErrors([
                        'email' => 'Your account is currently suspended.',
                    ]);
                }
                    return $next($request);
    }
}
