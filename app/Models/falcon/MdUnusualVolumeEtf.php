<?php

namespace App\Models\falcon;

use App\Traits\HasUuid;
use App\Models\MdSymbol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MdUnusualVolumeEtf extends Model
{
    use HasFactory, HasUuid;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'md_unusual_volume_etf';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * The data type of the primary key.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'symbol_id',
        'price_str',
        'change_str',
        'pct_change_str',
        'volume_str',
        'avg_volume_str',
        'aum_str',
        'created_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * Get the symbol that owns the unusual volume ETF data.
     */
    public function symbol()
    {
        return $this->belongsTo(MdSymbol::class, 'symbol_id');
    }
}