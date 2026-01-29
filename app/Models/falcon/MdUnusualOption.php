<?php

namespace App\Models\falcon;

use App\Models\MdSymbol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MdUnusualOption extends Model
{
    use HasFactory, HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table        = 'md_unusual_options';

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
        'contract_name',
        'sentiment',
        'expiration_date',
        'strike_price',
        'option_type',
        'volume',
        'open_interest',
        'vol_oi',
        'created_at'
    ];

    protected $casts = [
        'expiration_date'   => 'date',
        'strike_price'      => 'decimal:2',
        'volume'            => 'integer',
        'open_interest'     => 'integer',
        'vol_oi'            => 'integer',
        'created_at'        => 'datetime'
    ];

    /**
     * Get the symbol associated with the unusual option.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function symbol()
    {
        return $this->belongsTo(MdSymbol::class, 'symbol_id');
    }
}
