<?php

namespace App\Models;

use Carbon\Carbon;
use App\Models\Member;
use App\Models\Feature;
use Illuminate\Support\Str;
use App\Models\UserActivity;
use App\Models\MembershipPlan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Notifications\Notifiable;
use Lab404\Impersonate\Models\Impersonate;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasRoles;
    use Notifiable;
    use Impersonate;

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'password',
        'type',
        'phone_number',
        'profile',
        'lang',
        'subscription',
        'subscription_expire_date',
        'is_active',
        'twofa_secret',
        'is_2fa',
        'email_verified_at',
    ];

    /**
     * The "booting" method of the model.
     *
     * This method is called during the model's boot process and is typically used to
     * define event hooks. In this case, it hooks into the "creating" event to ensure
     * that a UUID is automatically generated and assigned to the user_id attribute
     * whenever a new User model instance is being created, if it is not already set.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->user_id)) {
                $model->user_id = (string) Str::uuid();
            }
        });
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];


    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function canImpersonate()
    {
        // Example: Only admins can impersonate others
        return $this->type == 'root';
    }

    public function totalUser()
    {
        return User::whereNotIn('type',['tenant','maintainer'])->where('parent_id', $this->id)->count();
    }
    public function totalTenant()
    {
        return User::where('type','tenant')->where('parent_id', $this->id)->count();
    }

    public function totalMembers(){
        return Member::where('parent_id', $this->id)->count();
    }

    public function totalMembershiPlan(){
        return MembershipPlan::where('parent_id', $this->id)->count();
    }

    public function roleWiseUserCount($role)
    {
        return User::where('type', $role)->count();
    }

    public static function getDevice($user)
    {
        $mobileType = '/(?:phone|windows\s+phone|ipod|blackberry|(?:android|bb\d+|meego|silk|googlebot) .+? mobile|palm|windows\s+ce|opera mini|avantgo|mobilesafari|docomo)/i';
        $tabletType = '/(?:ipad|playbook|(?:android|bb\d+|meego|silk)(?! .+? mobile))/i';
        if (preg_match_all($mobileType, $user)) {
            return 'mobile';
        } else {
            if (preg_match_all($tabletType, $user)) {
                return 'tablet';
            } else {
                return 'desktop';
            }
        }
    }

    /**
     * Get all of the user's transactions.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Get the member profile associated with the user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function memberProfile(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    /**
     * Get the user activity associated with the user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function activity()
    {
        return $this->hasOne(UserActivity::class);
    }

    /**
     * Scope a query to only include users with a specific type.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $type
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByUserId($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Get the formatted last updated date and time.
     *
     * @return string|null
     */
    public function getFormattedLastUpdatedAttribute()
    {
        return $this->updated_at
            ? Carbon::parse($this->updated_at)->format('d M Y H:i:s')
            : null;
    }
}
