<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\DividendYieldCalculatorServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class DividendYieldCalculatorController extends Controller
{
    protected DividendYieldCalculatorServiceInterface $service;

    public function __construct(DividendYieldCalculatorServiceInterface $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        return view('dividendyieldcalculator.index');
    }

    /**
     * Calculate dividend yield with manual input
     */
    public function calculate(Request $request)
    {
        $validated = $request->validate([
            'symbol'             => 'required|string|max:10',
            'dividend_amount'    => 'required|numeric|min:0',
            'dividend_frequency' => 'required|in:1,2,4,12',
            'share_price'        => 'required|numeric|gt:0',
        ]);

        try {
            $result = $this->service->calculateDividendYield(
                (float) $validated['dividend_amount'],
                (int) $validated['dividend_frequency'],
                (float) $validated['share_price']
            );

            return response()->json([
                'success' => true,
                'symbol' => strtoupper($validated['symbol']),
                'method' => 'manual',
                'timestamp' => now()->toDateTimeString(),
                ...$result
            ]);
        } catch (\Throwable $e) {
            Log::error('Manual calculation error: ' . $e->getMessage(), [
                'input' => $validated,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'error' => 'Gagal menghitung dividend yield: ' . $e->getMessage(),
                'symbol' => $validated['symbol'] ?? null,
            ], 422);
        }
    }

    /**
     * Get complete stock data for auto-fill when symbol is entered
     */
    public function getStockData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'symbol' => 'required|string|max:10'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Symbol tidak valid'
            ], 422);
        }

        $symbol = strtoupper($request->symbol);

        try {
            // Get real-time price
            $priceData = $this->service->getRealtimePrice($symbol);
            
            // Get dividend data
            $dividendData = $this->service->getDividendData($symbol);
            
            // Get stock profile for company name
            $profileData = $this->service->getStockProfile($symbol);
            
            $response = [
                'success' => true,
                'symbol' => $symbol,
                'timestamp' => now()->toDateTimeString(),
                'price_data' => $priceData,
                'dividend_data' => $dividendData,
                'company_name' => $profileData['name'] ?? $symbol,
                'currency' => $profileData['currency'] ?? 'USD',
            ];
            
            // Auto-fill data for calculator
            $autoFill = [
                'share_price' => $priceData['price'] ?? 0,
                'dividend_amount' => $dividendData['dividend_amount'] ?? 0,
                'dividend_frequency' => $dividendData['frequency'] ?? 4, // Default quarterly
                'has_dividend' => $dividendData['has_dividend'] ?? false,
                'last_dividend_date' => $dividendData['last_dividend_date'] ?? null,
                'last_dividend_date_formatted' => $dividendData['last_dividend_date_formatted'] ?? 'N/A',
            ];
            
            $response['auto_fill'] = $autoFill;
            
            // If we have both price and dividend data, calculate yield automatically
            if ($priceData['price'] > 0 && $dividendData['has_dividend']) {
                $calculation = $this->service->calculateDividendYield(
                    $dividendData['dividend_amount'],
                    $dividendData['frequency'],
                    $priceData['price']
                );
                
                $response['auto_calculation'] = [
                    'annual_dividend' => $calculation['annual_dividend'],
                    'dividend_yield_percent' => $calculation['dividend_yield_percent'],
                    'formatted_yield' => $calculation['dividend_yield_percent_formatted'] ?? number_format($calculation['dividend_yield_percent'], 4) . '%',
                ];
            }
            
            return response()->json($response);
            
        } catch (\Throwable $e) {
            Log::error('Get stock data error for ' . $symbol . ': ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => 'Gagal mengambil data saham: ' . $e->getMessage(),
                'symbol' => $symbol,
                'auto_fill' => [
                    'share_price' => 0,
                    'dividend_amount' => 0,
                    'dividend_frequency' => 4,
                    'has_dividend' => false,
                ]
            ], 500);
        }
    }

    /**
     * Get real-time stock price
     */
    public function realtimePrice(Request $request)
    {
        $symbol = strtoupper($request->query('symbol'));

        if (!$symbol) {
            return response()->json([
                'success' => false,
                'error' => 'Symbol tidak boleh kosong'
            ], 422);
        }

        try {
            $result = $this->service->getRealtimePrice($symbol);
            
            return response()->json([
                'success' => true,
                'symbol' => $symbol,
                'timestamp' => now()->toDateTimeString(),
                ...$result
            ]);
        } catch (\Throwable $e) {
            Log::error('Realtime price error for symbol ' . $symbol . ': ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => 'Gagal mengambil harga real-time: ' . $e->getMessage(),
                'symbol' => $symbol,
            ], 500);
        }
    }

    /**
     * Get dividend data for a symbol
     */
    public function dividendData(Request $request)
    {
        $symbol = strtoupper($request->query('symbol'));

        if (!$symbol) {
            return response()->json([
                'success' => false,
                'error' => 'Symbol tidak boleh kosong'
            ], 422);
        }

        try {
            $result = $this->service->getDividendData($symbol);
            
            return response()->json([
                'success' => true,
                'symbol' => $symbol,
                'timestamp' => now()->toDateTimeString(),
                ...$result
            ]);
        } catch (\Throwable $e) {
            Log::error('Dividend data error for symbol ' . $symbol . ': ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => 'Gagal mengambil data dividend: ' . $e->getMessage(),
                'symbol' => $symbol,
            ], 500);
        }
    }

    /**
     * Search for stock symbols
     */
    public function searchSymbols(Request $request)
    {
        $query = trim($request->query('q', ''));

        if (!$query || strlen($query) < 1) {
            return response()->json([
                'success' => false,
                'error' => 'Query pencarian minimal 1 karakter',
                'results' => []
            ]);
        }

        try {
            $result = $this->service->searchSymbols($query);
            
            return response()->json([
                'success' => true,
                'query' => $query,
                'timestamp' => now()->toDateTimeString(),
                ...$result
            ]);
        } catch (\Throwable $e) {
            Log::error('Search symbols error for query "' . $query . '": ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => 'Gagal melakukan pencarian simbol: ' . $e->getMessage(),
                'query' => $query,
                'results' => []
            ], 500);
        }
    }

    /**
     * Quick calculation with auto-filled data
     */
    public function quickCalculate(Request $request)
    {
        $validated = $request->validate([
            'symbol' => 'required|string|max:10',
        ]);

        $symbol = strtoupper($validated['symbol']);

        try {
            // Get all data
            $stockData = $this->getStockData(new Request(['symbol' => $symbol]));
            $data = json_decode($stockData->getContent(), true);
            
            if (!$data['success']) {
                throw new \Exception($data['error'] ?? 'Gagal mengambil data');
            }
            
            $autoFill = $data['auto_fill'];
            
            // If no dividend data, return warning
            if (!$autoFill['has_dividend'] || $autoFill['dividend_amount'] <= 0) {
                return response()->json([
                    'success' => false,
                    'warning' => true,
                    'message' => 'Saham ' . $symbol . ' tidak membagikan dividen atau data tidak tersedia',
                    'symbol' => $symbol,
                    'has_dividend' => false,
                    'share_price' => $autoFill['share_price'],
                ]);
            }
            
            // Calculate dividend yield
            $result = $this->service->calculateDividendYield(
                $autoFill['dividend_amount'],
                $autoFill['dividend_frequency'],
                $autoFill['share_price']
            );
            
            return response()->json([
                'success' => true,
                'symbol' => $symbol,
                'method' => 'auto',
                'timestamp' => now()->toDateTimeString(),
                'has_dividend' => true,
                'last_dividend_date' => $autoFill['last_dividend_date_formatted'],
                'auto_filled' => $autoFill,
                ...$result
            ]);
            
        } catch (\Throwable $e) {
            Log::error('Quick calculate error for ' . $symbol . ': ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => 'Gagal menghitung secara otomatis: ' . $e->getMessage(),
                'symbol' => $symbol,
            ], 500);
        }
    }

    /**
     * Get stock profile information
     */
    public function stockProfile(Request $request)
    {
        $symbol = strtoupper($request->query('symbol'));

        if (!$symbol) {
            return response()->json([
                'success' => false,
                'error' => 'Symbol tidak boleh kosong'
            ], 422);
        }

        try {
            $result = $this->service->getStockProfile($symbol);
            
            return response()->json([
                'success' => true,
                'symbol' => $symbol,
                'timestamp' => now()->toDateTimeString(),
                ...$result
            ]);
        } catch (\Throwable $e) {
            Log::error('Stock profile error for symbol ' . $symbol . ': ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => 'Gagal mengambil profil perusahaan: ' . $e->getMessage(),
                'symbol' => $symbol,
            ], 500);
        }
    }

    /**
     * Test API connection
     */
    public function testApi()
    {
        try {
            $result = $this->service->testApiConnection();
            
            return response()->json([
                'success' => true,
                'timestamp' => now()->toDateTimeString(),
                ...$result
            ]);
        } catch (\Throwable $e) {
            Log::error('API test error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => 'Gagal menguji koneksi API: ' . $e->getMessage(),
            ], 500);
        }
    }
    
}