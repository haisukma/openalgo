<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\MdSymbol;

abstract class MdBaseEtf extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'symbol_id',
        'smart_score_id',
        'price',
        'change_pct',
        'volume',
        'avg_volume',
        'aum',
        'created_at',
    ];

    protected $casts = [
        'price'      => 'decimal:2',
        'change_pct' => 'decimal:2',
        'volume'     => 'integer',
        'avg_volume' => 'integer',
        'aum'        => 'integer',
        'created_at' => 'datetime',
    ];

    public function symbol()
    {
        return $this->belongsTo(MdSymbol::class, 'symbol_id');
    }

    public function smartScore()
    {
        return $this->belongsTo(SmartScore::class, 'smart_score_id');
    }
}
