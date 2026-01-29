<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Membership extends Model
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
        'member_id',
        'plan_id',
        'change_by_admin',
        'start_date',
        'expiry_date',
        'status',

    ];

    public function members()
    {
        return $this->hasOne(Member::class, 'id', 'member_id');
    }

    public function plans()
    {
        return $this->hasOne(MembershipPlan::class, 'id', 'plan_id');
    }

    public function payment()
    {
        return $this->hasOne(MembershipPayment::class, 'membership_id', 'id');
    }
}
