<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MdTechnicalAnalysisScreener extends Model
{
    use HasFactory;

    // Nama tabel
    protected $table = 'md_technical_analysis_screener';

    // Primary key
    protected $primaryKey = 'id';
    public $incrementing = false; // karena id CHAR(36)
    protected $keyType = 'string';

    // Timestamp
    public $timestamps = true; // gunakan created_at & updated_at

    // Fillable fields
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
    ];

    // --------------------------
    // RELASI
    // --------------------------

    /**
     * Relasi ke tabel md_symbols
     */
    public function symbol()
    {
        return $this->belongsTo(MdSymbol::class, 'symbol_id', 'id');
    }

    /**
     * Relasi ke tabel smart_score
     */
    public function smartScore()
    {
        return $this->belongsTo(SmartScore::class, 'smart_score_id', 'id');
    }

    public function getFormattedMarketCapAttribute()
{
    return $this->market_cap ?: '-';
}


}
