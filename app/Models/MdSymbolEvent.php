<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MdSymbolEvent extends Model
{
    protected $table = 'md_symbol_events';

    protected $fillable = [
        'symbol_id',
        'event_type',
        'old_value',
        'new_value',
        'event_date',
    ];

    protected $casts = [
        'old_value'  => 'array',
        'new_value'  => 'array',
        'event_date' => 'date',
    ];

    public function symbol()
    {
        return $this->belongsTo(MdSymbol::class, 'symbol_id');
    }
}
