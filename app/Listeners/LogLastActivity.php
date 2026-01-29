<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use App\Models\UserActivity;
use Carbon\Carbon;

class LogLastActivity
{
    public function handle(Login $event): void
    {
        $user = $event->user;
        $now = Carbon::now();

        $activity = $user->activity;

        if (!$activity) {
            UserActivity::create([
                'user_id' => $user->id,
                'last_login_at' => $now,
                'last_activity_at' => $now,
            ]);
        } elseif ($now->diffInMinutes($activity->last_login_at) >= 1) {
            $activity->update(['last_login_at' => $now]);
        }
    }
}
