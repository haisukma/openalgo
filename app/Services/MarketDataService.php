<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class MarketDataService
{
    private $apiKey = "F8A2XKW6MPZ3239Z";
    private $endpoint = "https://www.alphavantage.co/query";

    /**
     * Get Top Gainers / Losers / Most Active
     */
    public function getMarketMovers(): array
    {
        return Cache::remember("market_movers_all", 60, function () {
            $response = Http::get($this->endpoint, [
                "function" => "TOP_GAINERS_LOSERS",
                "apikey"   => $this->apiKey,
            ]);
            return $response->json();
        });
    }

    /**
     * Get company overview (for marketcap, PE ratio, etc.)
     */
    public function getOverview(string $symbol): array
    {
        return Cache::remember("stock_overview_" . $symbol, 3600, function () use ($symbol) {
            $response = Http::get($this->endpoint, [
                "function" => "OVERVIEW",
                "symbol"   => $symbol,
                "apikey"   => $this->apiKey,
            ]);
            return $response->json();
        });
    }

    /**
     * Get daily prices for a stock
     */
    public function getDaily(string $symbol): array
    {
        return Cache::remember("daily_" . $symbol, 3600, function () use ($symbol) {
            $response = Http::get($this->endpoint, [
                "function" => "TIME_SERIES_DAILY_ADJUSTED",
                "symbol"   => $symbol,
                "outputsize" => "full",
                "apikey"   => $this->apiKey,
            ]);
            return $response->json();
        });
    }

    /**
     * Calculate 52 week high/low
     */
    public function calculate52Week(array $daily): array
    {
        if (!isset($daily["Time Series (Daily)"])) return ["high" => null, "low" => null];

        $data = array_slice($daily["Time Series (Daily)"], 0, 252, true); // ~252 trading days
        $highs = array_map(fn($d) => $d["2. high"], $data);
        $lows  = array_map(fn($d) => $d["3. low"], $data);

        return [
            "high" => max($highs),
            "low"  => min($lows),
        ];
    }

    /**
     * Detect unusual volume (last day vs average)
     */
    public function detectUnusualVolume(array $daily): ?array
    {
        if (!isset($daily["Time Series (Daily)"])) return null;

        $data = $daily["Time Series (Daily)"];
        $volumes = array_map(fn($d) => $d["6. volume"], $data);

        $lastDayVolume = reset($volumes);
        $avgVolume = array_sum($volumes) / count($volumes);

        if ($avgVolume == 0) return null;

        $ratio = $lastDayVolume / $avgVolume;

        return [
            "last_day" => $lastDayVolume,
            "avg"      => round($avgVolume),
            "ratio"    => round($ratio, 2),
            "flag"     => $ratio > 2 ? "Unusual" : "Normal",
        ];
    }
}
