<?php

namespace App\Models\falcon;

use App\Traits\HasUuid;
use App\Models\MdSymbol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MdInsiderTrader extends Model
{
    use HasFactory, HasUuid;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'md_insider_trader';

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
        'executive',
        'executive_title',
        'transaction_date',
        'transaction_type',
        'shares',
        'transaction_value',
        'return_30d',
        'created_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'transaction_date'  => 'date',
        'shares'            => 'decimal:3',
        'transaction_value' => 'decimal:3',
        'return_30d'    => 'decimal:2',
        'created_at' => 'datetime',
    ];

    /**
     * Get the symbol that owns the insider trader data.
     */
    public function symbol()
    {
        return $this->belongsTo(MdSymbol::class, 'symbol_id');
    }
}