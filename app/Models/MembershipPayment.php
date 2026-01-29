<?php

namespace App\Models;

use App\Models\Membership;
use App\Models\StripPayment;
use Illuminate\Database\Eloquent\Model;
use Alfa6661\AutoNumber\AutoNumberTrait;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MembershipPayment extends Model
{
    use HasFactory, HasUuids, AutoNumberTrait;
    
    /**
     * Return the autonumber configuration array for this model.
     *
     * @return array
     */
    public function getAutoNumberOptions()
    {
        return [
            'invoice_id' => [
                'format' => function () {
                    return 'INV/' . date('ny') . '/?';
                },
                'length' => 5
            ]
        ];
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
        'payment_id',
        'membership_id',
        'plan_id',
        'payment_date',
        'amount',
        'payment_method',
        'transaction_id',
        'notes',
        'status',
        'invoice_id',
    ];
    
    public function members()
    {
        return $this->hasOne(Member::class, 'id', 'member_id');
    }

    public function plans()
    {
        return $this->hasOne(MembershipPlan::class, 'id', 'plan_id');
    }

    public static $payment_method=[
        'cash'=>'Cash',
        'bank'=>'Bank',
        'cheque'=>'Cheque',
        'upi'=>'UPI',
    ];

    public function stripe()
    {
        return $this->hasOne(StripPayment::class, 'membership_payment_id', 'id');
    }

    public function membership()
    {
        return $this->belongsTo(Membership::class);
    }
}
