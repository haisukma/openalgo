<?php

namespace App\Models\falcon;

use App\Models\MdSymbol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MdOptionChainHistory extends Model
{
    use HasFactory, HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table        = 'md_option_chain_history';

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
        'contract_id',
        'expiration',
        'strike',
        'type',
        'last',
        'mark',
        'bid',
        'bid_size',
        'ask',
        'ask_size',
        'volume',
        'open_interest',
        'trade_date',
        'implied_volatility',
        'delta',
        'gamma',
        'theta',
        'vega',
        'rho',
        'created_at'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'expiration'            => 'date',
        'strike'                => 'decimal:2',
        'last'                  => 'decimal:4',
        'mark'                  => 'decimal:4',
        'bid'                   => 'decimal:4',
        'ask'                   => 'decimal:4',
        'volume'                => 'integer',
        'open_interest'         => 'integer',
        'trade_date'            => 'date',
        'implied_volatility'    => 'decimal:5',
        'delta'                 => 'decimal:5',
        'gamma'                 => 'decimal:5',
        'theta'                 => 'decimal:5',
        'vega'                  => 'decimal:5',
        'rho'                   => 'decimal:5',
        'created_at'            => 'datetime'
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
