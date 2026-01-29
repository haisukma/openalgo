<?php

namespace App\Models;

use Carbon\Carbon;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UserActivity extends Model
{
    use HasFactory, HasUuids;

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The "type" of the primary key ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     * */
    protected $fillable = [
        'user_id',
        'last_login_at',
        'last_activity_at',
    ];

    /**
     * Get the user that owns the activity.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the formatted last activity date and time.
     *
     * @return string|null
     */
    public function getFormattedLastActivityAttribute()
    {
        return $this->last_activity_at
            ? Carbon::parse($this->last_activity_at)->format('d M Y H:i:s')
            : null;
    }

    /**
     * Get the formatted last login date and time.
     *
     * @return string|null
     */
    public function getFormattedLastLoginAttribute()
    {
        return $this->last_login_at
            ? Carbon::parse($this->last_login_at)->format('d M Y H:i:s')
            : null;
    }

    /**
     * Get the user activity status.
     *
     * If the user has never logged in, return 'Inactive'.
     * If the user's last activity was more than a month ago, return 'Inactive'.
     * Otherwise, return 'Active'.
     *
     * @return string
     */
    public function getActivityStatusAttribute(): string
    {
        if (is_null($this->last_activity_at)) {
            return 'Never Logged In';
        }

        $lastSeen = Carbon::parse($this->last_activity_at);
        $diffInMinutes = $lastSeen->diffInMinutes(now());

        if ($diffInMinutes <= 10) {
            return 'Online';
        }

        if ($diffInMinutes <= 30) {
            return 'Idle';
        }

        if ($diffInMinutes <= 120) {
            return 'Recently Active';
        }

        return 'Offline';
    }
}
