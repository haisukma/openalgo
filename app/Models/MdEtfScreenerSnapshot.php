<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MdEtfScreenerSnapshot extends Model
{
    // Nama tabel
    protected $table = 'md_etf_screener_snapshots';

    // Primary key
    protected $primaryKey = 'id';
    public $incrementing = false; // id = char(36)
    protected $keyType = 'string';

    // Mass assignable fields
    protected $fillable = [
        'id',
        'symbol_id',
        'price',
        'high_52w',
        'low_52w',
        'change_pct',
        'volume',
        'avg_volume',
        'analyst_price_target',
        'analyst_consensus',
        'expense_ratio',
        'total_holdings',
        'aum',
        'snapshot_date',
        'created_at',
    ];

    // Casting
    protected $casts = [
        'price'       => 'decimal:2',
        'high_52w'    => 'decimal:2',
        'low_52w'     => 'decimal:2',
        'change_pct'  => 'decimal:2',
        'volume'      => 'integer',
        'avg_volume'  => 'integer',
        'aum'         => 'integer',
        'total_holdings' => 'integer',
        'snapshot_date' => 'date',
        'created_at'    => 'datetime',
    ];

    /**
     * Relationship ke MdSymbol
     * PERBAIKAN: Gunakan 'id' bukan 'symbol'
     */
    public function symbol(): BelongsTo
    {
        // symbol_id di md_etf_screener_snapshots → id di md_symbols
        return $this->belongsTo(MdSymbol::class, 'symbol_id', 'id');
    }

    /**
     * Shortcut untuk ambil company overview
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(MdSymbol::class, 'symbol_id', 'id')->with('overview');
    }

    /**
     * Scope untuk data terbaru
     */
    public function scopeLatestSnapshot($query)
    {
        $latestDate = self::max('snapshot_date');
        return $query->whereDate('snapshot_date', $latestDate);
    }

    /**
     * Scope untuk search
     */
    public function scopeSearch($query, $searchTerm)
    {
        return $query->whereHas('symbol', function($q) use ($searchTerm) {
            $q->where('symbol', 'like', '%' . $searchTerm . '%')
              ->orWhere('name', 'like', '%' . $searchTerm . '%');
        });
    }

    /**
     * Format AUM untuk display
     */
    public function getFormattedAumAttribute(): string
    {
        if (!$this->aum) return '-';
        
        if ($this->aum >= 1000000000) {
            return '$' . number_format($this->aum / 1000000000, 2) . 'B';
        } elseif ($this->aum >= 1000000) {
            return '$' . number_format($this->aum / 1000000, 2) . 'M';
        } else {
            return '$' . number_format($this->aum);
        }
    }

    /**
     * Format volume untuk display
     */
    public function getFormattedVolumeAttribute(): string
    {
        if (!$this->volume) return '-';
        
        if ($this->volume >= 1000000) {
            return number_format($this->volume / 1000000, 2) . 'M';
        } elseif ($this->volume >= 1000) {
            return number_format($this->volume / 1000, 2) . 'K';
        } else {
            return number_format($this->volume);
        }
    }

    /**
     * Parse expense ratio
     */
    public function getExpenseRatioValueAttribute(): ?float
    {
        if (!$this->expense_ratio) return null;
        
        $ratio = str_replace(['%', ','], '', $this->expense_ratio);
        return is_numeric($ratio) ? (float)$ratio : null;
    }
}