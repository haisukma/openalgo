<?php

namespace App\Repositories;

use App\Repositories\Interfaces\CompanyDividendApiRepositoryInterface;
use RuntimeException;
use Illuminate\Support\Facades\Log;

class CompanyDividendApiRepository implements CompanyDividendApiRepositoryInterface
{
    protected string $apiKey;
    protected string $baseUrl;
    protected int $cacheTtl;

    public function __construct()
    {
        $this->apiKey   = (string) config('services.alphavantage.key');
        $this->baseUrl  = (string) config('services.alphavantage.base');
        $this->cacheTtl = (int) config('services.alphavantage.cache_ttl', 60);

        if ($this->apiKey === '') {
            throw new RuntimeException('Alpha Vantage API key is not configured');
        }

        if ($this->baseUrl === '') {
            throw new RuntimeException('Alpha Vantage base URL is not configured');
        }
    }

    public function getDividends(array $params): array
    {
        $symbol   = strtoupper(trim($params['symbol'] ?? ''));
        $fromYear = isset($params['from_year']) ? (int) $params['from_year'] : null;

        if ($symbol === '') {
            return [
                'status'  => false,
                'code'    => 400,
                'message' => 'Symbol is required',
                'data'    => [],
            ];
        }

        Log::info('=== DIVIDEND API CALL (Alpha Vantage DIVIDENDS) ===', [
            'symbol'   => $symbol,
            'fromYear' => $fromYear,
        ]);

        $rows = $this->fetchDividends($symbol, $fromYear);

        if (empty($rows)) {
            return [
                'status'  => true,
                'code'    => 200,
                'message' => 'OK (no dividend data)',
                'data'    => [],
                'meta'    => [
                    'from_year'             => $fromYear,
                    'first_year'            => null,
                    'last_year'             => null,
                    'dividend_growth_years' => null,
                ],
            ];
        }

        $years = array_map(
            static fn ($r) => (int) substr($r['ex_dividend_date'], 0, 4),
            $rows
        );

        sort($years);

        $first  = $years[0];
        $last   = end($years);
        $growth = max(0, $last - $first);

        return [
            'status'  => true,
            'code'    => 200,
            'message' => 'OK',
            'data'    => $rows,
            'meta'    => [
                'from_year'             => $fromYear,
                'first_year'            => $first,
                'last_year'             => $last,
                'dividend_growth_years' => $growth,
            ],
        ];
    }

    /**
     * Fetch dividends using Alpha Vantage DIVIDENDS endpoint
     */
    protected function fetchDividends(string $symbol, ?int $fromYear): array
    {
        $query = http_build_query([
            'function' => 'DIVIDENDS',
            'symbol'   => $symbol,
            'apikey'   => $this->apiKey,
        ]);

        $url = "{$this->baseUrl}?{$query}";

        Log::info('Fetching dividends from Alpha Vantage', [
            'symbol' => $symbol,
            'url'    => $url,
        ]);

        $json = @file_get_contents($url);

        Log::info('RAW DIVIDEND RESPONSE', [
            'symbol'        => $symbol,
            'api_key_used'  => substr($this->apiKey, 0, 4) . '****',
            'http_ok'       => $json !== false,
            'php_version'   => PHP_VERSION,
            'allow_fopen'   => ini_get('allow_url_fopen'),
        ]);

        if ($json === false) {
            Log::error('HTTP request failed for Alpha Vantage DIVIDENDS', [
                'symbol' => $symbol,
            ]);
            return [];
        }

        $response = json_decode($json, true);

        // Handle Alpha Vantage error payloads
        if (
            isset($response['Information']) ||
            isset($response['Note']) ||
            isset($response['Error Message'])
        ) {
            Log::warning('Alpha Vantage returned informational/error response', [
                'symbol'   => $symbol,
                'response' => $response,
            ]);
            return [];
        }

        if (!isset($response['data']) || !is_array($response['data'])) {
            Log::warning('DIVIDENDS response missing data array', [
                'symbol'   => $symbol,
                'response' => $response,
            ]);
            return [];
        }

        $rows = [];

        foreach ($response['data'] as $item) {
            if (!isset($item['ex_dividend_date'], $item['amount'])) {
                continue;
            }

            $year = (int) substr($item['ex_dividend_date'], 0, 4);

            if ($fromYear !== null && $year < $fromYear) {
                continue;
            }

            $rows[] = [
                'ex_dividend_date' => $item['ex_dividend_date'],
                'amount'           => (float) $item['amount'],
                'dividend'         => (float) $item['amount'],
            ];
        }

        return $rows;
    }
}
