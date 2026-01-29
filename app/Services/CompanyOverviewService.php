<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

use App\Repositories\Interfaces\CompanyOverviewRepositoryInterface;
use App\Repositories\Interfaces\HistoricalPriceRepositoryInterface;
use App\Repositories\Interfaces\OpenInterestRepositoryInterface;
use App\Repositories\Interfaces\OptionRepositoryInterface;
use App\Services\Interfaces\CompanyOverviewServiceInterface;
use App\Models\CompanyOverview;

class CompanyOverviewService implements CompanyOverviewServiceInterface
{
    protected CompanyOverviewRepositoryInterface $repo;
    protected HistoricalPriceRepositoryInterface $histRepo;
    protected OpenInterestRepositoryInterface $oiRepo;
    protected string $apiKey;

    public function __construct(
        CompanyOverviewRepositoryInterface $repo,
        HistoricalPriceRepositoryInterface $histRepo,
        OpenInterestRepositoryInterface $oiRepo
    ) {
        $this->repo = $repo;
        $this->histRepo = $histRepo;
        $this->oiRepo = $oiRepo;
        $this->apiKey = config('services.alphavantage.key');
    }

    public function getOverview(string $symbol, bool $forceRefresh = false): array
    {
        $symbol   = strtoupper($symbol);
        $cacheKey = 'alpha_overview_' . $symbol;

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($symbol) {
            $overview = $this->repo->fetchOverview($symbol);
            return $overview ?? [];
        });
    }

    public function suggest(string $q, int $limit = 10): Collection
    {
        return $this->repo->suggest($q, $limit);
    }

    public function search(string $q = '', int $perPage = 20): LengthAwarePaginator
    {
        return $this->repo->search($q, $perPage);
    }

    public function getBySymbol(string $symbol): CompanyOverview
    {
        return $this->repo->findBySymbolOrFail($symbol);
    }

    public function getHistoricalPrices(string $symbol, string $outputSize = 'compact'): array
    {
        return $this->histRepo->fetchDailyAdjusted(strtoupper($symbol), $outputSize);
    }

    // =========================================================
    // 🧩 FUNGSI OPEN INTEREST DENGAN FALLBACK OTOMATIS
    // =========================================================
    public function getOpenInterestData(string $symbol): array
    {
        $symbol = strtoupper($symbol);
        $url = "https://www.alphavantage.co/query?function=HISTORICAL_OPTIONS&symbol={$symbol}&apikey={$this->apiKey}";

        try {
            $response = Http::timeout(10)->get($url);
            $data = $response->json('data');

            if ($response->failed() || empty($data)) {
                Log::warning("AlphaVantage Open Interest API gagal/empty untuk {$symbol}, fallback ke DB");
                return $this->getLocalOpenInterest($symbol);
            }

            return [
                'source' => 'api',
                'payload' => $this->processOpenInterest($data, $symbol),
            ];
        } catch (\Throwable $e) {
            Log::error("Open Interest API error untuk {$symbol}: " . $e->getMessage());
            return $this->getLocalOpenInterest($symbol);
        }
    }

    // =========================================================
    // 📦 FALLBACK: Ambil Open Interest dari database lokal
    // =========================================================
    protected function getLocalOpenInterest(string $symbol): array
    {
        try {
            $rows = $this->oiRepo->getBySymbol($symbol);

            if ($rows->isEmpty()) {
                return [
                    'source' => 'local',
                    'error' => "Tidak ada data Open Interest untuk {$symbol} di database lokal.",
                ];
            }

            $safeOI = fn($val) => (int) str_replace(',', '', $val ?? 0);
            $callOI = $rows->where('type', 'call')->sum(fn($r) => $safeOI($r->open_interest));
            $putOI  = $rows->where('type', 'put')->sum(fn($r) => $safeOI($r->open_interest));

            $dates = $rows->pluck('trade_date')->unique()->sortDesc()->take(30);
            $oiByDate = $rows->whereIn('trade_date', $dates)
                ->groupBy('trade_date')
                ->map(fn($group) => $group->sum(fn($r) => $safeOI($r->open_interest)));

            $avgOi30d = $oiByDate->avg() ?? 0;
            $latestOi = $oiByDate->first() ?? 0;
            $pctVsAvg = $avgOi30d ? round(($latestOi / $avgOi30d) * 100, 2) : null;

            $putCallRatio = $callOI ? round($putOI / $callOI, 2) : null;
            $sentiment = null;
            if ($putCallRatio !== null) {
                if ($putCallRatio < 0.7) {
                    $sentiment = 'Bullish';
                } elseif ($putCallRatio > 1.3) {
                    $sentiment = 'Bearish';
                } else {
                    $sentiment = 'Neutral';
                }
            }

            $groupedByExp = $rows->groupBy('expiration')->map(function ($group) use ($safeOI) {
                $call = $group->where('type', 'call')->sum(fn($r) => $safeOI($r->open_interest));
                $put = $group->where('type', 'put')->sum(fn($r) => $safeOI($r->open_interest));
                return [
                    'call_oi' => $call,
                    'put_oi' => $put,
                    'total_oi' => $call + $put,
                    'put_call_ratio' => $call ? round($put / $call, 2) : null,
                ];
            })->sortKeys();

            return [
                'source' => 'local',
                'payload' => [
                    'symbol' => $symbol,
                    'option_open_interest_stats' => [
                        'call' => $callOI,
                        'put' => $putOI,
                        'total' => $callOI + $putOI,
                        'put_call_ratio' => $putCallRatio,
                        'open_interest_avg_30d' => (int) $avgOi30d,
                        'pct_vs_avg' => $pctVsAvg,
                        'sentiment' => $sentiment,
                    ],
                    'option_oi_total_by_expiry' => $groupedByExp
                        ->map(fn($item, $exp) => array_merge(['expiration' => $exp], $item))
                        ->values()
                        ->toArray(),
                ],
            ];
        } catch (\Throwable $e) {
            Log::error("Gagal ambil Open Interest lokal untuk {$symbol}: " . $e->getMessage());
            return [
                'source' => 'local',
                'error' => "Kesalahan ambil data Open Interest lokal: {$e->getMessage()}",
            ];
        }
    }

    // =========================================================
    // 🔄 Proses Open Interest dari API AlphaVantage
    // =========================================================
    protected function processOpenInterest(array $data, string $symbol): array
    {
        $safeOI = fn($val) => (int) str_replace(',', '', $val ?? 0);

        $expirations = collect($data)->pluck('expiration')->unique()->sort();
        $nearestExp = $expirations->first();
        $filtered = collect($data)->where('expiration', $nearestExp);

        $callOI = $filtered->where('type', 'call')->sum(fn($o) => $safeOI($o['open_interest']));
        $putOI  = $filtered->where('type', 'put')->sum(fn($o) => $safeOI($o['open_interest']));

        $putCallRatio = $callOI ? round($putOI / $callOI, 2) : null;
        $sentiment = null;
        if ($putCallRatio !== null) {
            if ($putCallRatio < 0.7) {
                $sentiment = 'Bullish';
            } elseif ($putCallRatio > 1.3) {
                $sentiment = 'Bearish';
            } else {
                $sentiment = 'Neutral';
            }
        }

        $groupedByExp = collect($data)
            ->groupBy('expiration')
            ->map(function ($group) use ($safeOI) {
                $call = $group->where('type', 'call')->sum(fn($o) => $safeOI($o['open_interest']));
                $put = $group->where('type', 'put')->sum(fn($o) => $safeOI($o['open_interest']));
                return [
                    'call_oi' => $call,
                    'put_oi' => $put,
                    'total_oi' => $call + $put,
                    'put_call_ratio' => $call ? round($put / $call, 2) : null,
                ];
            })->sortKeys();

        return [
            'symbol' => $symbol,
            'expiration' => $nearestExp,
            'option_open_interest_stats' => [
                'call' => $callOI,
                'put' => $putOI,
                'total' => $callOI + $putOI,
                'put_call_ratio' => $putCallRatio,
                'open_interest_avg_30d' => null, // AlphaVantage tidak punya historical 30 hari
                'pct_vs_avg' => null,
                'sentiment' => $sentiment,
            ],
            'option_oi_total_by_expiry' => $groupedByExp
                ->map(fn($item, $exp) => array_merge(['expiration' => $exp], $item))
                ->values()
                ->toArray(),
        ];
    }

// =========================================================
// 📈 FUNGSI OPTION VOLUME DENGAN FALLBACK OTOMATIS
// =========================================================
public function getOptionVolumeData(string $symbol): array
{
    $symbol = strtoupper($symbol);
    $url = "https://www.alphavantage.co/query?function=HISTORICAL_OPTIONS&symbol={$symbol}&apikey={$this->apiKey}";

    try {
        $response = Http::timeout(10)->get($url);
        $data = $response->json('data');

        if ($response->failed() || empty($data)) {
            Log::warning("AlphaVantage Option Volume API gagal/empty untuk {$symbol}, fallback ke DB");
            return $this->getLocalOptionVolume($symbol);
        }

        return [
            'source' => 'api',
            'payload' => $this->processOptionVolume($data, $symbol),
        ];
    } catch (\Throwable $e) {
        Log::error("Option Volume API error untuk {$symbol}: " . $e->getMessage());
        return $this->getLocalOptionVolume($symbol);
    }
}

// =========================================================
// 📦 FALLBACK: Ambil Option Volume dari database lokal
// =========================================================
protected function getLocalOptionVolume(string $symbol): array
{
    try {
        // Gunakan repo OpenInterest (atau buat repo baru khusus option_chain_history)
        $rows = $this->oiRepo->getBySymbol($symbol);

        if ($rows->isEmpty()) {
            return [
                'source' => 'local',
                'error' => "Tidak ada data Option Volume untuk {$symbol} di database lokal.",
            ];
        }

        $safeVol = fn($val) => (int) str_replace(',', '', $val ?? 0);

        $expirations = $rows->pluck('expiration')->unique()->sort();
        $nearestExp = $expirations->first();
        $filtered = $rows->where('expiration', $nearestExp);

        $callVol = $filtered->where('type', 'call')->sum(fn($r) => $safeVol($r->volume));
        $putVol  = $filtered->where('type', 'put')->sum(fn($r) => $safeVol($r->volume));

        $putCallRatio = $callVol ? round($putVol / $callVol, 2) : null;
        $sentiment = null;
        if ($putCallRatio !== null) {
            if ($putCallRatio < 0.7) $sentiment = 'Bullish';
            elseif ($putCallRatio > 1.3) $sentiment = 'Bearish';
            else $sentiment = 'Neutral';
        }

        $groupedByExp = $rows->groupBy('expiration')->map(function ($group) use ($safeVol) {
            $call = $group->where('type', 'call')->sum(fn($r) => $safeVol($r->volume));
            $put = $group->where('type', 'put')->sum(fn($r) => $safeVol($r->volume));
            return [
                'call_vol' => $call,
                'put_vol' => $put,
                'total_vol' => $call + $put,
                'put_call_ratio' => $call ? round($put / $call, 2) : null,
            ];
        })->sortKeys();

        // Ambil top 20 highest volume
        $highest = $filtered
            ->sortByDesc(fn($r) => $safeVol($r->volume))
            ->take(20)
            ->map(fn($r) => [
                'strike' => (float) $r->strike,
                'type' => $r->type,
                'volume' => $safeVol($r->volume),
            ])->values();

        return [
            'source' => 'local',
            'payload' => [
                'symbol' => $symbol,
                'expiration' => $nearestExp,
                'option_volume_stats' => [
                    'call' => $callVol,
                    'put' => $putVol,
                    'total' => $callVol + $putVol,
                    'put_call_ratio' => $putCallRatio,
                    'sentiment' => $sentiment,
                ],
                'highest_volume_options' => $highest,
                'option_volume_total_by_expiry' => $groupedByExp
                    ->map(fn($item, $exp) => array_merge(['expiration' => $exp], $item))
                    ->values()
                    ->toArray(),
            ],
        ];
    } catch (\Throwable $e) {
        Log::error("Gagal ambil Option Volume lokal untuk {$symbol}: " . $e->getMessage());
        return [
            'source' => 'local',
            'error' => "Kesalahan ambil data Option Volume lokal: {$e->getMessage()}",
        ];
    }
}

// =========================================================
// 🔄 Proses Option Volume dari API AlphaVantage
// =========================================================
protected function processOptionVolume(array $data, string $symbol): array
{
    $safeVol = fn($val) => (int) str_replace(',', '', $val ?? 0);

    $expirations = collect($data)->pluck('expiration')->unique()->sort();
    $nearestExp = $expirations->first();
    $filtered = collect($data)->where('expiration', $nearestExp);

    $callVol = $filtered->where('type', 'call')->sum(fn($o) => $safeVol($o['volume']));
    $putVol  = $filtered->where('type', 'put')->sum(fn($o) => $safeVol($o['volume']));

    $putCallRatio = $callVol ? round($putVol / $callVol, 2) : null;
    $sentiment = null;
    if ($putCallRatio !== null) {
        if ($putCallRatio < 0.7) $sentiment = 'Bullish';
        elseif ($putCallRatio > 1.3) $sentiment = 'Bearish';
        else $sentiment = 'Neutral';
    }

    $groupedByExp = collect($data)
        ->groupBy('expiration')
        ->map(function ($group) use ($safeVol) {
            $call = $group->where('type', 'call')->sum(fn($o) => $safeVol($o['volume']));
            $put = $group->where('type', 'put')->sum(fn($o) => $safeVol($o['volume']));
            return [
                'call_vol' => $call,
                'put_vol' => $put,
                'total_vol' => $call + $put,
                'put_call_ratio' => $call ? round($put / $call, 2) : null,
            ];
        })->sortKeys();

    $highest = $filtered
        ->sortByDesc(fn($o) => $safeVol($o['volume']))
        ->take(20)
        ->map(fn($o) => [
            'strike' => (float) $o['strike'],
            'type' => $o['type'],
            'volume' => $safeVol($o['volume']),
        ])->values();

    return [
        'symbol' => $symbol,
        'expiration' => $nearestExp,
        'option_volume_stats' => [
            'call' => $callVol,
            'put' => $putVol,
            'total' => $callVol + $putVol,
            'put_call_ratio' => $putCallRatio,
            'sentiment' => $sentiment,
        ],
        'highest_volume_options' => $highest,
        'option_volume_total_by_expiry' => $groupedByExp
            ->map(fn($item, $exp) => array_merge(['expiration' => $exp], $item))
            ->values()
            ->toArray(),
    ];
}

    
}
