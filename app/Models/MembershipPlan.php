<?php

namespace App\Models;

use Spatie\Permission\Models\Role;
use App\Models\MembershipPlanDetail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MembershipPlan extends Model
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
        'plan_id',
        'role_id',
        'plan_name',
        'plan_order',
        'is_free',
        'percent_discount',
        'price_discount',
        'price',
        'duration',
        'qty',
        'plan_description',
        'billing_frequency',
        'benefits',
        'access_level',
    ];

    /**
     * Get all of the membership plan details for the MembershipPlan
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function MembershipPlanDetail(): HasMany
    {
        return $this->hasMany(MembershipPlanDetail::class)->orderBy('status', 'desc');
    }

    /**
     * Get the role that this membership plan belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function role()    {
        return $this->belongsTo(Role::class);
    }
}

