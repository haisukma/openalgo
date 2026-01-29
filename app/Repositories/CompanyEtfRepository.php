<?php

namespace App\Repositories;

use App\Repositories\Interfaces\CompanyEtfRepositoryInterface;
use App\Repositories\Interfaces\ETFScreenRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use App\Models\MdSymbol;

class CompanyEtfRepository implements CompanyEtfRepositoryInterface, ETFScreenRepositoryInterface
{
    private string $baseUrl;
    private string $apiKey;
    private int $ttlSeconds;

    public function __construct()
    {
        // Gunakan config dari services.php yang sudah benar
        $this->baseUrl    = config('services.alphavantage.base', 'https://www.alphavantage.co/query');
        $this->apiKey     = config('services.alphavantage.key', env('ALPHAVANTAGE_API_KEY'));
        $this->ttlSeconds = (int) config('services.alphavantage.cache_ttl', 600);
        
        \Log::info('CompanyEtfRepository initialized', [
            'baseUrl' => $this->baseUrl,
            'apiKey' => substr($this->apiKey, 0, 8) . '...', // Log partial key for security
            'ttl' => $this->ttlSeconds
        ]);
    }

    /**
     * ✅ METHOD UNTUK ETF SCREENING - get flattened data for datatable
     */
    public function getETFListWithProfile(): array
    {
        \Log::info('getETFListWithProfile called');
        
        $etfSymbols = ['VOO', 'SPY', 'QQQ', 'IVV', 'VTI']; // Fixed list of ETFs to track
        $existingTickers = MdSymbol::pluck('symbol')->toArray();
        $result = [];

        foreach ($etfSymbols as $symbol) {
            try {
                \Log::info("Processing ETF: {$symbol}");
                list($profile, $holdings) = $this->fetchProfileAndHoldings($symbol);
                
                if ($profile && $holdings) {
                    \Log::info("Found {$symbol} with " . count($holdings) . " holdings");
                    
                    foreach ($holdings as $holding) {
                        $result[] = [
                            'etf_symbol'          => $symbol,
                            'etf_symbol_has_link' => in_array($symbol, $existingTickers),
                            'symbol'              => $holding['symbol'] ?? '',
                            'symbol_has_link'     => in_array($holding['symbol'] ?? '', $existingTickers),
                            'description'         => $holding['description'] ?? 'N/A',
                            'weight'              => $holding['weight'] ?? 0,
                            'net_assets'          => $profile['net_assets'] ?? 'N/A',
                            'expense_ratio'       => $profile['net_expense_ratio'] ?? 'N/A',
                            'dividend_yield'      => $profile['dividend_yield'] ?? 'N/A',
                            'sector'              => 'N/A' // CompanyEtfRepository doesn't have sector per holding
                        ];
                    }
                } else {
                    \Log::warning("No profile or holdings for ETF: {$symbol}");
                }
            } catch (\Exception $e) {
                \Log::error("Error processing ETF {$symbol}: " . $e->getMessage());
                continue;
            }
        }

        \Log::info('getETFListWithProfile returning: ' . count($result) . ' records');
        return $result;
    }

    /**
     * ✅ ETF SCREENING INTERFACE METHODS
     */
    public function getListingStatus(string $state = 'active'): array
    {
        // Simple implementation - return our tracked ETFs
        return [
            ['symbol' => 'VOO', 'assetType' => 'ETF', 'status' => 'active'],
            ['symbol' => 'SPY', 'assetType' => 'ETF', 'status' => 'active'],
            ['symbol' => 'QQQ', 'assetType' => 'ETF', 'status' => 'active'],
            ['symbol' => 'IVV', 'assetType' => 'ETF', 'status' => 'active'],
            ['symbol' => 'VTI', 'assetType' => 'ETF', 'status' => 'active'],
        ];
    }

    public function getETFProfile(string $symbol): array
    {
        list($profile, $holdings) = $this->fetchProfileAndHoldings($symbol);
        return array_merge($profile ?? [], ['holdings' => $holdings ?? []]);
    }

    public function searchSymbol(string $keywords): array
    {
        // Simple search implementation
        $allData = $this->getETFListWithProfile();
        return array_filter($allData, function($item) use ($keywords) {
            return stripos($item['symbol'], $keywords) !== false || 
                   stripos($item['description'], $keywords) !== false;
        });
    }

    public function getQuote(string $symbol): array
    {
        // You can implement this later
        return ['symbol' => $symbol, 'price' => 'N/A'];
    }

    public function getTimeSeries(string $symbol, string $outputSize = 'compact'): array
    {
        // You can implement this later  
        return ['symbol' => $symbol, 'data' => []];
    }

    public function processRowsWithLinks(array $headers, array $rows): array
    {
        // Simple implementation
        $existingTickers = MdSymbol::pluck('symbol')->toArray();
        
        return array_map(function ($row) use ($headers, $existingTickers) {
            $assoc = array_combine($headers, $row);
            $ticker = $assoc['symbol'] ?? $assoc['Ticker'] ?? null;
            $assoc['hasLink'] = $ticker && in_array($ticker, $existingTickers);
            return $assoc;
        }, $rows);
    }

    /**
     * ✅ ORIGINAL CompanyEtfRepositoryInterface METHODS
     */
    public function fetchProfileAndHoldings(string $symbol): array
    {
        $cacheKey = "alpha_etf_profile_with_holdings_{$symbol}";

        return Cache::remember($cacheKey, now()->addSeconds($this->ttlSeconds), function () use ($symbol) {
            \Log::info("Fetching ETF profile for: {$symbol}");
            $json = $this->request('ETF_PROFILE', ['symbol' => $symbol]);

            $profile  = $this->normalizeProfile($json);
            $holdings = $this->normalizeHoldings($json['holdings'] ?? null);

            \Log::info("Fetched {$symbol} - Profile: " . ($profile ? 'Yes' : 'No') . ", Holdings: " . count($holdings ?? []));
            
            return [$profile, $holdings];
        });
    }

    private function request(string $function, array $params): array
    {
        $resp = Http::timeout(15)->get($this->baseUrl, array_merge($params, [
            'function' => $function,
            'apikey'   => $this->apiKey,
        ]));

        if (!$resp->ok()) {
            \Log::error("HTTP request failed for {$function}: " . $resp->status());
            return [];
        }

        $json = $resp->json();
        if (!is_array($json)) {
            \Log::error("Invalid JSON response for {$function}");
            return [];
        }

        // Rate limit / info / error guard
        if (isset($json['Note'])) {
            \Log::warning("AlphaVantage rate limit: {$json['Note']}");
            return [];
        }
        
        if (isset($json['Information'])) {
            \Log::warning("AlphaVantage information: {$json['Information']}");
            return [];
        }
        
        if (isset($json['Error Message'])) {
            \Log::error("AlphaVantage error: {$json['Error Message']}");
            return [];
        }

        return $json;
    }

    private function normalizeProfile(?array $raw): ?array
    {
        if (empty($raw)) return null;

        return [
            'net_assets'         => $raw['net_assets']          ?? null,
            'net_expense_ratio'  => $raw['net_expense_ratio']   ?? null,
            'portfolio_turnover' => $raw['portfolio_turnover']  ?? null,
            'dividend_yield'     => $raw['dividend_yield']      ?? null,
            'inception_date'     => $raw['inception_date']      ?? null,
            'leveraged'          => $raw['leveraged']           ?? null,
            'sectors'            => array_map(function ($s) {
                $w = $s['weight'] ?? null;
                if (is_string($w)) $w = (float) $w;
                return [
                    'sector' => $s['sector'] ?? null,
                    'weight' => is_numeric($w) ? (float) $w : null,
                ];
            }, $raw['sectors'] ?? []),
        ];
    }

    private function normalizeHoldings(?array $raw): ?array
    {
        if (empty($raw)) return null;

        $items = array_map(function ($h) {
            $w = $h['weight'] ?? $h['weight_percentage'] ?? null;
            if (is_string($w)) {
                $w = (float) str_replace('%', '', $w);
            }
            if (is_numeric($w)) {
                $w = ((float)$w > 1.0) ? ((float)$w) / 100.0 : (float)$w;
            } else {
                $w = null;
            }

            return [
                'symbol'      => $h['symbol'] ?? $h['ticker'] ?? null,
                'description' => $h['description'] ?? $h['name'] ?? null,
                'weight'      => $w,
            ];
        }, $raw);

        // Remove completely empty entries
        $items = array_values(array_filter($items, fn($x) => $x['symbol'] || $x['description'] || $x['weight'] !== null));

        // Sort desc by weight (null to bottom)
        usort($items, function ($a, $b) {
            $aw = $a['weight'] ?? -1;
            $bw = $b['weight'] ?? -1;
            return $bw <=> $aw;
        });

        return $items ?: null;
    }
}