<?php

namespace App\Models\falcon;

use App\Models\MdSymbol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MdEtfScreenerSnapshot extends Model
{
    use HasFactory, HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table        = 'md_etf_screener_snapshots';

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
        'price',
        'change_pct',
        'volume',
        'avg_volume',
        'analyst_price_target',
        'analyst_consensus',
        'expense_ratio',
        'total_holdings',
        'aum',
        'snapshot_date',
        'created_date'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'price'             => 'decimal:2',
        'change_pct'        => 'decimal:2',
        'volume'            => 'integer',
        'avg_volume'        => 'integer',
        'total_holdings'    => 'integer',
        'aum'               => 'integer',
        'snapshot_date'     => 'date',
        'created_date'      => 'datetime'
    ];

    /**
     * Belongs to MdSymbol.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function symbol()
    {
        return $this->belongsTo(MdSymbol::class, 'symbol_id');
    }
}
