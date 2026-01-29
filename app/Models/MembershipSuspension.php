<?php

namespace App\Models;

use App\Models\HistorySuspension;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MembershipSuspension extends Model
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
        'suspension_id',
        'member_id',
        'reason',
        'start_date',
        'end_date',
        'status',
    ];

    /**
     * Get the member associated with the membership suspension.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function members(){
        return $this->hasOne(Member::class, 'id', 'member_id');
    }

    /**
     * Get the history of the membership suspension.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function histories()
    {
        return $this->hasMany(HistorySuspension::class, 'membership_suspension_id', 'id');
    }
}
