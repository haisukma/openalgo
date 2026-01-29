<?php

namespace App\Http\Middleware\PanelApp;

use Closure;
use Carbon\Carbon;
use App\Models\Membership;
use Illuminate\Http\Request;
use Spatie\Permission\Exceptions\UnauthorizedException;

class CheckMembershipFeature
{
    
    /**
     * This middleware checks if the user has an active membership and is allowed to access the specified permission.
     * If the user does not have an active membership, it will redirect to the page where the user can purchase a membership.
     * If the user does not have the specified permission, it will redirect to the page where the user can check their features.
     */
    public function handle(Request $request, Closure $next, $permission, $guard = null)
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();
        if ($user->type === 'member') {
            if ($user->hasRole('Free')) {
                if (!$user->can($permission)) {
                    return redirect()->route('page.member.check.feature');
                }
                    return $next($request);
            }

            $memberProfile  = $user->memberProfile;
            $membership     = Membership::where('member_id', $memberProfile->id)
                                    ->where('status', 'Active')
                                    ->whereDate('expiry_date', '>=', Carbon::now())
                                    ->first();
                if (!$membership) {
                    return redirect()->route('page.member.noactive.membership');
                }
                    if (!$user->can($permission)) {
                        return redirect()->route('page.member.check.feature');
                    }
        }

        return $next($request);
    }
}