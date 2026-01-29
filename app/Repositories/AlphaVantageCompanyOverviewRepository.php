<?php

namespace App\Repositories;

use App\Repositories\Interfaces\CompanyOverviewRepositoryInterface;
use App\Models\CompanyOverview;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class AlphaVantageCompanyOverviewRepository implements CompanyOverviewRepositoryInterface
{
    protected string $apiKey;
    protected string $endpoint;
    protected int $cacheTtl;

    public function __construct()
    {
        $this->apiKey   = config('services.alphavantage.key');
        $this->endpoint = rtrim(config('services.alphavantage.base'), '/');
        $this->cacheTtl = (int) config('services.alphavantage.cache_ttl', 600);
    }

    protected function tag(string $symbol): string
    {
        return "[CompanyOverview:{$symbol}]";
    }

    public function fetchOverview(string $symbol): array
    {
        $symbol = strtoupper($symbol);
        $query = http_build_query([
            'function' => 'OVERVIEW',
            'symbol'   => $symbol,
            'apikey'   => $this->apiKey,
        ]);
        $url = "{$this->endpoint}?{$query}";

        // Log::debug($this->tag($symbol) . " Fetching AlphaVantage OVERVIEW", ['url' => $url]);

        $json = @file_get_contents($url);
        if ($json === false) {
            $err = error_get_last();
            // Log::error($this->tag($symbol) . " HTTP fetch failed", [
            //     'url' => $url,
            //     'error' => $err['message'] ?? 'unknown error',
            // ]);
            return [];
        }

        $data = json_decode($json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            // Log::error($this->tag($symbol) . " JSON decode error", [
            //     'json_error' => json_last_error_msg(),
            //     'raw_snippet' => mb_substr($json, 0, 300),
            // ]);
            return [];
        }

        if (isset($data['Note']) || isset($data['Information'])) {
            // Log::warning($this->tag($symbol) . " AlphaVantage note/information", [
            //     'note' => $data['Note'] ?? null,
            //     'information' => $data['Information'] ?? null,
            // ]);
            $data['_rate_note'] = $data['Note'] ?? $data['Information'] ?? 'Rate limited / info';
        }

        if (empty($data) || empty($data['Symbol'] ?? null)) {
            // Log::warning($this->tag($symbol) . " Empty/invalid overview payload", [
            //     'payload_keys' => array_keys($data ?? []),
            // ]);
        } else {
            // Log::info($this->tag($symbol) . " Overview fetched");
        }

        return $data ?? [];
    }

    public function findBySymbol(string $symbol): ?CompanyOverview
    {
        return CompanyOverview::where('symbol', strtoupper($symbol))->first();
    }

    /**
     * Simpan baris minimal untuk simbol (placeholder) saat payload kosong/error/rate-limit.
     */
    public function upsertMinimal(string $symbol, array $meta = []): CompanyOverview
    {
        $symbol = strtoupper($symbol);

        try {
            $model = CompanyOverview::firstOrNew(['symbol' => $symbol]);

            // Gabungkan raw lama (kalau ada) dengan meta terbaru agar jejak error tidak hilang.
            $existingRaw = is_array($model->raw ?? null) ? $model->raw : [];
            $model->raw = array_merge($existingRaw, [
                '_placeholder'  => true,
                '_sync_error'   => $meta['_sync_error'] ?? null,
                '_rate_note'    => $meta['_rate_note'] ?? null,
                '_source'       => 'alpha_overview',
                '_updated_at'   => now()->toIso8601String(),
            ]);

            $model->last_synced_at = now();

            $wasExists = $model->exists;
            $model->save();

            // Log::info($this->tag($symbol) . ' Placeholder ' . ($wasExists ? 'updated' : 'created'), [
            //     'id' => $model->id ?? null,
            //     'has_error' => !empty($meta['_sync_error']),
            //     'has_rate_note' => !empty($meta['_rate_note']),
            // ]);

            return $model;
        } catch (\Throwable $e) {
            // Log::error($this->tag($symbol) . " Placeholder upsert failed", [
            //     'exception' => get_class($e),
            //     'message'   => $e->getMessage(),
            // ]);
            throw $e;
        }
    }



    /**
     * Upsert dari payload Alpha. Selalu gunakan simbol dari parameter agar
     * kita tetap bisa menyimpan walaupun payload tidak berisi 'Symbol'.
     */
    public function upsertFromAlphaPayload(string $symbol, array $p): CompanyOverview
    {
        $symbol = strtoupper($symbol);

        $nullish = function ($v): bool {
            if ($v === null) return true;
            $t = trim((string) $v);
            // tambahkan pola jelek umum
            if ($t === '' || in_array(strtoupper($t), ['NONE', 'N/A', 'NULL', 'NA', '-', '—'], true)) return true;
            if ($t === '0000-00-00' || $t === '0000/00/00' || $t === '00-00-0000') return true;
            return false;
        };

        // helper caster
        $dec  = fn($v) => $nullish($v) ? null : (float) str_replace([',', ' '], '', (string) $v);
        $int  = fn($v) => $nullish($v) ? null : (int) preg_replace('/[^\d]/', '', (string) $v);
        $str  = function ($k) use ($nullish, $p): ?string {
            $v = $p[$k] ?? null;
            return $nullish($v) ? null : trim((string) $v);
        };

        $date = function ($k) use ($nullish, $p): ?string {
            $v = $p[$k] ?? null;
            if ($nullish($v)) return null;
            try {
                $dt = Carbon::parse($v);
                // buang tanggal tidak masuk akal
                if ($dt->year < 1900) return null;
                return $dt->toDateString(); // YYYY-MM-DD
            } catch (\Throwable) {
                return null;
            }
        };

        $data = [
            'symbol'                 => $symbol,
            'asset_type'             => $str('AssetType'),
            'name'                   => $str('Name'),
            'description'            => $str('Description'),
            'cik'                    => $str('CIK'),
            'exchange'               => $str('Exchange'),
            'currency'               => $str('Currency'),
            'country'                => $str('Country'),
            'sector'                 => $str('Sector'),
            'industry'               => $str('Industry'),
            'address'                => $str('Address'),
            'official_site'          => $str('OfficialSite') ?? $str('OfficialSiteUrl') ?? null,
            'fiscal_year_end'        => $str('FiscalYearEnd'),
            'latest_quarter'         => $date('LatestQuarter'),
            'market_capitalization'  => $int($p['MarketCapitalization'] ?? null),
            'ebitda'                 => $int($p['EBITDA'] ?? null),
            'pe_ratio'               => $dec($p['PERatio'] ?? null),
            'peg_ratio'              => $dec($p['PEGRatio'] ?? null),
            'book_value'             => $dec($p['BookValue'] ?? null),
            'dividend_per_share'     => $dec($p['DividendPerShare'] ?? null),
            'dividend_yield'         => $dec($p['DividendYield'] ?? null),
            'eps'                    => $dec($p['EPS'] ?? null),
            'revenue_per_share_ttm'  => $dec($p['RevenuePerShareTTM'] ?? null),
            'profit_margin'          => $dec($p['ProfitMargin'] ?? null),
            'operating_margin_ttm'   => $dec($p['OperatingMarginTTM'] ?? null),
            'return_on_assets_ttm'   => $dec($p['ReturnOnAssetsTTM'] ?? null),
            'return_on_equity_ttm'   => $dec($p['ReturnOnEquityTTM'] ?? null),
            'revenue_ttm'            => $int($p['RevenueTTM'] ?? null),
            'gross_profit_ttm'       => $int($p['GrossProfitTTM'] ?? null),
            'diluted_eps_ttm'        => $dec($p['DilutedEPSTTM'] ?? null),
            'quarterly_earnings_growth_yoy' => $dec($p['QuarterlyEarningsGrowthYOY'] ?? null),
            'quarterly_revenue_growth_yoy'  => $dec($p['QuarterlyRevenueGrowthYOY'] ?? null),
            'analyst_target_price'   => $dec($p['AnalystTargetPrice'] ?? null),
            'analyst_rating_strong_buy' => $int($p['AnalystRatingStrongBuy'] ?? null),
            'analyst_rating_buy'        => $int($p['AnalystRatingBuy'] ?? null),
            'analyst_rating_hold'       => $int($p['AnalystRatingHold'] ?? null),
            'analyst_rating_sell'       => $int($p['AnalystRatingSell'] ?? null),
            'analyst_rating_strong_sell' => $int($p['AnalystRatingStrongSell'] ?? null),
            'trailing_pe'            => $dec($p['TrailingPE'] ?? null),
            'forward_pe'             => $dec($p['ForwardPE'] ?? null),
            'price_to_sales_ratio_ttm' => $dec($p['PriceToSalesRatioTTM'] ?? null),
            'price_to_book_ratio'    => $dec($p['PriceToBookRatio'] ?? null),
            'ev_to_revenue'          => $dec($p['EVToRevenue'] ?? null),
            'ev_to_ebitda'           => $dec($p['EVToEBITDA'] ?? null),
            'beta'                   => $dec($p['Beta'] ?? null),
            'week_52_high'           => $dec($p['52WeekHigh'] ?? null),
            'week_52_low'            => $dec($p['52WeekLow'] ?? null),
            'moving_avg_50_day'      => $dec($p['50DayMovingAverage'] ?? null),
            'moving_avg_200_day'     => $dec($p['200DayMovingAverage'] ?? null),
            'shares_outstanding'     => $int($p['SharesOutstanding'] ?? null),
            'shares_float'           => $int($p['SharesFloat'] ?? null),
            'percent_insiders'       => $dec($p['PercentInsiders'] ?? null),
            'percent_institutions'   => $dec($p['PercentInstitutions'] ?? null),
            'dividend_date'          => $date('DividendDate'),
            'ex_dividend_date'       => $date('ExDividendDate'),
            'raw'                    => $p,
            'last_synced_at'         => now(),
        ];

        try {
            $model = CompanyOverview::firstOrNew(['symbol' => $symbol]);
            $existsBefore = $model->exists;
            $model->fill($data);

            $dirty = $model->isDirty();
            $model->save();

            // if (!$existsBefore) {
            //     Log::info($this->tag($symbol) . " Created", ['id' => $model->id]);
            // } else {
            //     $dirty
            //         ? Log::info($this->tag($symbol) . " Updated", ['id' => $model->id])
            //         : Log::debug($this->tag($symbol) . " Unchanged", ['id' => $model->id]);
            // }

            return $model;
        } catch (\Throwable $e) {
            Log::error($this->tag($symbol) . " Upsert failed", [
                'exception' => get_class($e),
                'message'   => $e->getMessage(),
            ]);
            throw $e;
        }
    }


    public function suggest(string $q, int $limit = 10): Collection
    {
        return CompanyOverview::query()
            ->select(['symbol', 'name', 'exchange', 'market_capitalization'])
            ->when($q !== '', function ($w) use ($q) {
                $w->where(fn($x) => $x->where('symbol', 'like', $q . '%')
                    ->orWhere('name', 'like', '%' . $q . '%'));
            })
            ->orderByRaw("CASE WHEN symbol LIKE ? THEN 0 ELSE 1 END", [$q . '%'])
            ->orderByDesc('market_capitalization')
            ->limit($limit)
            ->get();
    }

    public function search(string $q = '', int $perPage = 20): LengthAwarePaginator
    {
        return CompanyOverview::query()
            ->select(['symbol', 'name', 'exchange', 'sector', 'industry', 'market_capitalization'])
            ->when($q !== '', function ($w) use ($q) {
                $w->where(fn($x) => $x->where('symbol', 'like', $q . '%')
                    ->orWhere('name', 'like', '%' . $q . '%'));
            })
            ->orderByDesc('market_capitalization')
            ->paginate($perPage);
    }

    public function findBySymbolOrFail(string $symbol): CompanyOverview
    {
        return CompanyOverview::where('symbol', $symbol)->firstOrFail();
    }

    public function findBySymbols(string $symbol, array $columns = ['*']): ?CompanyOverview
    {
        return CompanyOverview::query()
            ->select($columns)
            ->where('symbol', strtoupper($symbol))
            ->first();
    }
}
