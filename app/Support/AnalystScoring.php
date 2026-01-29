<?php

namespace App\Support;

class AnalystScoring
{
    /** Ambil nilai aman dari model/array/stdClass */
    private static function get($src, string $key, $default = null)
    {
        return data_get($src, $key, $default);
    }

    /** Terima model/array/stdClass */
    public static function computeConsensus($src): string
    {
        $sb = (int) self::get($src, 'analyst_rating_strong_buy', 0);
        $b  = (int) self::get($src, 'analyst_rating_buy', 0);
        $h  = (int) self::get($src, 'analyst_rating_hold', 0);
        $s  = (int) self::get($src, 'analyst_rating_sell', 0);
        $ss = (int) self::get($src, 'analyst_rating_strong_sell', 0);

        $buy_weight  = ($sb * 2) + $b;
        $hold_weight = $h;
        $sell_weight = ($ss * 2) + $s;

        $den = max($buy_weight + $hold_weight + $sell_weight, 1);
        $buy  = $buy_weight / $den;
        $hold = $hold_weight / $den;
        $sell = $sell_weight / $den;

        if ($buy >= 0.60 && $sell <= 0.15) return 'Strong Buy';
        if ($buy > $hold && ($buy - $sell) >= 0.10) return 'Moderate Buy';
        if ($sell >= 0.60 && $buy <= 0.15) return 'Strong Sell';
        if ($sell > $hold && ($sell - $buy) >= 0.10) return 'Moderate Sell';
        return 'Hold';
    }

    /** Terima model/array/stdClass */
    public static function computeSmartScore($src, ?float $epsSurprisePct = null): int
    {
        // 1) Analyst (0–3)
        $cons = self::computeConsensus($src);
        $analyst = match ($cons) {
            'Strong Buy'   => 3.0,
            'Moderate Buy' => 2.3,
            'Hold'         => 1.5,
            'Moderate Sell' => 0.8,
            'Strong Sell'  => 0.2,
            default        => 1.0,
        };

        // 2) Growth (0–3)
        $eg = (float) self::get($src, 'quarterly_earnings_growth_yoy', 0);
        $rg = (float) self::get($src, 'quarterly_revenue_growth_yoy', 0);
        $eg = max(-50, min(50, $eg)) / 50; // -1..1
        $rg = max(-50, min(50, $rg)) / 50;
        $growthBase = max(0, ($eg + $rg) / 2); // 0..1
        if ($epsSurprisePct !== null) {
            $growthBase += max(0, min($epsSurprisePct, 20) / 100 * 0.3);
        }
        $growth = min(1.0, $growthBase) * 3.0;

        // 3) Profitability (0–2)
        $pm  = (float) self::get($src, 'profit_margin', 0) / 20;
        $roe = (float) self::get($src, 'return_on_equity_ttm', 0) / 20;
        $profitability = max(0, min(1, ($pm + $roe) / 2)) * 2.0;

        // 4) Valuation (0–1)
        $trailing = (float) self::get($src, 'trailing_pe', self::get($src, 'pe_ratio', 0));
        $forward  = (float) self::get($src, 'forward_pe', 0);
        $valuation = 0.5;
        if ($trailing > 0 && $forward > 0) {
            $valuation = $forward < $trailing ? 1.0 : 0.5;
        }

        // 5) Stability (0–1)
        $beta = (float) self::get($src, 'beta', 1.0);
        $stability = ($beta >= 0.8 && $beta <= 1.3) ? 1.0 : 0.5;

        $raw = $analyst + $growth + $profitability + $valuation + $stability;
        return (int) round(max(1, min(10, $raw)));
    }
}
