<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Repositories\OpenInterestRepository;
use Illuminate\Support\Arr;

class OpenInterestService
{
    protected $repository;
    protected $apiKey;

    public function __construct(OpenInterestRepository $repository)
    {
        $this->repository = $repository;
        $this->apiKey = config('services.alphavantage.key');
    }

    public function getOpenInterestData(string $symbol): array
    {
        $url = "https://www.alphavantage.co/query?function=HISTORICAL_OPTIONS&symbol={$symbol}&apikey={$this->apiKey}";

        try {
            $response = Http::timeout(10)->get($url);

            if ($response->failed() || !$response->json('data')) {
                Log::warning("AlphaVantage API failed for {$symbol}, fallback to DB.");
                return $this->fromDb($symbol, 'db');
            }

            $data = $response->json('data');

            if (empty($data)) {
                Log::info("Empty API data for {$symbol}, fallback to DB.");
                return $this->fromDb($symbol, 'db');
            }

            return $this->processData($data, $symbol, 'api');

        } catch (\Throwable $e) {
            Log::error("API error for {$symbol}: " . $e->getMessage());
            return $this->fromDb($symbol, 'db');
        }
    }

    protected function fromDb(string $symbol, string $source): array
    {
        $data = $this->repository->getBySymbol($symbol)->toArray();

        return $this->processData($data, $symbol, $source);
    }

    protected function processData(array $data, string $symbol, string $source): array
    {
        if (empty($data)) return ['error' => "No data for {$symbol}"];

        $safeOI = fn($val) => (int) str_replace(',', '', $val ?? 0);

        // 📌 Cari expiration terdekat
        $expirations = collect($data)->pluck('expiration')->unique()->sort();
        $nearestExp = $expirations->first();

        // Filter hanya data dengan expiration terdekat
        $filtered = collect($data)->where('expiration', $nearestExp);

        // 📊 Total Call & Put OI
        $callOI = $filtered->where('type', 'call')->sum(fn($o) => $safeOI($o['open_interest']));
        $putOI  = $filtered->where('type', 'put')->sum(fn($o) => $safeOI($o['open_interest']));

        // 📈 Group data berdasarkan expiration untuk chart kedua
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

        // 🔝 20 Strike dengan OI terbesar
        $topOI = $filtered->sortByDesc(fn($o) => $safeOI($o['open_interest']))
            ->take(20)
            ->map(fn($o) => [
                'strike' => $o['strike'],
                'type' => $o['type'],
                'open_interest' => $safeOI($o['open_interest']),
            ])
            ->values();

        // ✅ Tambahan: Open Interest by Strike
        $strikeGrouped = [];

        foreach ($filtered as $option) {
            $strike = (string) $option['strike'];
            $type = strtolower($option['type']);
            $oi = $safeOI($option['open_interest']);

            if (!isset($strikeGrouped[$strike])) {
                $strikeGrouped[$strike] = ['call' => 0, 'put' => 0];
            }

            if ($type === 'call') {
                $strikeGrouped[$strike]['call'] += $oi;
            } elseif ($type === 'put') {
                $strikeGrouped[$strike]['put'] += $oi;
            }
        }

        ksort($strikeGrouped, SORT_NUMERIC); // urut berdasarkan strike

        $openInterestByStrike = [
            'labels' => array_keys($strikeGrouped),
            'call' => array_map(fn($row) => $row['call'], $strikeGrouped),
            'put' => array_map(fn($row) => $row['put'], $strikeGrouped),
        ];

        // Final return
        return [
            'symbol' => strtoupper($symbol),
            'expiration' => $nearestExp,
            'source' => $source,
            'option_open_interest_stats' => [
                'call' => $callOI,
                'put' => $putOI,
                'total' => $callOI + $putOI,
                'put_call_ratio' => $callOI ? round($putOI / $callOI, 2) : null,
            ],
            'highest_open_interest_options' => $topOI,
            'option_oi_total_by_expiry' => $groupedByExp->map(function ($item, $exp) {
                return array_merge(['expiration' => $exp], $item);
            })->values()->toArray(),
            'open_interest_by_strike' => $openInterestByStrike, // ✅ dikirim ke Blade
        ];
    }
}
