<?php

namespace App\Models\falcon;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MdInsiderActivity extends Model
{
    use HasFactory, HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table        = 'md_insider_activity';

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
        'ticker',
        'trending_since',
        'price',
        'price_change',
        'signal_insider',
        'strategies',
        'market_cap',
        'signal_reasoning',
        'activities',
        'created_at'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'price'         => 'decimal:4',
        'activities'    => 'array',
        'created_at'    => 'datetime'
    ];
}
