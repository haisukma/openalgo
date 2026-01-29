<?php

namespace App\Repositories\MarketData;

use App\Services\AlphaVantageClient;
use App\Models\CompanyOverview; // ⬅️ pakai model lokal
use Illuminate\Support\Arr;

class AlphaRepo
{
    public function __construct(private AlphaVantageClient $av) {}

    private function unwrap(array $r): array
    {
        return ($r['ok'] ?? false) ? ($r['data'] ?? []) : [];
    }

    /* =========================
     * OVERVIEW: LOCAL MAPPER
     * ========================= */
    protected function mapModelToAv(CompanyOverview $m): array
    {
        // AV biasanya mengembalikan numerik sebagai string → seragamkan
        $s = fn($v) => $v === null ? null : (string) $v;

        return [
            'Symbol'               => $m->symbol,
            'Name'                 => $m->name,
            'AssetType'            => $m->asset_type,
            'Currency'             => $m->currency,
            'Sector'               => $m->sector,
            'Industry'             => $m->industry,
            'LatestQuarter'        => optional($m->latest_quarter)->toDateString(),
            'MarketCapitalization' => $s($m->market_capitalization),
            'EBITDA'               => $s($m->ebitda),
            'EVToEBITDA'           => $s($m->ev_to_ebitda),
            'EPS'                  => $s($m->eps),
            'SharesOutstanding'    => $s($m->shares_outstanding),
            'PercentInsiders'      => $s($m->percent_insiders),
            'PercentInstitutions'  => $s($m->percent_institutions),
            'DividendPerShare'     => $s($m->dividend_per_share),
            'DividendYield'        => $s($m->dividend_yield),
            'DividendDate'         => optional($m->dividend_date)->toDateString(),
            'ExDividendDate'       => optional($m->ex_dividend_date)->toDateString(),
            // tambahkan field lain bila perlu (PERatio, PEGRatio, dsb)
        ];
    }

    protected function overviewLocal(string $symbol): ?array
    {
        $row = CompanyOverview::query()
            ->where('symbol', strtoupper($symbol))
            ->first();

        return $row ? $this->mapModelToAv($row) : null;
    }

    protected function overviewApi(string $symbol): array
    {
        return $this->unwrap($this->av->fetchFunction('OVERVIEW', $symbol));
    }

    /**
     * Entry point: local | api | local_first (default)
     * .env -> OVERVIEW_SOURCE=local|api|local_first
     */
    public function overview(string $symbol): array
    {
        $mode = config('services.alphavantage.overview_source', 'local_first');

        if ($mode === 'local') {
            return $this->overviewLocal($symbol) ?? [];
        }
        if ($mode === 'api') {
            return $this->overviewApi($symbol);
        }
        // local_first
        return $this->overviewLocal($symbol) ?? $this->overviewApi($symbol);
    }

    /* =========================
     * DATA LAIN (API by default)
     * ========================= */
    public function earnings(string $symbol): array
    {
        return $this->unwrap($this->av->fetchFunction('EARNINGS', $symbol));
    }

    public function balanceSheet(string $symbol): array
    {
        return $this->unwrap($this->av->fetchFunction('BALANCE_SHEET', $symbol));
    }

    public function incomeStatement(string $symbol): array
    {
        return $this->unwrap($this->av->fetchFunction('INCOME_STATEMENT', $symbol));
    }

    public function cashFlow(string $symbol): array
    {
        return $this->unwrap($this->av->fetchFunction('CASH_FLOW', $symbol));
    }

    public function dailyPrices(string $symbol): array
    {
        return $this->unwrap($this->av->fetchFunction('TIME_SERIES_DAILY', $symbol));
    }

    /** Shares outstanding: cek DB dulu → fallback AV */
    public function sharesOutstanding(string $symbol): ?float
    {
        $local = CompanyOverview::query()
            ->where('symbol', strtoupper($symbol))
            ->value('shares_outstanding');

        if ($local !== null) {
            return (float) $local;
        }

        // fallback endpoint SHARES_OUTSTANDING → lalu Overview
        $r = $this->av->fetchFunction('SHARES_OUTSTANDING', $symbol);
        if (($r['ok'] ?? false) && is_array($r['data'] ?? null)) {
            $v = Arr::get($r['data'], 'annuals.0.shares_outstanding')
                ?? Arr::get($r['data'], 'shares.0.shares_outstanding');
            if ($v !== null) return (float) $v;
        }

        $ov = $this->overview($symbol);
        return isset($ov['SharesOutstanding']) ? (float) $ov['SharesOutstanding'] : null;
    }
}
