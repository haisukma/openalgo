<?php

namespace App\Services;

use App\Repositories\Interfaces\DividendYieldCalculatorRepositoryInterface;
use App\Services\Interfaces\DividendYieldCalculatorServiceInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DividendYieldCalculatorService implements DividendYieldCalculatorServiceInterface
{
    protected DividendYieldCalculatorRepositoryInterface $repository;
    protected string $token;
    protected string $baseUrl;
    protected string $alphaVantageKey;
    protected string $alphaVantageBaseUrl;
    protected bool $useAlphaVantage;
    
    protected const CACHE_DURATION = 360; // 6 hours
    protected const PRICE_CACHE_DURATION = 5; // 5 minutes

    public function __construct(DividendYieldCalculatorRepositoryInterface $repository)
    {
        $this->repository = $repository;
        
        // Finnhub Configuration
        $this->token = config('services.finnhub.token');
        $this->baseUrl = config('services.finnhub.base');
        
        // Alpha Vantage Configuration
        $this->alphaVantageKey = config('services.alphavantage.key');
$this->alphaVantageBaseUrl = config('services.alphavantage.base');
$this->useAlphaVantage = !empty($this->alphaVantageKey);
        
        if (empty($this->token) && !$this->useAlphaVantage) {
            throw new \RuntimeException('Tidak ada API token yang dikonfigurasi. Harap atur Finnhub atau Alpha Vantage API token.');
        }
    }

    // ==================== METODE INTEGRASI DARI CompanyDividendApiRepository ====================

    /**
     * NEW: Fetch dividends using Alpha Vantage DIVIDENDS endpoint (Integrated from Repository)
     */
    protected function fetchDividends(string $symbol, ?int $fromYear): array
{
    $response = Http::timeout(10)->get(config('services.alphavantage.base'), [
        'function' => 'DIVIDENDS',
        'symbol'   => $symbol,
        'apikey'   => config('services.alphavantage.key'),
    ]);

    \Log::info('RAW DIVIDEND RESPONSE', [
        'symbol' => $symbol,
        'http_ok' => $response->successful(),
        'status' => $response->status(),
        'body' => $response->body(),
    ]);

    if (!$response->successful()) {
        \Log::error('Alpha Vantage HTTP error', [
            'symbol' => $symbol,
            'status' => $response->status(),
        ]);
        return [];
    }

    $json = $response->json();

    if (!isset($json['data']) || !is_array($json['data'])) {
        \Log::warning('DIVIDENDS response missing data', [
            'symbol' => $symbol,
            'decoded_response' => $json,
        ]);
        return [];
    }

    $rows = [];

    foreach ($json['data'] as $item) {
        $year = (int) substr($item['ex_dividend_date'], 0, 4);

        if ($fromYear !== null && $year < $fromYear) {
            continue;
        }

        $rows[] = [
            'ex_dividend_date' => $item['ex_dividend_date'],
            'amount' => (float) $item['amount'],
            'dividend' => (float) $item['amount'],
        ];
    }

    return $rows;
}

    /**
     * NEW: Get formatted dividend data using direct Alpha Vantage call
     */
    private function getDividendDataDirect(string $symbol): array
{
    try {
        Log::info("Getting dividend data DIRECTLY for: {$symbol}");

        // FIX DI SINI
        $rows = $this->fetchDividends($symbol, date('Y') - 10);

        if (empty($rows)) {
            Log::warning("No dividend data found directly for: {$symbol}");
            return $this->getDefaultDividendData($symbol);
        }

        usort($rows, fn ($a, $b) =>
            strtotime($b['ex_dividend_date']) <=> strtotime($a['ex_dividend_date'])
        );

        $latest = $rows[0];

        $dividendAmount = (float) ($latest['amount'] ?? 0);
        $dividendDate   = $latest['ex_dividend_date'] ?? null;

        $frequency = $this->calculateFrequencyFromRows($rows);

        return [
            'symbol' => $symbol,
            'dividend_amount' => $dividendAmount,
            'currency' => 'USD',
            'frequency' => $frequency,
            'last_dividend_date' => $dividendDate,
            'last_dividend_date_formatted' => $dividendDate
                ? date('d M Y', strtotime($dividendDate))
                : 'N/A',
            'has_dividend' => $dividendAmount > 0,
            'dividend_history_count' => count($rows),
            'dividend_history' => array_slice($rows, 0, 10),
            'success' => true,
            'data_source' => 'Alpha Vantage (DIVIDENDS)',
        ];

    } catch (\Throwable $e) {
        Log::error("Error in getDividendDataDirect for {$symbol}: {$e->getMessage()}");
        return $this->getDefaultDividendData($symbol);
    }
}


    /**
     * Helper: Calculate frequency from rows
     */
    private function calculateFrequencyFromRows(array $rows): int
    {
        if (count($rows) < 2) return 4;
        
        $dates = [];
        foreach ($rows as $row) {
            $date = $row['ex_dividend_date'] ?? null;
            if ($date) {
                $timestamp = strtotime($date);
                if ($timestamp !== false) {
                    $dates[] = $timestamp;
                }
            }
        }
        
        if (count($dates) < 2) return 4;
        
        sort($dates);
        $totalDays = 0;
        $validPairs = 0;
        
        for ($i = 1; $i < count($dates); $i++) {
            $daysBetween = ($dates[$i] - $dates[$i - 1]) / 86400;
            if ($daysBetween > 0) {
                $totalDays += $daysBetween;
                $validPairs++;
            }
        }
        
        if ($validPairs === 0) return 4;
        
        $averageDays = $totalDays / $validPairs;
        
        if ($averageDays <= 35) return 12;
        elseif ($averageDays <= 100) return 4;
        elseif ($averageDays <= 200) return 2;
        else return 1;
    }

    /**
     * NEW: Test direct dividend fetch
     */
    public function testDirectDividendFetch(string $symbol = 'AAPL'): array
    {
        try {
            Log::info("=== TESTING DIRECT DIVIDEND FETCH ===", ['symbol' => $symbol]);
            
            $directData = $this->getDividendDataDirect($symbol);
            $originalData = $this->getDividendData($symbol);
            
            $result = [
                'symbol' => $symbol,
                'direct_fetch' => [
                    'success' => $directData['success'],
                    'dividend_amount' => $directData['dividend_amount'],
                    'has_dividend' => $directData['has_dividend'],
                    'frequency' => $directData['frequency'],
                    'data_source' => $directData['data_source'],
                    'history_count' => $directData['dividend_history_count'],
                ],
                'original_fetch' => [
                    'success' => $originalData['success'],
                    'dividend_amount' => $originalData['dividend_amount'],
                    'has_dividend' => $originalData['has_dividend'],
                    'frequency' => $originalData['frequency'],
                    'data_source' => $originalData['data_source'],
                    'history_count' => $originalData['dividend_history_count'],
                ],
                'comparison' => [
                    'amount_match' => $directData['dividend_amount'] == $originalData['dividend_amount'],
                    'direct_amount' => $directData['dividend_amount'],
                    'original_amount' => $originalData['dividend_amount'],
                ],
                'timestamp' => now()->toDateTimeString(),
            ];
            
            Log::info("Direct fetch test result for {$symbol}", $result);
            
            return $result;
            
        } catch (\Throwable $e) {
            return [
                'error' => $e->getMessage(),
                'symbol' => $symbol,
                'success' => false
            ];
        }
    }

    // ==================== METODE EXISTING YANG DIMODIFIKASI ====================

    /**
     * Get dividend data from Alpha Vantage DIVIDENDS endpoint - MODIFIED to use direct method
     */
    private function getDividendDataFromAlphaVantage(string $symbol): array
    {
        // GUNAKAN DIRECT METHOD YANG BARU
        return $this->getDividendDataDirect($symbol);
    }

    // ==================== METODE EXISTING (TETAP SAMA) ====================

    /**
     * Calculate dividend yield based on provided parameters
     */
    public function calculateDividendYield(float $dividendAmount, int $frequency, float $sharePrice): array
    {
        if ($sharePrice <= 0) {
            throw new \InvalidArgumentException('Share price harus lebih besar dari nol');
        }

        if ($dividendAmount < 0) {
            throw new \InvalidArgumentException('Dividend amount tidak boleh negatif');
        }

        if ($frequency < 0 || $frequency > 12) {
            throw new \InvalidArgumentException('Frequency harus antara 0 dan 12');
        }

        $annualDividend = $dividendAmount * $frequency;
        $dividendYield = ($annualDividend / $sharePrice) * 100;

        return [
            'annual_dividend' => round($annualDividend, 4),
            'annual_dividend_formatted' => number_format($annualDividend, 4),
            'dividend_yield_percent' => round($dividendYield, 4),
            'dividend_yield_percent_formatted' => number_format($dividendYield, 4) . '%',
            'dividend_amount' => $dividendAmount,
            'frequency' => $frequency,
            'share_price' => $sharePrice,
        ];
    }

    /**
     * Calculate dividend yield automatically by fetching data from API
     */
    public function calculateAutoDividendYield(string $symbol): array
    {
        try {
            // Get all necessary data
            $dividendData = $this->getDividendData($symbol); // ← INI SEKARANG PAKAI DIRECT METHOD
            $priceData = $this->getRealtimePrice($symbol);
            
            Log::info("Auto Dividend Yield Calculation for {$symbol}", [
                'dividend_amount' => $dividendData['dividend_amount'],
                'frequency' => $dividendData['frequency'],
                'price' => $priceData['price'],
                'has_dividend' => $dividendData['has_dividend'],
                'data_source' => $dividendData['data_source']
            ]);
            
            if ($priceData['price'] <= 0) {
                throw new \Exception("Harga saham {$symbol} tidak valid: {$priceData['price']}");
            }
            
            // Calculate using the dividend data
            $calculation = $this->calculateDividendYield(
                $dividendData['dividend_amount'],
                $dividendData['frequency'],
                $priceData['price']
            );
            
            return array_merge($calculation, [
                'symbol' => $symbol,
                'currency' => $dividendData['currency'],
                'last_dividend_date' => $dividendData['last_dividend_date'],
                'has_dividend' => $dividendData['has_dividend'],
                'current_price' => $priceData['price'],
                'data_source' => $dividendData['data_source'] ?? 'Alpha Vantage Direct',
                'cache_info' => [
                    'cached' => true,
                    'expires_in' => '6 hours'
                ]
            ]);
            
        } catch (\Throwable $e) {
            Log::error("Failed to calculate auto dividend yield for {$symbol}: " . $e->getMessage());
            
            return [
                'symbol' => $symbol,
                'error' => true,
                'message' => 'Gagal menghitung dividend yield: ' . $e->getMessage(),
                'annual_dividend' => 0,
                'dividend_yield_percent' => 0,
                'has_dividend' => false,
            ];
        }
    }

    /**
     * Get complete stock data for auto-fill feature
     */
    public function getCompleteStockData(string $symbol): array
    {
        try {
            // Get all data
            $priceData = $this->getRealtimePrice($symbol);
            $dividendData = $this->getDividendData($symbol);
            $profileData = $this->getStockProfile($symbol);
            
            // Prepare auto-fill data
            $autoFill = [
                'share_price' => $priceData['price'] ?? 0,
                'dividend_amount' => $dividendData['dividend_amount'] ?? 0,
                'dividend_frequency' => $dividendData['frequency'] ?? 4,
                'has_dividend' => $dividendData['has_dividend'] ?? false,
                'last_dividend_date' => $dividendData['last_dividend_date'] ?? null,
                'last_dividend_date_formatted' => $dividendData['last_dividend_date_formatted'] ?? 'N/A',
                'currency' => $dividendData['currency'] ?? 'USD',
            ];
            
            $response = [
                'success' => true,
                'symbol' => $symbol,
                'company_name' => $profileData['name'] ?? $symbol,
                'currency' => $profileData['currency'] ?? 'USD',
                'price_data' => $priceData,
                'dividend_data' => $dividendData,
                'profile_data' => $profileData,
                'auto_fill' => $autoFill,
                'timestamp' => now()->toDateTimeString(),
            ];
            
            // If we have both price and dividend data, add auto-calculation
            if ($priceData['price'] > 0 && $dividendData['has_dividend']) {
                $calculation = $this->calculateDividendYield(
                    $dividendData['dividend_amount'],
                    $dividendData['frequency'],
                    $priceData['price']
                );
                
                $response['auto_calculation'] = [
                    'annual_dividend' => $calculation['annual_dividend'],
                    'dividend_yield_percent' => $calculation['dividend_yield_percent'],
                    'formatted_yield' => $calculation['dividend_yield_percent_formatted'],
                ];
            }
            
            Log::info("Complete Stock Data for {$symbol}", [
                'dividend_amount' => $autoFill['dividend_amount'],
                'has_dividend' => $autoFill['has_dividend'],
                'price' => $autoFill['share_price'],
                'data_source' => $dividendData['data_source'] ?? 'Unknown'
            ]);
            
            return $response;
            
        } catch (\Throwable $e) {
            Log::error("Failed to get complete stock data for {$symbol}: " . $e->getMessage());
            
            return [
                'success' => false,
                'error' => 'Gagal mengambil data saham: ' . $e->getMessage(),
                'symbol' => $symbol,
                'auto_fill' => [
                    'share_price' => 0,
                    'dividend_amount' => 0,
                    'dividend_frequency' => 4,
                    'has_dividend' => false,
                    'currency' => 'USD',
                ]
            ];
        }
    }

    /**
     * Get real-time stock price with Alpha Vantage fallback
     */
    public function getRealtimePrice(string $symbol): array
    {
        $cacheKey = "stock_price_{$symbol}";
        
        return Cache::remember($cacheKey, now()->addMinutes(self::PRICE_CACHE_DURATION), function () use ($symbol) {
            // Try Alpha Vantage first if available
            if ($this->useAlphaVantage) {
                $alphaVantagePrice = $this->getPriceFromAlphaVantage($symbol);
                if ($alphaVantagePrice['success'] && $alphaVantagePrice['price'] > 0) {
                    return $alphaVantagePrice;
                }
            }
            
            // Fallback to Finnhub
            return $this->getPriceFromFinnhub($symbol);
        });
    }

    /**
     * Get price from Alpha Vantage
     */
    private function getPriceFromAlphaVantage(string $symbol): array
    {
        try {
            $url = "{$this->alphaVantageBaseUrl}?function=GLOBAL_QUOTE&symbol={$symbol}&apikey={$this->alphaVantageKey}";
            $response = Http::timeout(15)->retry(3, 100)->get($url);

            if (!$response->successful()) {
                Log::warning("Alpha Vantage: Failed to fetch price for {$symbol}: Status " . $response->status());
                return $this->getDefaultPriceData($symbol);
            }

            $data = $response->json();

            // Check for API errors
            if (isset($data['Error Message'])) {
                Log::warning("Alpha Vantage API error for {$symbol}: " . $data['Error Message']);
                return $this->getDefaultPriceData($symbol);
            }

            if (isset($data['Information'])) {
                Log::warning("Alpha Vantage rate limit for {$symbol}: " . $data['Information']);
                return $this->getDefaultPriceData($symbol);
            }

            if (empty($data['Global Quote'])) {
                Log::warning("Alpha Vantage: No price data for {$symbol}");
                return $this->getDefaultPriceData($symbol);
            }

            $quote = $data['Global Quote'];
            $price = (float) ($quote['05. price'] ?? 0);

            return [
                'price' => $price,
                'open' => $quote['02. open'] ?? null,
                'high' => $quote['03. high'] ?? null,
                'low' => $quote['04. low'] ?? null,
                'previous_close' => $quote['08. previous close'] ?? null,
                'volume' => $quote['06. volume'] ?? null,
                'change' => $quote['09. change'] ?? null,
                'change_percent' => $quote['10. change percent'] ?? null,
                'timestamp' => time(),
                'symbol' => $symbol,
                'success' => $price > 0,
                'data_source' => 'Alpha Vantage',
            ];
            
        } catch (\Throwable $e) {
            Log::error("Alpha Vantage price error for {$symbol}: " . $e->getMessage());
            return $this->getDefaultPriceData($symbol);
        }
    }

    /**
     * Get price from Finnhub
     */
    private function getPriceFromFinnhub(string $symbol): array
    {
        try {
            if (empty($this->token)) {
                return $this->getDefaultPriceData($symbol);
            }

            $url = "{$this->baseUrl}/quote?symbol={$symbol}&token={$this->token}";
            $response = Http::timeout(15)->retry(3, 100)->get($url);

            if (!$response->successful()) {
                Log::warning("Finnhub: Failed to fetch price for {$symbol}: Status " . $response->status());
                return $this->getDefaultPriceData($symbol);
            }

            $data = $response->json();

            if (empty($data) || !isset($data['c'])) {
                Log::warning("Invalid price data from Finnhub for {$symbol}", ['data' => $data]);
                return $this->getDefaultPriceData($symbol);
            }

            $price = (float) $data['c'];

            return [
                'price' => $price,
                'open' => $data['o'] ?? null,
                'high' => $data['h'] ?? null,
                'low' => $data['l'] ?? null,
                'previous_close' => $data['pc'] ?? null,
                'timestamp' => time(),
                'symbol' => $symbol,
                'success' => $price > 0,
                'data_source' => 'Finnhub',
            ];
            
        } catch (\Throwable $e) {
            Log::error("Finnhub price error for {$symbol}: " . $e->getMessage());
            return $this->getDefaultPriceData($symbol);
        }
    }

    /**
     * Get dividend data - FIXED: Use direct Alpha Vantage method
     */
    public function getDividendData(string $symbol): array
    {
        $cacheKey = "dividend_data_{$symbol}";
        
        return Cache::remember($cacheKey, now()->addMinutes(self::CACHE_DURATION), function () use ($symbol) {
            // Try Alpha Vantage first if available
            if ($this->useAlphaVantage) {
                $alphaVantageData = $this->getDividendDataFromAlphaVantage($symbol);
                if ($alphaVantageData['success']) {
                    Log::info("Alpha Vantage dividend data for {$symbol}", [
                        'amount' => $alphaVantageData['dividend_amount'],
                        'has_dividend' => $alphaVantageData['has_dividend'],
                        'data_source' => $alphaVantageData['data_source']
                    ]);
                    return $alphaVantageData;
                }
            }
            
            // Fallback to Finnhub
            return $this->getDividendDataFromFinnhub($symbol);
        });
    }

    /**
     * Get dividend data from Finnhub API
     */
    private function getDividendDataFromFinnhub(string $symbol): array
    {
        try {
            if (empty($this->token)) {
                return $this->getDefaultDividendData($symbol);
            }

            $url = "{$this->baseUrl}/stock/dividend2?symbol={$symbol}&token={$this->token}";
            $response = Http::timeout(20)->retry(2, 200)->get($url);

            if (!$response->successful()) {
                Log::warning("Finnhub: Failed to fetch dividend data for {$symbol}: Status " . $response->status());
                return $this->getDefaultDividendData($symbol);
            }

            $data = $response->json();

            if (empty($data) || !isset($data['data'])) {
                Log::warning("Finnhub: Invalid dividend data for {$symbol}", ['data' => $data]);
                return $this->getDefaultDividendData($symbol);
            }

            return $this->createDividendDataFromHistory($data['data'], $symbol, 'Finnhub');
            
        } catch (\Throwable $e) {
            Log::error("Finnhub dividend error for {$symbol}: " . $e->getMessage());
            return $this->getDefaultDividendData($symbol);
        }
    }

    /**
     * Create dividend data from history array (for Finnhub compatibility)
     */
    private function createDividendDataFromHistory(array $dividendHistory, string $symbol, string $dataSource): array
    {
        if (empty($dividendHistory)) {
            return $this->getDefaultDividendData($symbol);
        }

        // Sort by date (newest first)
        usort($dividendHistory, function ($a, $b) {
            $dateA = strtotime($a['payDate'] ?? $a['exDate'] ?? $a['date'] ?? '1970-01-01');
            $dateB = strtotime($b['payDate'] ?? $b['exDate'] ?? $b['date'] ?? '1970-01-01');
            return $dateB - $dateA;
        });

        $latestDividend = $dividendHistory[0];
        $dividendAmount = (float) ($latestDividend['amount'] ?? 0);
        $currency = $latestDividend['currency'] ?? 'USD';
        
        // Calculate frequency based on historical data
        $frequency = $this->calculateDividendFrequency($dividendHistory);
        
        // Get last dividend date
        $lastDate = $latestDividend['payDate'] ?? $latestDividend['exDate'] ?? $latestDividend['date'] ?? null;
        
        return [
            'symbol' => $symbol,
            'dividend_amount' => $dividendAmount,
            'currency' => $currency,
            'frequency' => $frequency,
            'last_dividend_date' => $lastDate,
            'last_dividend_date_formatted' => $lastDate ? date('d M Y', strtotime($lastDate)) : 'N/A',
            'has_dividend' => $dividendAmount > 0,
            'dividend_history_count' => count($dividendHistory),
            'dividend_history' => array_slice($dividendHistory, 0, 10),
            'success' => true,
            'data_source' => $dataSource,
        ];
    }

    /**
     * Calculate dividend frequency from historical data
     */
    private function calculateDividendFrequency(array $dividendHistory): int
    {
        if (count($dividendHistory) < 2) {
            return 4; // Default to quarterly
        }

        // Extract valid dates
        $dates = [];
        foreach ($dividendHistory as $dividend) {
            $date = $dividend['payDate'] ?? $dividend['exDate'] ?? $dividend['date'] ?? null;
            if ($date) {
                $timestamp = strtotime($date);
                if ($timestamp !== false) {
                    $dates[] = $timestamp;
                }
            }
        }

        if (count($dates) < 2) {
            return 4; // Default to quarterly
        }

        // Sort dates
        sort($dates);
        
        // Calculate average days between payments
        $totalDays = 0;
        $validPairs = 0;
        
        for ($i = 1; $i < count($dates); $i++) {
            $daysBetween = ($dates[$i] - $dates[$i - 1]) / 86400;
            if ($daysBetween > 0) {
                $totalDays += $daysBetween;
                $validPairs++;
            }
        }

        if ($validPairs === 0) {
            return 4; // Default to quarterly
        }

        $averageDays = $totalDays / $validPairs;

        // Determine frequency based on average days
        if ($averageDays <= 35) {
            return 12; // Monthly (~30 days)
        } elseif ($averageDays <= 100) {
            return 4; // Quarterly (~90 days)
        } elseif ($averageDays <= 200) {
            return 2; // Semi-annual (~180 days)
        } else {
            return 1; // Annual (~365 days)
        }
    }

    /**
     * Search for stock symbols
     */
    public function searchSymbols(string $query): array
    {
        try {
            $results = $this->repository->searchSymbols($query);
            
            return [
                'success' => true,
                'query' => $query,
                'count' => $results->count(),
                'results' => $results->map(fn($item) => [
                    'symbol' => $item->symbol,
                    'name' => $item->name,
                    'full_name' => $item->symbol . ' - ' . $item->name,
                ])->toArray(),
            ];
            
        } catch (\Throwable $e) {
            Log::error("Error searching symbols for query '{$query}': " . $e->getMessage());
            
            return [
                'success' => false,
                'query' => $query,
                'count' => 0,
                'results' => [],
                'error' => 'Gagal melakukan pencarian simbol',
            ];
        }
    }

    /**
     * Get stock profile information
     */
    public function getStockProfile(string $symbol): array
    {
        $cacheKey = "stock_profile_{$symbol}";
        
        return Cache::remember($cacheKey, now()->addHours(24), function () use ($symbol) {
            try {
                // Try Alpha Vantage first
                if ($this->useAlphaVantage) {
                    $alphaProfile = $this->getStockProfileFromAlphaVantage($symbol);
                    if ($alphaProfile['success']) {
                        return $alphaProfile;
                    }
                }
                
                // Fallback to Finnhub
                if (empty($this->token)) {
                    return $this->getDefaultProfileData($symbol);
                }
                
                $url = "{$this->baseUrl}/stock/profile2?symbol={$symbol}&token={$this->token}";
                $response = Http::timeout(15)->get($url);

                if (!$response->successful()) {
                    return $this->getDefaultProfileData($symbol);
                }

                $data = $response->json();
                
                return [
                    'success' => true,
                    'symbol' => $symbol,
                    'name' => $data['name'] ?? null,
                    'exchange' => $data['exchange'] ?? null,
                    'industry' => $data['finnhubIndustry'] ?? null,
                    'market_cap' => $data['marketCapitalization'] ?? null,
                    'share_outstanding' => $data['shareOutstanding'] ?? null,
                    'web_url' => $data['weburl'] ?? null,
                    'logo' => $data['logo'] ?? null,
                    'country' => $data['country'] ?? null,
                    'currency' => $data['currency'] ?? 'USD',
                    'data_source' => 'Finnhub',
                ];
                
            } catch (\Throwable $e) {
                Log::error("Error fetching stock profile for {$symbol}: " . $e->getMessage());
                return $this->getDefaultProfileData($symbol);
            }
        });
    }

    /**
     * Get stock profile from Alpha Vantage
     */
    private function getStockProfileFromAlphaVantage(string $symbol): array
    {
        try {
            $url = "{$this->alphaVantageBaseUrl}?function=OVERVIEW&symbol={$symbol}&apikey={$this->alphaVantageKey}";
            $response = Http::timeout(15)->get($url);

            if (!$response->successful()) {
                return $this->getDefaultProfileData($symbol);
            }

            $data = $response->json();

            if (isset($data['Error Message']) || isset($data['Information']) || empty($data)) {
                return $this->getDefaultProfileData($symbol);
            }

            return [
                'success' => true,
                'symbol' => $symbol,
                'name' => $data['Name'] ?? null,
                'exchange' => $data['Exchange'] ?? null,
                'industry' => $data['Industry'] ?? null,
                'sector' => $data['Sector'] ?? null,
                'market_cap' => isset($data['MarketCapitalization']) ? (float) $data['MarketCapitalization'] : null,
                'share_outstanding' => isset($data['SharesOutstanding']) ? (float) $data['SharesOutstanding'] : null,
                'description' => $data['Description'] ?? null,
                'country' => $data['Country'] ?? null,
                'currency' => $data['Currency'] ?? 'USD',
                'dividend_yield' => isset($data['DividendYield']) ? (float) $data['DividendYield'] * 100 : null,
                'dividend_per_share' => isset($data['DividendPerShare']) ? (float) $data['DividendPerShare'] : null,
                'ex_dividend_date' => $data['ExDividendDate'] ?? null,
                'dividend_date' => $data['DividendDate'] ?? null,
                'data_source' => 'Alpha Vantage',
            ];
            
        } catch (\Throwable $e) {
            Log::error("Alpha Vantage profile error for {$symbol}: " . $e->getMessage());
            return $this->getDefaultProfileData($symbol);
        }
    }

    /**
     * Get comprehensive stock analysis - IMPLEMENTASI YANG LENGKAP
     */
    public function getStockAnalysis(string $symbol): array
    {
        try {
            $priceData = $this->getRealtimePrice($symbol);
            $dividendData = $this->getDividendData($symbol);
            $profileData = $this->getStockProfile($symbol);
            
            $analysis = [
                'symbol' => $symbol,
                'timestamp' => now()->toDateTimeString(),
                'price_data' => $priceData,
                'dividend_data' => $dividendData,
                'profile_data' => $profileData,
                'analysis' => [],
            ];
            
            // Add calculated metrics
            if ($priceData['success'] && $priceData['price'] > 0) {
                // Basic price analysis
                $analysis['analysis']['price_analysis'] = [
                    'current_price' => $priceData['price'],
                    'price_change' => $priceData['change'] ?? null,
                    'price_change_percent' => $priceData['change_percent'] ?? null,
                ];
                
                // Dividend analysis
                if ($dividendData['has_dividend']) {
                    $calculation = $this->calculateDividendYield(
                        $dividendData['dividend_amount'],
                        $dividendData['frequency'],
                        $priceData['price']
                    );
                    
                    $analysis['analysis']['dividend_analysis'] = [
                        'annual_dividend' => $calculation['annual_dividend'],
                        'dividend_yield' => $calculation['dividend_yield_percent'],
                        'formatted_yield' => $calculation['dividend_yield_percent_formatted'],
                        'dividend_amount' => $dividendData['dividend_amount'],
                        'frequency' => $dividendData['frequency'],
                        'last_dividend_date' => $dividendData['last_dividend_date_formatted'],
                    ];
                }
            }
            
            return $analysis;
            
        } catch (\Throwable $e) {
            Log::error("Error performing stock analysis for {$symbol}: " . $e->getMessage());
            
            return [
                'symbol' => $symbol,
                'error' => true,
                'message' => 'Gagal melakukan analisis saham: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Alias method for getStockAnalysis to match interface requirement
     */
    public function getStockAnal(string $symbol): array
    {
        return $this->getStockAnalysis($symbol);
    }

    /**
     * Get comprehensive stock analysis (full version)
     */
    public function getStockAnalysisFull(string $symbol): array
    {
        return $this->getStockAnalysis($symbol);
    }

    /**
     * Quick calculation with auto-fill
     */
    public function quickCalculate(string $symbol): array
    {
        try {
            $stockData = $this->getCompleteStockData($symbol);
            
            if (!$stockData['success']) {
                throw new \Exception($stockData['error'] ?? 'Gagal mengambil data');
            }
            
            $autoFill = $stockData['auto_fill'];
            
            // If no dividend data
            if (!$autoFill['has_dividend'] || $autoFill['dividend_amount'] <= 0) {
                return [
                    'success' => false,
                    'warning' => true,
                    'message' => 'Saham ' . $symbol . ' tidak membagikan dividen atau data tidak tersedia',
                    'symbol' => $symbol,
                    'has_dividend' => false,
                    'share_price' => $autoFill['share_price'],
                    'company_name' => $stockData['company_name'],
                ];
            }
            
            // Calculate
            $result = $this->calculateDividendYield(
                $autoFill['dividend_amount'],
                $autoFill['dividend_frequency'],
                $autoFill['share_price']
            );
            
            return array_merge($result, [
                'success' => true,
                'symbol' => $symbol,
                'method' => 'auto',
                'has_dividend' => true,
                'last_dividend_date' => $autoFill['last_dividend_date_formatted'],
                'company_name' => $stockData['company_name'],
                'currency' => $autoFill['currency'],
                'auto_filled' => true,
                'data_source' => $stockData['dividend_data']['data_source'] ?? 'API',
            ]);
            
        } catch (\Throwable $e) {
            Log::error("Quick calculate error for {$symbol}: " . $e->getMessage());
            
            return [
                'success' => false,
                'error' => 'Gagal menghitung secara otomatis: ' . $e->getMessage(),
                'symbol' => $symbol,
            ];
        }
    }

    /**
     * Clear cache for specific symbol
     */
    public function clearCache(string $symbol): bool
    {
        try {
            Cache::forget("stock_price_{$symbol}");
            Cache::forget("dividend_data_{$symbol}");
            Cache::forget("stock_profile_{$symbol}");
            
            Log::info("Cache cleared for symbol: {$symbol}");
            return true;
            
        } catch (\Throwable $e) {
            Log::error("Error clearing cache for {$symbol}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Test API connectivity
     */
    public function testApiConnection(): array
    {
        $testSymbol = 'AAPL';
        
        try {
            // Test Alpha Vantage if configured
            if ($this->useAlphaVantage) {
                Log::info("Testing Alpha Vantage connection for symbol: {$testSymbol}");
                
                // Test DIVIDENDS endpoint
                $url = "{$this->alphaVantageBaseUrl}?function=DIVIDENDS&symbol={$testSymbol}&apikey={$this->alphaVantageKey}";
                $response = Http::timeout(10)->get($url);
                
                $alphaData = $response->json();
                
                $hasDividendData = isset($alphaData['data']) && !empty($alphaData['data']);
                $dividendAmount = $hasDividendData ? $alphaData['data'][0]['amount'] ?? 'N/A' : 'N/A';
                
                return [
                    'success' => $response->successful(),
                    'status_code' => $response->status(),
                    'api_token_set' => true,
                    'endpoint_tested' => 'DIVIDENDS',
                    'has_dividend_data' => $hasDividendData,
                    'latest_dividend_amount' => $dividendAmount,
                    'data_count' => $hasDividendData ? count($alphaData['data']) : 0,
                    'message' => $response->successful() 
                        ? 'Alpha Vantage API connection successful' 
                        : 'Alpha Vantage API connection failed',
                ];
            }
            
            // Test Finnhub if configured
            if (!empty($this->token)) {
                $url = "{$this->baseUrl}/quote?symbol={$testSymbol}&token={$this->token}";
                $response = Http::timeout(10)->get($url);
                
                return [
                    'success' => $response->successful(),
                    'status_code' => $response->status(),
                    'api_token_set' => !empty($this->token),
                    'base_url' => $this->baseUrl,
                    'message' => $response->successful() 
                        ? 'Finnhub API connection successful' 
                        : 'Finnhub API connection failed',
                ];
            }
            
            return [
                'success' => false,
                'message' => 'No API tokens configured',
            ];
            
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'API connection error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Debug Alpha Vantage response
     */
    public function debugAlphaVantageDividendResponse(string $symbol): array
    {
        try {
            $url = "{$this->alphaVantageBaseUrl}?function=DIVIDENDS&symbol={$symbol}&apikey={$this->alphaVantageKey}";
            $response = Http::timeout(30)->get($url);
            
            if (!$response->successful()) {
                return [
                    'success' => false,
                    'status' => $response->status(),
                    'error' => 'HTTP request failed',
                ];
            }
            
            $data = $response->json();
            
            $hasData = isset($data['data']) && !empty($data['data']);
            $latestDividend = $hasData ? $data['data'][0] : null;
            
            return [
                'success' => true,
                'status' => $response->status(),
                'has_data' => $hasData,
                'data_count' => $hasData ? count($data['data']) : 0,
                'latest_dividend' => $latestDividend,
                'sample_data' => $hasData ? array_slice($data['data'], 0, 3) : [],
                'response_keys' => array_keys($data),
            ];
            
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Helper method: Get default price data
     */
    private function getDefaultPriceData(string $symbol = null): array
    {
        return [
            'price' => 0,
            'open' => null,
            'high' => null,
            'low' => null,
            'previous_close' => null,
            'timestamp' => time(),
            'symbol' => $symbol,
            'success' => false,
            'error' => 'Tidak dapat mengambil data harga',
        ];
    }

    /**
     * Helper method: Get default dividend data
     */
    private function getDefaultDividendData(string $symbol): array
{
    return [
        'symbol' => $symbol,
        'dividend_amount' => 0.0,
        'currency' => 'USD',
        'frequency' => 0,
        'last_dividend_date' => null,
        'last_dividend_date_formatted' => 'N/A',
        'has_dividend' => false,
        'dividend_history_count' => 0,
        'dividend_history' => [],
        'success' => false, // 🔥 INI WAJIB
        'data_source' => 'No Dividend Data',
    ];
}
    /**
     * Helper method: Get default profile data
     */
    private function getDefaultProfileData(string $symbol): array
    {
        return [
            'success' => false,
            'symbol' => $symbol,
            'name' => $symbol,
            'exchange' => null,
            'industry' => null,
            'market_cap' => null,
            'share_outstanding' => null,
            'web_url' => null,
            'logo' => null,
            'country' => null,
            'currency' => 'USD',
            'data_source' => 'None',
        ];
    }

    /**
     * Get enhanced dividend data with more details
     */
    public function getEnhancedDividendData(string $symbol): array
    {
        try {
            $dividendData = $this->getDividendData($symbol);
            
            if (!$dividendData['success'] || !$dividendData['has_dividend']) {
                return $dividendData;
            }
            
            // Add additional calculations
            $dividendHistory = $dividendData['dividend_history'];
            
            // Calculate dividend growth if we have enough history
            if (count($dividendHistory) >= 5) {
                $oldestDividends = array_slice($dividendHistory, -5); // Last 5
                $newestDividends = array_slice($dividendHistory, 0, 5); // First 5
                
                $oldAverage = array_sum(array_column($oldestDividends, 'amount')) / count($oldestDividends);
                $newAverage = array_sum(array_column($newestDividends, 'amount')) / count($newestDividends);
                
                if ($oldAverage > 0) {
                    $growthRate = (($newAverage - $oldAverage) / $oldAverage) * 100;
                    $dividendData['dividend_growth_rate'] = round($growthRate, 2);
                }
            }
            
            return $dividendData;
            
        } catch (\Throwable $e) {
            Log::error("Error getting enhanced dividend data for {$symbol}: " . $e->getMessage());
            return $dividendData ?? $this->getDefaultDividendData($symbol);
        }
    }

    /**
     * Validate stock symbol
     */
    public function validateSymbol(string $symbol): array
    {
        try {
            // Try to get price data as validation
            $priceData = $this->getRealtimePrice($symbol);
            
            return [
                'valid' => $priceData['success'] && $priceData['price'] > 0,
                'symbol' => $symbol,
                'price_available' => $priceData['success'],
                'price' => $priceData['price'],
                'data_source' => $priceData['data_source'] ?? 'Unknown',
            ];
            
        } catch (\Throwable $e) {
            return [
                'valid' => false,
                'symbol' => $symbol,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get multiple stock data at once
     */
    public function getMultipleStockData(array $symbols): array
    {
        $results = [];
        
        foreach ($symbols as $symbol) {
            $results[$symbol] = $this->getCompleteStockData($symbol);
        }
        
        return [
            'success' => true,
            'count' => count($symbols),
            'results' => $results,
            'timestamp' => now()->toDateTimeString(),
        ];
    }

    /**
     * NEW: Get raw dividend data from Alpha Vantage (for debugging)
     */
    public function getRawDividendData(string $symbol, ?int $fromYear = null): array
    {
        try {
            $rows = $this->fetchDividends($symbol, $fromYear);
            
            $years = array_map(
                fn ($r) => (int) substr($r['ex_dividend_date'], 0, 4),
                $rows
            );
            
            sort($years);
            $first  = $years[0] ?? null;
            $last   = end($years) ?: null;
            $growth = $first && $last ? max(0, $last - $first) : 0;
            
            return [
                'status' => true,
                'code' => 200,
                'message' => 'OK',
                'data' => $rows,
                'meta' => [
                    'from_year' => $fromYear,
                    'first_year' => $first,
                    'last_year' => $last,
                    'dividend_growth_years' => $growth,
                    'total_dividends' => count($rows),
                ],
            ];
            
        } catch (\Throwable $e) {
            return [
                'status' => false,
                'code' => 500,
                'message' => 'Error: ' . $e->getMessage(),
                'data' => [],
            ];
        }
    }
}