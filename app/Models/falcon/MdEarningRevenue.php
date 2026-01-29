<?php

namespace App\Models\falcon;

use App\Models\MdSymbol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MdEarningRevenue extends Model
{
    use HasFactory, HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table        = 'md_earning_revenues';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey   = 'id';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing    = false;

    /**
     * The "type" of the primary key ID.
     *
     * @var string
     */
    protected $keyType      = 'string';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'symbol_id',
        'reported_date',
        'reported_eps',
        'estimated_eps',
        'revenue_estimate',
        'updated_at',
        'created_at'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'reported_date'     => 'date',
        'reported_eps'      => 'decimal:4',
        'estimated_eps'     => 'decimal:4',
        'updated_at'        => 'datetime',
        'created_at'        => 'datetime'
    ];

    /**
     * Relation to MdSymbol.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function symbol()
    {
        return $this->belongsTo(MdSymbol::class, 'symbol_id');
    }
}
