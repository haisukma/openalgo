<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OptionHistory extends Model
{
    use HasFactory;

    protected $table = 'option_histories';

    protected $primaryKey = 'id';
    public $incrementing = false; // id CHAR(36)
    protected $keyType = 'string';

    public $timestamps = false; // Kalau tabel kamu nggak ada updated_at, created_at. Kalau ada, bisa true.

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
        'created_at',
    ];

    protected $casts = [
        'expiration' => 'date',
        'trade_date' => 'date',
        'strike' => 'decimal:2',
        'last' => 'decimal:4',
        'mark' => 'decimal:4',
        'bid' => 'decimal:4',
        'ask' => 'decimal:4',
        'implied_volatility' => 'decimal:5',
        'delta' => 'decimal:5',
        'gamma' => 'decimal:5',
        'theta' => 'decimal:5',
        'vega' => 'decimal:5',
        'rho' => 'decimal:5',
        'created_at' => 'datetime',
    ];

    public function symbol()
    {
        return $this->belongsTo(MdSymbol::class, 'symbol_id', 'id');
    }
}
