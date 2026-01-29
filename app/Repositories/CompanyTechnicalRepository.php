<?php

namespace App\Repositories;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use App\Repositories\Interfaces\CompanyTechnicalRepositoryInterface;

class CompanyTechnicalRepository implements CompanyTechnicalRepositoryInterface
{
    public function getSeries(string $symbol, string $frame = '1d'): array
    {
        $symbol  = strtoupper($symbol);
        $frame   = $this->normalizeFrame($frame);
        $cacheTtl = (int) config('services.alphavantage.cache_ttl', 60); // detik (ubah ke addMinutes jika maunya menit)
        $baseUrl  = config('services.alphavantage.base', 'https://www.alphavantage.co/query');
        $apiKey   = config('services.alphavantage.key');

        return Cache::remember("alpha:series:{$symbol}:{$frame}", now()->addSeconds($cacheTtl), function () use ($symbol, $frame, $baseUrl, $apiKey) {
            [$fn, $params, $jsonKey] = $this->seriesParams($frame, $symbol);

            $res = Http::timeout(20)->retry(2, 300)->get($baseUrl, array_merge($params, [
                'function' => $fn,
                'apikey'   => $apiKey,
            ]));

            if (!$res->ok()) return [];

            $ts = $res->json()[$jsonKey] ?? [];
            if (!$ts) return [];

            $rows = [];
            foreach ($ts as $t => $row) {
                $rows[] = [
                    'time'   => $t,
                    'open'   => (float) ($row['1. open']  ?? $row['1. Open']  ?? 0),
                    'high'   => (float) ($row['2. high']  ?? $row['2. High']  ?? 0),
                    'low'    => (float) ($row['3. low']   ?? $row['3. Low']   ?? 0),
                    'close'  => (float) ($row['4. close'] ?? $row['4. Close'] ?? 0),
                    'volume' => (float) ($row['6. volume'] ?? $row['5. volume'] ?? 0),
                ];
            }
            usort($rows, fn($a, $b) => strcmp($b['time'], $a['time'])); // newest -> oldest
            return $rows;
        });
    }
    private function seriesParams(string $frame, string $symbol): array
    {
        return match ($frame) {
            '1m'  => ['TIME_SERIES_INTRADAY', ['symbol' => $symbol, 'interval' => '1min', 'outputsize' => 'full'], 'Time Series (1min)'],
            '5m'  => ['TIME_SERIES_INTRADAY', ['symbol' => $symbol, 'interval' => '5min', 'outputsize' => 'full'], 'Time Series (5min)'],
            '15m' => ['TIME_SERIES_INTRADAY', ['symbol' => $symbol, 'interval' => '15min', 'outputsize' => 'full'], 'Time Series (15min)'],
            '30m' => ['TIME_SERIES_INTRADAY', ['symbol' => $symbol, 'interval' => '30min', 'outputsize' => 'full'], 'Time Series (30min)'],
            '60m', '1h' => ['TIME_SERIES_INTRADAY', ['symbol' => $symbol, 'interval' => '60min', 'outputsize' => 'full'], 'Time Series (60min)'],
            '1w'  => ['TIME_SERIES_WEEKLY',  ['symbol' => $symbol], 'Weekly Time Series'],
            '1mo' => ['TIME_SERIES_MONTHLY', ['symbol' => $symbol], 'Monthly Time Series'],
            default => ['TIME_SERIES_DAILY_ADJUSTED', ['symbol' => $symbol, 'outputsize' => 'full'], 'Time Series (Daily)'],
        };
    }

    private function normalizeFrame(string $frame): string
    {
        $frame = strtolower(trim($frame));
        return in_array($frame, ['1m', '5m', '15m', '30m', '60m', '1h', '1d', '1w', '1mo'], true) ? $frame : '1d';
    }
}
