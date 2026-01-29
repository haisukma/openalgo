<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmartScore extends Model
{
    use HasFactory;

    // Nama tabel
    protected $table = 'md_smart_score';

    // Primary key
    protected $primaryKey = 'id';
    public $incrementing = false; // karena id CHAR(36)
    protected $keyType = 'string';

    // Timestamp
    public $timestamps = true; // gunakan created_at

    // Fillable fields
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
     * Relasi ke tabel md__technical_analysis_screener
     */
    public function technicalAnalyses()
    {
        return $this->hasMany(TechnicalAnalysisScreener::class, 'smart_score_id', 'id');
    }
}
