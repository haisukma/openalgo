<?php

namespace App\Services;

use App\Repositories\Interfaces\CompanyOverviewRepositoryInterface;
use App\Services\Interfaces\CompanyDividendApiServiceInterface;
use App\Services\Interfaces\CompanyDividendServiceInterface;
use Illuminate\Support\Facades\Cache;
use App\Support\AnalystScoring;

final class CompanyDividendService implements CompanyDividendServiceInterface
{
    public function __construct(
        private readonly CompanyOverviewRepositoryInterface $overviewRepo,
        private readonly CompanyDividendApiServiceInterface $dividendApi,
    ) {}

    public function getViewData(string $symbol): array
    {
        $symbol = strtoupper($symbol);

        // === 1) OVERVIEW DARI DB LOKAL ===
        $overview = $this->overviewRepo->findBySymbol($symbol, [
            'symbol',
            'name',
            'sector',
            'industry',
            'description',
            'dividend_yield',
            'dividend_per_share',
            'ex_dividend_date',
            'country',
            'exchange',
            'currency',

            // ⬇️ tambahkan kandidat field analyst & metrik pendukung smart score
            'analyst_rating_strong_buy',
            'analyst_rating_buy',
            'analyst_rating_hold',
            'analyst_rating_sell',
            'analyst_rating_strong_sell',
            'analyst_consensus',
            'smart_score',

            // variasi nama (jika disimpan kapital dari provider)
            'AnalystRatingStrongBuy',
            'AnalystRatingBuy',
            'AnalystRatingHold',
            'AnalystRatingSell',
            'AnalystRatingStrongSell',

            // metrik opsional untuk smart score (pakai kalau tersedia)
            'QuarterlyEarningsGrowthYOY',
            'QuarterlyRevenueGrowthYOY',
            'ProfitMargin',
            'ReturnOnEquityTTM',
            'TrailingPE',
            'PERatio',
            'ForwardPE',
            'Beta',

        ]);
        abort_if(!$overview, 404, 'Symbol not found in local database.');

        // === 2) AMBIL & CACHE RAW DIVIDENDS ===
        $ttl = (int) config('services.alpha.dividends_ttl', (int) env('DIVIDENDS_CACHE_TTL', 10)); // menit
        $payload = Cache::remember("dividends:raw:$symbol", now()->addMinutes(max(1, $ttl)), function () use ($symbol) {
            return $this->dividendApi->fetchDividends(['symbol' => $symbol]);
        });

        // Tangani kemungkinan payload rate limit / error dari provider
        // (biarkan page tetap render dengan history kosong)
        $history = data_get($payload, 'data.dividends');
        if (!is_array($history)) {
            $history = data_get($payload, 'data', []);
        }
        $history = is_array($history) ? $history : [];

        // === 3) NORMALISASI, FILTER, SORT DESC ===
        $history = array_values(array_filter(array_map(function ($row) {
            // Normalisasi keys
            $ex  = $row['ex_dividend_date']  ?? $row['exDate']  ?? $row['ex_dividend']  ?? null;
            $rec = $row['record_date']       ?? $row['record']  ?? null;
            $pay = $row['payment_date']      ?? $row['payDate'] ?? $row['payment']     ?? null;
            $dec = $row['declaration_date']  ?? $row['decl']    ?? null;
            $fq  = $row['frequency']         ?? $row['freq']    ?? null;
            $amt = $row['amount']            ?? $row['dividend'] ?? null;

            // Normalisasi amount (komma → titik)
            if (is_string($amt)) {
                $amt = str_replace(',', '.', $amt);
            }
            $amt = is_numeric($amt) ? (float) $amt : null;

            // Normalisasi frequency (opsional)
            $fq = $this->normalizeFrequency($fq);

            return [
                'ex_dividend_date'  => $this->toDateOrNull($ex),
                'record_date'       => $this->toDateOrNull($rec),
                'payment_date'      => $this->toDateOrNull($pay),
                'declaration_date'  => $this->toDateOrNull($dec),
                'frequency'         => $fq,
                'amount'            => $amt,
                // simpan mentah juga bila dibutuhkan debugging
                // '_raw'           => $row,
            ];
        }, $history), function ($r) {
            // minimal punya salah satu tanggal agar berguna
            return !empty($r['ex_dividend_date']) || !empty($r['payment_date']);
        }));

        usort($history, function ($a, $b) {
            $ta = $this->prefDateToTimestamp($a);
            $tb = $this->prefDateToTimestamp($b);
            return $tb <=> $ta; // DESC (terbaru di atas)
        });

        // === 4) RINGKASAN TILE ===
        $latest      = $history[0] ?? null;
        $lastExDate  = $latest['ex_dividend_date'] ?? null;
        $lastPayDate = $latest['payment_date'] ?? null;
        $lastAmount  = isset($latest['amount']) && is_numeric($latest['amount'])
            ? (float) $latest['amount'] : null;

        // === 5) DATA CHART (12 TERAKHIR, KRONOLOGIS) ===
        $chartRowsDesc = array_slice($history, 0, 12);
        $chartRows     = array_reverse($chartRowsDesc); // lama -> baru

        $chartLabels = array_map(function ($r) {
            $d = $r['ex_dividend_date'] ?? null;
            $t = $d && strtotime($d) ? strtotime($d) : null;
            return $t ? date('M Y', $t) : '—';
        }, $chartRows);

        $chartData = array_map(function ($r) {
            $v = $r['amount'] ?? null;
            return is_numeric($v) ? (float) $v : 0.0;
        }, $chartRows);

        // === 6) KEMBALIKAN PAKET DATA VIEW ===


        // ... existing code ambil $overview, $history, dll

        // === Analyst Consensus (pakai overview fields) ===
        // AnalystScoring::computeConsensus($src) diasumsikan membaca key:
        // analyst_rating_strong_buy, analyst_rating_buy, analyst_rating_hold,
        // analyst_rating_sell, analyst_rating_strong_sell (apa pun casing-nya)
        // $analystConsensus = null;
        // try {
        //     $analystConsensus = AnalystScoring::computeConsensus($overview);
        // } catch (\Throwable $e) {
        //     $analystConsensus = null; // fallback aman
        // }


        $analystConsensus = $this->buildAnalystConsensusArray($overview);
        $analystScore10 = AnalystScoring::computeSmartScore($overview);

        $analystConsensus['period']      = 'Last 3 Months';
        $analystConsensus['period_from'] = now()->subMonths(3)->toDateString();
        $analystConsensus['period_to']   = now()->toDateString();


        // === 2b) Dividend Growth langsung dari API (Opsi A) ===
        // Rumus yang dipakai di repo: last_year - first_year (eksklusif) atau sesuai implementasi repo-mu.
        $spanMeta    = data_get($payload, 'meta', null);
        $growthYears = is_array($spanMeta) ? data_get($spanMeta, 'dividend_growth_years') : null;
        $sinceYear   = is_array($spanMeta) ? data_get($spanMeta, 'first_year') : null;
        $growthLabel = is_numeric($growthYears) ? "Over {$growthYears} years" : null;

        // (opsional) fallback sederhana dari $history kalau meta kosong:
        if ($growthYears === null || $sinceYear === null) {
            $yearsTmp = [];
            foreach ($history ?? [] as $r) {
                $d = $r['ex_dividend_date'] ?? $r['payment_date'] ?? null;
                $a = $r['amount'] ?? null;
                if ($d && is_numeric($a)) $yearsTmp[] = (int) substr($d, 0, 4);
            }
            if ($yearsTmp) {
                sort($yearsTmp);
                $first = $yearsTmp[0];
                $last  = $yearsTmp[count($yearsTmp) - 1];
                // pilih sesuai preferensi: eksklusif (tanpa +1) atau inklusif (+1)
                $growthYears = $growthYears ?? max(0, $last - $first);      // eksklusif
                // $growthYears = $growthYears ?? max(0, $last - $first + 1); // inklusif
                $sinceYear   = $sinceYear   ?? $first;
                $growthLabel = $growthLabel ?? "Over {$growthYears} years";
            }
        }




        return [
            'symbol'      => $symbol,
            'overview'    => $overview,
            'history'     => $history,
            'lastExDate'  => $lastExDate,
            'lastPayDate' => $lastPayDate,
            'lastAmount'  => $lastAmount,
            'chartLabels' => $chartLabels,
            'chartData'   => $chartData,
            'analystConsensus' => $analystConsensus,
            'analystScore10' => $analystScore10,


            'dividendGrowth' => [
                'consecutive_years' => $growthYears, // last - first (eksklusif)
                'since_year'        => $sinceYear,
                'label'             => $growthLabel,
            ],
        ];
    }

    // -----------------
    // Helpers
    // -----------------

    /** Preferensi timestamp untuk sorting: ex_dividend_date > payment_date > declaration_date > record_date */
    private function prefDateToTimestamp(array $r): int
    {
        foreach (['ex_dividend_date', 'payment_date', 'declaration_date', 'record_date'] as $k) {
            if (!empty($r[$k])) {
                $t = strtotime($r[$k]);
                if ($t !== false) return $t;
            }
        }
        return PHP_INT_MIN;
    }

    private function toDateOrNull(?string $value): ?string
    {
        if (!$value) return null;
        $t = strtotime($value);
        return $t ? date('Y-m-d', $t) : null;
    }

    private function normalizeFrequency($fq): ?string
    {
        if (!$fq) return null;
        $f = strtoupper((string) $fq);
        // contoh variasi umum
        return match (true) {
            str_contains($f, 'MONTH') || $f === 'M'     => 'Monthly',
            str_contains($f, 'QUART') || $f === 'Q'     => 'Quarterly',
            str_contains($f, 'SEMI')  || $f === 'S'     => 'Semi-Annual',
            str_contains($f, 'ANNU')  || $f === 'A'     => 'Annual',
            default => $fq, // apa adanya kalau tidak cocok
        };
    }





    /** int aman */
    private function toIntSafe($v): int
    {
        return is_numeric($v) ? (int)$v : 0;
    }

    /** label dari skor 1..5 */
    private function scoreToLabel(?float $avg): ?string
    {
        if ($avg === null) return null;
        return match (true) {
            $avg >= 4.5 => 'Strong Buy',
            $avg >= 3.5 => 'Buy',
            $avg >= 2.5 => 'Hold',
            $avg >= 1.5 => 'Sell',
            default     => 'Strong Sell',
        };
    }

    /** Bangun array consensus siap pakai untuk Blade */
    private function buildAnalystConsensusArray($overview): array
    {
        // baca berbagai alias field rating
        $sb = $this->toIntSafe(data_get($overview, 'analyst_rating_strong_buy') ?? data_get($overview, 'AnalystRatingStrongBuy'));
        $b  = $this->toIntSafe(data_get($overview, 'analyst_rating_buy')        ?? data_get($overview, 'AnalystRatingBuy'));
        $h  = $this->toIntSafe(data_get($overview, 'analyst_rating_hold')       ?? data_get($overview, 'AnalystRatingHold'));
        $s  = $this->toIntSafe(data_get($overview, 'analyst_rating_sell')       ?? data_get($overview, 'AnalystRatingSell'));
        $ss = $this->toIntSafe(data_get($overview, 'analyst_rating_strong_sell') ?? data_get($overview, 'AnalystRatingStrongSell'));

        $counts = [
            'strong_buy'  => $sb,
            'buy'         => $b,
            'hold'        => $h,
            'sell'        => $s,
            'strong_sell' => $ss,
        ];
        $total = array_sum($counts);

        // label via file App\Support\AnalystScoring milikmu
        $label = \App\Support\AnalystScoring::computeConsensus([
            'analyst_rating_strong_buy'  => $sb,
            'analyst_rating_buy'         => $b,
            'analyst_rating_hold'        => $h,
            'analyst_rating_sell'        => $s,
            'analyst_rating_strong_sell' => $ss,
        ]);

        // smart score (pakai metrik jika tersedia)
        $smartScore = \App\Support\AnalystScoring::computeSmartScore([
            'quarterly_earnings_growth_yoy' => data_get($overview, 'QuarterlyEarningsGrowthYOY') ?? data_get($overview, 'quarterly_earnings_growth_yoy'),
            'quarterly_revenue_growth_yoy'  => data_get($overview, 'QuarterlyRevenueGrowthYOY')  ?? data_get($overview, 'quarterly_revenue_growth_yoy'),
            'profit_margin'                 => data_get($overview, 'ProfitMargin')                ?? data_get($overview, 'profit_margin'),
            'return_on_equity_ttm'          => data_get($overview, 'ReturnOnEquityTTM')          ?? data_get($overview, 'return_on_equity_ttm'),
            'trailing_pe'                   => data_get($overview, 'TrailingPE')                  ?? data_get($overview, 'trailing_pe'),
            'pe_ratio'                      => data_get($overview, 'PERatio')                     ?? data_get($overview, 'pe_ratio'),
            'forward_pe'                    => data_get($overview, 'ForwardPE')                   ?? data_get($overview, 'forward_pe'),
            'beta'                          => data_get($overview, 'Beta')                        ?? data_get($overview, 'beta', 1.0),
        ]);

        // persentase untuk bar
        $pct = $total > 0 ? [
            'strong_buy'  => round($counts['strong_buy']  * 100 / $total, 1),
            'buy'         => round($counts['buy']         * 100 / $total, 1),
            'hold'        => round($counts['hold']        * 100 / $total, 1),
            'sell'        => round($counts['sell']        * 100 / $total, 1),
            'strong_sell' => round($counts['strong_sell'] * 100 / $total, 1),
        ] : ['strong_buy' => 0, 'buy' => 0, 'hold' => 0, 'sell' => 0, 'strong_sell' => 0];

        // fallback: kalau total 0 tapi ada teks 'analyst_consensus' dari sumber
        if ($total === 0 && ($src = data_get($overview, 'analyst_consensus'))) {
            $label = $src;
        }

        return [
            'label'       => $label,     // "Strong Buy"/"Buy"/"Hold"/dst
            'score'       => $total > 0 ? round(($sb * 5 + $b * 4 + $h * 3 + $s * 2 + $ss * 1) / $total, 2) : null,
            'total'       => $total,
            'counts'      => $counts,
            'percentages' => $pct,
            'smart_score' => $smartScore,
        ];
    }
}
