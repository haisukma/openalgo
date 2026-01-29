<?php

namespace App\Models\falcon;

use App\Models\MdSymbol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MdStockDetail extends Model
{
    use HasFactory, HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table        = 'md_stock_detail';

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
        'day_range',
        'previous_close',
        'avg_volume_10d',
        'avg_volume_30d',
        'avg_volume_3m',
        'week_range',
        'eps_estimate',
        'ev_to_marketcap',
        'ev_to_ebitda',
        'total_cash',
        'total_debt',
        'price_to_earning',
        'next_earnings',
        'price_target_year',
        'price_target_upside',
        'rating_consensus',
        'number_analyst_covering',
        'updated_at',
        'created_at'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'eps_estimate'              => 'decimal:4',
        'ev_to_marketcap'           => 'decimal:4',
        'ev_to_ebitda'              => 'decimal:4',
        'price_to_earning'          => 'decimal:4',
        'next_earnings'             => 'date',
        'number_analyst_covering'   => 'integer',
        'updated_at'                => 'datetime',
        'created_at'                => 'datetime'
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
