<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use App\Support\AnalystScoring;

class CompanyOverview extends Model
{
    // ⬇️ ini penting
    protected $table = 'md_company_overviews';

    protected $fillable = [
        'symbol',
        'asset_type',
        'name',
        'description',
        'cik',
        'exchange',
        'currency',
        'country',
        'sector',
        'industry',
        'address',
        'official_site',
        'fiscal_year_end',
        'latest_quarter',
        'market_capitalization',
        'ebitda',
        'pe_ratio',
        'peg_ratio',
        'book_value',
        'dividend_per_share',
        'dividend_yield',
        'eps',
        'revenue_per_share_ttm',
        'profit_margin',
        'operating_margin_ttm',
        'return_on_assets_ttm',
        'return_on_equity_ttm',
        'revenue_ttm',
        'gross_profit_ttm',
        'diluted_eps_ttm',
        'quarterly_earnings_growth_yoy',
        'quarterly_revenue_growth_yoy',
        'analyst_target_price',
        'analyst_rating_strong_buy',
        'analyst_rating_buy',
        'analyst_rating_hold',
        'analyst_rating_sell',
        'analyst_rating_strong_sell',
        'trailing_pe',
        'forward_pe',
        'price_to_sales_ratio_ttm',
        'price_to_book_ratio',
        'ev_to_revenue',
        'ev_to_ebitda',
        'beta',
        'week_52_high',
        'week_52_low',
        'moving_avg_50_day',
        'moving_avg_200_day',
        'shares_outstanding',
        'shares_float',
        'percent_insiders',
        'percent_institutions',
        'dividend_date',
        'ex_dividend_date',
        'raw',
        'last_synced_at',
    ];

    protected $casts = [
        'raw'                => 'array',
        'latest_quarter'     => 'date',
        'dividend_date'      => 'date',
        'ex_dividend_date'   => 'date',
        'last_synced_at'     => 'datetime',
    ];

    protected $appends = [
        'analyst_consensus', // "Strong Buy", "Hold", dst
        'smart_score',       // 1..10
    ];

    public function symbolRef()
    {
        return $this->belongsTo(\App\Models\MdSymbol::class, 'symbol', 'symbol');
    }

    public function toOverviewArray(): array
    {
        return [
            'Symbol'               => $this->symbol,
            'Name'                 => $this->name,
            'AssetType'            => $this->asset_type,
            'Sector'               => $this->sector,
            'Industry'             => $this->industry,
            'LatestQuarter'        => optional($this->latest_quarter)->toDateString(),
            'MarketCapitalization' => $this->market_capitalization,
            'PERatio'              => $this->pe_ratio,
            'PEGRatio'             => $this->peg_ratio,
            'DividendPerShare'     => $this->dividend_per_share,
            'DividendYield'        => $this->dividend_yield,
            'DividendDate'         => optional($this->dividend_date)->toDateString(),
            'ExDividendDate'       => optional($this->ex_dividend_date)->toDateString(),
            '_last_synced_at'      => optional($this->last_synced_at)->toDateTimeString(),
        ];
    }

    public static function popular()
    {
        return self::query()
            ->whereNotNull('market_capitalization')
            ->where('market_capitalization', '>', 0)
            ->orderByDesc('market_capitalization')
            ->limit(8)
            ->get(['symbol', 'name', 'exchange', 'market_capitalization']);
    }


    protected function sanitizeDate($v): ?string
    {
        if ($v === null) return null;
        $t = trim((string) $v);
        if ($t === '' || in_array(strtoupper($t), ['NONE', 'N/A', 'NULL', 'NA', '-', '—'], true)) return null;
        if (in_array($t, ['0000-00-00', '0000/00/00', '00-00-0000'], true)) return null;
        try {
            $dt = Carbon::parse($t);
            return $dt->year < 1900 ? null : $dt->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    public function setLatestQuarterAttribute($v)
    {
        $this->attributes['latest_quarter'] = $this->sanitizeDate($v);
    }
    public function setDividendDateAttribute($v)
    {
        $this->attributes['dividend_date'] = $this->sanitizeDate($v);
    }
    public function setExDividendDateAttribute($v)
    {
        $this->attributes['ex_dividend_date'] = $this->sanitizeDate($v);
    }


    // === Accessors ===
    public function getAnalystConsensusAttribute(): ?string
    {
        return AnalystScoring::computeConsensus($this)['label'] ?? null;
    }

    public function getSmartScoreAttribute(): ?int
    {
        // Jika kamu punya eps surprise % di tabel earnings, bisa lempar di sini.
        return AnalystScoring::computeSmartScore($this, null);
    }
}
