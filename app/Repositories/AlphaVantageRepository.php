<?php

namespace App\Repositories;

use App\Repositories\Interfaces\ETFScreenRepositoryInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Models\MdSymbol;

class AlphaVantageRepository implements ETFScreenRepositoryInterface
{
    protected $base;
    protected $apiKey;

    public function __construct()
    {
        $this->base = config('services.alphavantage.base', 'https://www.alphavantage.co/query');
        $this->apiKey = config('services.alphavantage.key', env('ALPHAVANTAGE_API_KEY'));
                            
    }

    /**
     * Helper: Normalize symbol
     */
    protected function normalizeSymbol(?string $symbol): string
    {
        // Normalize: Uppercase + remove non-alphanumeric characters (e.g., spaces, dashes)
        return strtoupper(preg_replace('/[^A-Z0-9]/', '', trim($symbol ?? '')));
    }

    /**
     * Request handler with caching
     */
    protected function request(array $params, int $minutes = 5): array
    {
        $params['apikey'] = $this->apiKey;
        $cacheKey = 'av:' . md5(http_build_query($params));

        return Cache::remember($cacheKey, now()->addMinutes($minutes), function () use ($params) {
            $resp = Http::timeout(10)->get($this->base . '/query', $params);

            if ($resp->failed()) {
                return ['error' => 'HTTP request failed'];
            }

            $data = $resp->json();

            if (isset($data['Note'])) {
                return ['error' => 'rate_limited', 'raw' => $data];
            }

            return $data;
        });
    }

    /**
     * Process CSV rows from listing status and flag those with links
     */
    public function processRowsWithLinks(array $headers, array $rows): array
    {
        $existingTickers = MdSymbol::pluck('symbol')
            ->map(fn($s) => $this->normalizeSymbol($s))  // Normalize symbols from DB
            ->toArray();

        // Debugging: Log the existing tickers to ensure we're getting the right ones
        logger()->info('Existing Tickers:', $existingTickers);

        return array_map(function ($row) use ($headers, $existingTickers) {
            $assoc = array_combine($headers, $row);
            $ticker = $this->normalizeSymbol($assoc['Ticker'] ?? $assoc['ticker'] ?? null);

            // Debugging: Log processing of each ticker
            logger()->info('Processing Ticker:', [
                'ticker' => $ticker,
                'existsInDB' => in_array($ticker, $existingTickers)
            ]);

            $assoc['hasLink'] = $ticker && in_array($ticker, $existingTickers, true);
            return $assoc;
        }, $rows);
    }

    /**
     * Get ETF list with profiles and linkable symbol flags
     */
    public function getETFListWithProfile(): array
    {
        $list = $this->getListingStatus();

        // Normalize all symbols in the database
        $existingTickers = MdSymbol::pluck('symbol')
            ->map(fn($s) => $this->normalizeSymbol($s))  // Normalize symbols
            ->toArray();

        // Debugging: Check the existing tickers loaded from the DB
        logger()->info('Existing Tickers:', $existingTickers);

        $result = [];

        foreach ($list as $etf) {
            $etfSymbol = $this->normalizeSymbol($etf['symbol'] ?? '');
            if (!$etfSymbol) continue;

            $profile = $this->getETFProfile($etfSymbol);

            if (!isset($profile['holdings']) || !is_array($profile['holdings'])) {
                continue;
            }

            $etfHasLink = in_array($etfSymbol, $existingTickers, true);

            foreach ($profile['holdings'] as $holding) {
                $holdingSymbol = $this->normalizeSymbol($holding['symbol'] ?? '');
                if (!$holdingSymbol) continue;

                // Debugging: Log each holding and its comparison to existing tickers
                logger()->info('Checking Holding Symbol:', [
                    'holdingSymbol' => $holdingSymbol,
                    'existsInDB' => in_array($holdingSymbol, $existingTickers)
                ]);

                // Debugging specifically for NVDA
                if ($holdingSymbol === 'NVDA') {
                    logger()->info('NVDA Symbol Check:', [
                        'holdingSymbol' => $holdingSymbol,
                        'existsInDB' => in_array($holdingSymbol, $existingTickers),
                    ]);
                }

                $result[] = [
                    'etf_symbol'          => $etfSymbol,
                    'etf_symbol_has_link' => $etfHasLink,
                    'symbol'              => $holdingSymbol,
                    'symbol_has_link'     => in_array($holdingSymbol, $existingTickers, true),
                    'description'         => $holding['description'] ?? '',
                    'weight'              => $holding['weight'] ?? '',
                    'net_assets'          => $profile['net_assets'] ?? 'N/A',
                    'expense_ratio'       => $profile['net_expense_ratio'] ?? 'N/A',
                    'dividend_yield'      => $profile['dividend_yield'] ?? 'N/A',
                    'sector'              => $holding['sector'] ?? '',
                ];
            }
        }

        return $result;
    }

    /**
     * Fetch ETF listing status (default: active)
     */
    public function getListingStatus(string $state = 'active'): array
    {
        $cacheKey = 'av:listing_status_' . $state;

        return Cache::remember($cacheKey, now()->addDay(), function () use ($state) {
            $resp = Http::get("{$this->base}/query", [
                'function' => 'LISTING_STATUS',
                'apikey' => $this->apiKey
            ]);

            if (!$resp->ok()) return [];

            $rows = array_map('str_getcsv', explode("\n", trim($resp->body())));
            $headers = array_shift($rows);

            $allRecords = $this->processRowsWithLinks($headers, $rows);

            return array_values(array_filter($allRecords, function ($item) use ($state) {
                return (strtoupper($item['assetType'] ?? '') === 'ETF') &&
                    (strtolower($item['status'] ?? '') === strtolower($state));
            }));
        });
    }

    /**
     * Get ETF profile from AlphaVantage
     */
    public function getETFProfile(string $symbol): array
    {
        return $this->request([
            'function' => 'ETF_PROFILE',
            'symbol' => $symbol
        ], 60);
    }

    /**
     * Search symbol using AlphaVantage API
     */
    public function searchSymbol(string $keywords): array
    {
        return $this->request([
            'function' => 'SYMBOL_SEARCH',
            'keywords' => $keywords
        ]);
    }

    /**
     * Get stock quote
     */
    public function getQuote(string $symbol): array
    {
        return $this->request([
            'function' => 'GLOBAL_QUOTE',
            'symbol' => $symbol
        ]);
    }

    /**
     * Get daily adjusted time series
     */
    public function getTimeSeries(string $symbol, string $outputSize = 'compact'): array
    {
        return $this->request([
            'function' => 'TIME_SERIES_DAILY_ADJUSTED',
            'symbol' => $symbol,
            'outputsize' => $outputSize
        ]);
    }
}
