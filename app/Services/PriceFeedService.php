<?php

// app/Services/AlphaVantage/PriceFeedService.php
namespace App\Services;

use App\Services\Interfaces\PriceFeedServiceInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PriceFeedService implements PriceFeedServiceInterface
{
    public function __construct(protected ?string $apiKey = null)
    {
        $this->apiKey = $this->apiKey ?: config('services.alpha_vantage.key');
    }

    public function latestClose(string $symbol): ?float
    {
        $symbol = strtoupper($symbol);

        // 1) GLOBAL_QUOTE (cache 2 menit)
        $q = Cache::remember("av:global_quote:{$symbol}", 120, function () use ($symbol) {
            $res = Http::timeout(10)->get('https://www.alphavantage.co/query', [
                'function' => 'GLOBAL_QUOTE',
                'symbol'   => $symbol,
                'apikey'   => $this->apiKey,
            ]);
            if (!$res->ok()) return null;
            return $res->json()['Global Quote'] ?? null;
        });

        if (is_array($q)) {
            $price = $q['05. price'] ?? $q['08. previous close'] ?? null;
            if ($price !== null) return (float)$price;
        }

        // 2) Fallback: TIME_SERIES_DAILY_ADJUSTED (cache 10 menit)
        $series = $this->seriesDaily($symbol, 1);
        return $series[0]['close'] ?? null;
    }

    public function seriesDaily(string $symbol, int $limit = 120): array
    {
        $symbol = strtoupper($symbol);
        $limit  = max(1, min($limit, 500)); // jaga-jaga

        $raw = Cache::remember("av:ts_daily:{$symbol}:compact", 600, function () use ($symbol) {
            $res = Http::timeout(12)->get('https://www.alphavantage.co/query', [
                'function'   => 'TIME_SERIES_DAILY_ADJUSTED',
                'symbol'     => $symbol,
                'outputsize' => 'compact', // ~100 hari
                'apikey'     => $this->apiKey,
            ]);
            if (!$res->ok()) return null;
            return $res->json()['Time Series (Daily)'] ?? null;
        });

        if (!is_array($raw) || empty($raw)) return [];

        // Ubah ke array terurut ASC by date
        $rows = [];
        foreach ($raw as $date => $v) {
            $rows[] = [
                'date'  => $date,
                'close' => (float)($v['4. close'] ?? 0),
            ];
        }
        usort($rows, fn($a, $b) => strcmp($a['date'], $b['date']));

        // Ambil ujung belakang sesuai limit
        if (count($rows) > $limit) {
            $rows = array_slice($rows, -$limit);
        }

        return $rows;
    }
}
