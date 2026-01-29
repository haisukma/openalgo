<?php

namespace App\Models;

use App\Models\Member;
use App\Models\MembershipSuspension;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class HistorySuspension extends Model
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
        'membership_suspension_id',
        'member_id',
        'reason',
        'start_date',
        'end_date',
        'status',
        'action',
    ];
    
    /**
     * Get the member associated with the history suspension.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id', 'id');
    }

    /**
     * Get the membership suspension associated with the history suspension.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function suspension(): BelongsTo
    {
        return $this->belongsTo(MembershipSuspension::class, 'membership_suspension_id', 'id');
    }
}
