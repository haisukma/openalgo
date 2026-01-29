<?php

namespace App\Models;

use App\Models\User;
use App\Models\Membership;
use Illuminate\Support\Str;
use App\Models\MembershipSuspension;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Member extends Model
{
    use HasFactory, HasUuids;

    /**
     * Setup the model event hooks.
     *
     * This method is called when the model is booted and is used to
     * set up any event hooks that need to be registered.
     *
     * In this case, we are listening for the creating event and
     * setting the member_id to a uuid if it is null.
     *
     * @return void
     */
    protected static function booted()
    {
        static::creating(function ($model) {
            $model->member_id = $model->member_id ?? Str::uuid();
        });
    }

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
        'member_id',
        'first_name',
        'last_name',
        'gender',
        'dob',
        'emergency_contact_information',
        'address',
        'notes'
    ];

    /**
     * Get the active memberships associated with the member.
     * 
     * The active memberships are the memberships which are not expired and have
     * the status of 'Active'.
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function activeMemberships()
    {
        return $this->hasMany(Membership::class, 'member_id', 'id')
                    ->where('expiry_date', '>=', now()->toDateString())
                    ->whereIn('status', ['Active']);
    }

    /**
     * Get all the memberships associated with the member.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function memberships()
    {
        return $this->hasMany(Membership::class, 'member_id', 'id')->orderBy('created_at', 'desc');
    }

    /**
     * Get the user associated with the member.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    /**
     * Relasi ke suspensi aktif (membership_suspensions)
     */
    public function suspensions()
    {
        return $this->hasMany(MembershipSuspension::class, 'member_id', 'id');
    }
}
