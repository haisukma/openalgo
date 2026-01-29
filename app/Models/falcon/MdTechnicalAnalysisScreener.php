<?php

namespace App\Models\falcon;

use App\Models\MdSymbol;
use App\Models\falcon\MdSmartScore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MdTechnicalAnalysisScreener extends Model
{
    use HasFactory, HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table        = 'md_technical_analysis_screener';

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
        'smart_score_id',
        'price',
        'moving_average_score',
        'technical_analysis_score',
        'oscillators_score',
        'analyst_price_target',
        'analyst_consensus',
        'market_cap',
        'created_at',
        'updated_at'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Relasi ke tabel md_symbols
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function symbol()
    {
        return $this->belongsTo(MdSymbol::class, 'symbol_id');
    }

    /**
     * Belongs to MdSmartScore.
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function smartScore()
    {
        return $this->belongsTo(MdSmartScore::class, 'smart_score_id');
    }
}
