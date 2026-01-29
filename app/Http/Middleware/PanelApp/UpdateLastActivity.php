<?php

namespace App\Http\Middleware\PanelApp;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\UserActivity;
use Carbon\Carbon;

class UpdateLastActivity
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
        if (Auth::check()) {
            $user       = Auth::user();
            $activity   = $user->activity;
            $now        = Carbon::now();
            
            if (!$activity) {
                UserActivity::create([
                    'user_id' => $user->id,
                    'last_activity_at' => $now,
                ]);
            } elseif ($now->diffInMinutes($activity->last_activity_at) >= 1) {
                $activity->update(['last_activity_at' => $now]);
            }
        }
            return $next($request);
    }
}
