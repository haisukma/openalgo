<?php

namespace App\Models\falcon;

use App\Models\MdSymbol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MdSmartScore extends Model
{
    use HasFactory, HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table        = 'md_smart_score';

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
        'insider_action',
        'insider_value',
        'analyst_consensus',
        'average_price_target',
        'news_sentiment',
        'sma',
        'momentum',
        'roe',
        'asset_growth',
        'score',
        'classification',
        'updated_at',
        'created_at'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'score' => 'integer',
        'updated_at' => 'datetime',
        'created_at' => 'datetime'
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
