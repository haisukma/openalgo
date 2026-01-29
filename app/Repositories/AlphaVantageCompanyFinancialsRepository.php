<?php
// app/Repositories/AlphaVantageCompanyFinancialsRepository.php

namespace App\Repositories;

use App\Repositories\Interfaces\CompanyFinancialsRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class AlphaVantageCompanyFinancialsRepository implements CompanyFinancialsRepositoryInterface
{
    public function __construct(
        private readonly string $baseUrl  = 'https://www.alphavantage.co/query',
        private ?string $apiKey  = null,
        private int $ttlSeconds  = 600
    ) {
        $this->apiKey ??= config('services.alpha_vantage.key', env('ALPHAVANTAGE_API_KEY'));
        $this->ttlSeconds = (int) config('services.alpha_vantage.ttl', $this->ttlSeconds);
    }

    public function fetchCompanyIncomeStatement(string $symbol): array
    {
        $cacheKey = "company_income_statement_{$symbol}";

        return Cache::remember($cacheKey, now()->addSeconds($this->ttlSeconds), function () use ($symbol) {
            $resp = Http::timeout(15)->retry(2, 200)
                ->get($this->baseUrl, [
                    'function' => 'INCOME_STATEMENT',
                    'symbol'   => $symbol,
                    'apikey'   => $this->apiKey,
                ]);

            if (!$resp->ok()) return [];

            $json = $resp->json();
            if (!is_array($json) || isset($json['Note']) || isset($json['Information']) || isset($json['Error Message'])) {
                return [];
            }

            $json['symbol'] = $json['symbol'] ?? $symbol;
            return $json;
        });
    }
}
