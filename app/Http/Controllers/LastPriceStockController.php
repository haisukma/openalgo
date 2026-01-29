<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class LastPriceStockController extends Controller
{
    private $apiKey;
    private $apiKeyConfigured;

    public function __construct()
    {
        $this->middleware('permission:last-price-stock', ['only' => ['index']]);
        
        // PERBAIKAN: Gunakan config() sesuai dengan config/services.php
        $this->apiKey = config('services.alphavantage.key'); // 'key' bukan 'api_key'
        $this->apiKeyConfigured = !empty($this->apiKey);
        
        // Untuk debugging, tambahkan log
        if (!$this->apiKeyConfigured) {
            Log::warning('ALPHAVANTAGE_API_KEY is not configured');
        }
    }

    public function index(Request $request)
    {
        $rateLimitEncountered = false;

        // Handle API test request
        if ($request->get('test') === 'true') {
            return response()->json([
                'status' => 'success',
                'message' => 'API test endpoint reachable'
            ]);
        }

        $symbolsInput = $request->get('symbols', 'AAPL,TSLA,AMZN,NVDA');
        $symbols = array_slice(array_map('trim', explode(',', $symbolsInput)), 0, 5);

        // Gunakan property yang sudah di-set di constructor
        if (!$this->apiKeyConfigured) {
            return view('last_price_stock.index', [
                'symbols' => $symbols,
                'symbolsInput' => $symbolsInput,
                'results' => [],
                'error' => 'API Key Not Configured! Please set ALPHAVANTAGE_API_KEY in your .env file.',
                'apiKeyConfigured' => false,
            ]);
        }

        $results = [];

        foreach ($symbols as $symbol) {

            if ($rateLimitEncountered) {
                $results[$symbol] = [
                    'price' => null,
                    'latest_trading_day' => null,
                    'chart' => [],
                    'error' => 'Skipped due to API rate limit',
                    'meta' => [
                        'price_api_success' => false,
                        'chart_api_success' => false,
                        'skipped' => true,
                    ],
                ];
                continue;
            }

            $cacheKey = "stock_data_{$symbol}";

            $results[$symbol] = Cache::remember($cacheKey, now()->addMinutes(5), function () use (
                $symbol,
                &$rateLimitEncountered
            ) {
                // Akses property class
                $apiKey = $this->apiKey;

                $data = [
                    'price' => null,
                    'latest_trading_day' => null,
                    'chart' => [],
                    'error' => null,
                    'meta' => [
                        'price_api_success' => false,
                        'chart_api_success' => false,
                        'skipped' => false,
                    ],
                ];

                /** PRICE */
                $priceResponse = Http::get('https://www.alphavantage.co/query', [
                    'function' => 'GLOBAL_QUOTE',
                    'symbol' => $symbol,
                    'apikey' => $apiKey,
                ]);

                $priceJson = $priceResponse->json();

                if (isset($priceJson['Note'])) {
                    $rateLimitEncountered = true;
                    $data['error'] = 'API rate limit reached';
                    $data['meta']['skipped'] = true;
                    return $data;
                }

                if (isset($priceJson['Global Quote']['05. price'])) {
                    $data['price'] = (float) $priceJson['Global Quote']['05. price'];
                    $data['latest_trading_day'] =
                        $priceJson['Global Quote']['07. latest trading day'] ?? null;
                    $data['meta']['price_api_success'] = true;
                }

                /** CHART */
                if (!$rateLimitEncountered) {
                    $chartResponse = Http::get('https://www.alphavantage.co/query', [
                        'function' => 'TIME_SERIES_DAILY',
                        'symbol' => $symbol,
                        'outputsize' => 'compact',
                        'apikey' => $apiKey,
                    ]);

                    $chartJson = $chartResponse->json();

                    if (isset($chartJson['Time Series (Daily)'])) {
                        foreach (array_slice($chartJson['Time Series (Daily)'], 0, 30) as $date => $row) {
                            $data['chart'][] = [
                                'datetime' => $date,
                                'close' => (float) $row['4. close'],
                            ];
                        }

                        $data['chart'] = array_reverse($data['chart']);
                        $data['meta']['chart_api_success'] = true;
                    }
                }

                return $data;
            });
        }

        return view('last_price_stock.index', [
            'symbols' => $symbols,
            'symbolsInput' => $symbolsInput,
            'results' => $results,
            'apiKeyConfigured' => $this->apiKeyConfigured,
            'rateLimitEncountered' => $rateLimitEncountered,
        ]);
    }
}