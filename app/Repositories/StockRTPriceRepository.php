<?php

namespace App\Repositories;

use App\Repositories\Interfaces\StockRTPriceRepositoryInterface;
use Illuminate\Support\Facades\Http;

class StockRTPriceRepository implements StockRTPriceRepositoryInterface
{
    protected string $token;
    protected string $base;

    public function __construct()
    {
        $this->token = config('services.finnhub.token');
        $this->base  = config('services.finnhub.base');
    }

    /**
     * Get real-time stock price
     */
    public function getRealTimePrice(string $ticker): ?float
    {
        if (!$this->token) {
            logger()->error('FINNHUB token missing');
            return null;
        }

        $response = Http::timeout(5)->get("{$this->base}/quote", [
            'symbol' => strtoupper($ticker),
            'token'  => $this->token,
        ]);

        if (!$response->ok()) {
            $this->logError('quote', $response);
            return null;
        }

        return $response->json('c');
    }

    /**
     * Get expected dividend yield (%)
     */
    public function getDividendYield(string $ticker): ?float
    {
        if (!$this->token) {
            logger()->error('FINNHUB token missing');
            return null;
        }

        $response = Http::timeout(5)->get("{$this->base}/stock/metric", [
            'symbol' => strtoupper($ticker),
            'metric' => 'all',
            'token'  => $this->token,
        ]);

        if (!$response->ok()) {
            $this->logError('metric', $response);
            return null;
        }

        return $response->json('metric.dividendYieldIndicatedAnnual');
    }

    /**
     * Helper to fetch price + dividend yield together
     */
    public function getStockSnapshot(string $ticker): array
    {
        return [
            'price' => $this->getRealTimePrice($ticker),
            'dividend_yield' => $this->getDividendYield($ticker),
        ];
    }

    /**
     * Centralized error logging
     */
    protected function logError(string $endpoint, $response): void
    {
        logger()->error("Finnhub {$endpoint} API failed", [
            'status' => $response->status(),
            'body'   => $response->body(),
        ]);
    }
}
