<?php

namespace App\Services;

use App\Repositories\Interfaces\StockRTPriceRepositoryInterface;
use App\Repositories\Interfaces\CompanyDividendApiRepositoryInterface;
use App\Services\Interfaces\StockRTPriceServiceInterface;

class StockRTPriceService implements StockRTPriceServiceInterface
{
    protected StockRTPriceRepositoryInterface $repository;
    protected CompanyDividendApiRepositoryInterface $dividendRepo;

    public function __construct(
        StockRTPriceRepositoryInterface $repository,
        CompanyDividendApiRepositoryInterface $dividendRepo
    ) {
        $this->repository   = $repository;
        $this->dividendRepo = $dividendRepo;
    }

    public function getPrice(string $ticker): array
    {
        $price = $this->repository->getRealTimePrice($ticker);

        if ($price === null) {
            return [
                'success' => false,
                'message' => 'Price not found or failed to fetch',
            ];
        }

        return [
            'success' => true,
            'price'   => $price,
        ];
    }

    public function getStockSnapshot(string $ticker): array
    {
        \Log::info('🔍 GET STOCK SNAPSHOT START', ['ticker' => $ticker]);
        
        // ==================== 1. GET PRICE ====================
        $price = $this->repository->getRealTimePrice($ticker);
        
        \Log::info('💰 Price result', [
            'ticker' => $ticker,
            'price' => $price,
            'price_valid' => $price !== null && $price > 0
        ]);
        
        if ($price === null || $price <= 0) {
            \Log::warning('❌ Price invalid', ['ticker' => $ticker, 'price' => $price]);
            return [
                'success' => false,
                'message' => 'Price not found or invalid',
            ];
        }

        // ==================== 2. GET DIVIDEND YIELD ====================
        $yield = null;
        $yield_source = 'unknown';
        $has_dividend_data = false;
        
        // 🎯 PRIORITAS 1: FINNHUB API (UTAMA)
        $finnhub_yield = $this->repository->getDividendYield($ticker);
        
        \Log::info('📊 Finnhub yield check', [
            'ticker' => $ticker,
            'finnhub_yield_raw' => $finnhub_yield,
            'finnhub_yield_type' => gettype($finnhub_yield),
            'finnhub_yield_valid' => $finnhub_yield !== null
        ]);
        
        if ($finnhub_yield !== null) {
            // Finnhub bisa return 0 (untuk saham tanpa dividen) atau angka > 0
            $yield = $finnhub_yield;
            $yield_source = 'finnhub';
            $has_dividend_data = true;
            
            \Log::info('✅ Using Finnhub yield', [
                'yield' => $yield,
                'source' => $yield_source,
                'note' => $yield == 0 ? 'Stock has no dividend' : 'Stock pays dividend'
            ]);
        }
        
        // 🎯 PRIORITAS 2: Jika Finnhub null, coba historical calculation
        if ($yield === null) {
            \Log::info('🔄 Finnhub null, trying historical calculation');
            
            $dividendData = $this->dividendRepo->getDividends([
                'symbol' => $ticker,
                'from_year' => date('Y') - 1,
            ]);
            
            $dividends = $dividendData['data'] ?? [];
            $totalDividend = array_sum(array_column($dividends, 'amount'));
            
            \Log::info('📈 Historical dividend check', [
                'ticker' => $ticker,
                'dividend_count' => count($dividends),
                'total_dividend' => $totalDividend,
                'has_dividends' => !empty($dividends)
            ]);
            
            if (!empty($dividends) && $totalDividend > 0 && $price > 0) {
                $calculated_yield = round(($totalDividend / $price) * 100, 2);
                $yield = $calculated_yield;
                $yield_source = 'historical_calculation';
                $has_dividend_data = true;
                
                \Log::info('✅ Using historical calculation', [
                    'yield' => $yield,
                    'total_dividend' => $totalDividend,
                    'formula' => "($totalDividend / $price) * 100"
                ]);
            }
        }
        
        // 🎯 PRIORITAS 3: Jika masih null atau 0, cek database
        if ($yield === null || $yield == 0) {
            \Log::info('🔄 Checking database for yield');
            
            try {
                $symbol = \App\Models\MdSymbol::where('symbol', $ticker)->first();
                if ($symbol && $symbol->overview && $symbol->overview->dividend_yield) {
                    $db_yield = $symbol->overview->dividend_yield;
                    if ($db_yield > 0) {
                        $yield = $db_yield;
                        $yield_source = 'database';
                        $has_dividend_data = true;
                        
                        \Log::info('✅ Using database yield', ['yield' => $yield]);
                    }
                }
            } catch (\Exception $e) {
                \Log::error('Database check failed: ' . $e->getMessage());
            }
        }
        
        // 🎯 PRIORITAS 4: Default value berdasarkan analisis
        if ($yield === null || $yield == 0) {
            $yield = $this->getSmartDefaultYield($ticker);
            $yield_source = 'smart_default';
            
            \Log::info('⚠️ Using smart default yield', [
                'yield' => $yield,
                'reason' => 'No dividend data found from any source'
            ]);
        }
        
        // ==================== 3. FINAL RESULT ====================
        \Log::info('🎯 GET STOCK SNAPSHOT END', [
            'ticker' => $ticker,
            'price' => $price,
            'final_yield' => $yield,
            'yield_source' => $yield_source,
            'has_dividend_data' => $has_dividend_data,
            'success' => true
        ]);

        return [
            'success' => true,
            'data' => [
                'price' => $price,
                'dividend_yield' => $yield,
                'yield_source' => $yield_source,
                'has_dividend_data' => $has_dividend_data,
                'meta' => [
                    'price_source' => 'finnhub',
                    'yield_calculation_method' => $yield_source
                ]
            ]
        ];
    }

    /**
     * Smart default yield based on stock analysis
     */
    private function getSmartDefaultYield(string $ticker): float
    {
        // Known non-dividend stocks
        $non_dividend_stocks = [
            'TSLA', 'GOOGL', 'GOOG', 'AMZN', 'META', 'BRK.A', 'BRK.B',
            'BKNG', 'MTCH', 'SNAP', 'TWTR', 'UBER', 'LYFT', 'DASH',
            'SHOP', 'SQ', 'PYPL', 'ZM', 'NET', 'CRWD', 'SNOW', 'PLTR',
            'COIN', 'HOOD', 'RIVN', 'LCID', 'FSR'
        ];
        
        // High dividend stocks
        $high_dividend_stocks = [
            'T' => 6.70, 'VZ' => 6.84, 'MO' => 8.30, 'PM' => 5.20,
            'O' => 5.20, 'KMI' => 6.50, 'EPD' => 7.50, 'OHI' => 8.20,
            'WPC' => 5.80, 'STAG' => 4.20, 'SPG' => 6.50, 'OZK' => 3.80
        ];
        
        // Tech stocks (low/no dividend)
        $tech_stocks = [
            'AAPL' => 0.55, 'MSFT' => 0.75, 'NVDA' => 0.04, 'AMD' => 0.00,
            'INTC' => 5.50, 'CSCO' => 3.20, 'ORCL' => 1.40, 'IBM' => 4.70,
            'ADBE' => 0.00, 'CRM' => 0.00, 'NOW' => 0.00, 'INTU' => 0.60
        ];
        
        // Check specific stocks first
        if (in_array($ticker, $non_dividend_stocks)) {
            return 0.00; // No dividend
        }
        
        if (isset($high_dividend_stocks[$ticker])) {
            return $high_dividend_stocks[$ticker];
        }
        
        if (isset($tech_stocks[$ticker])) {
            return $tech_stocks[$ticker];
        }
        
        // Sector-based defaults
        $sector_defaults = [
            'technology' => 1.5,
            'healthcare' => 2.0,
            'financial' => 3.5,
            'consumer' => 2.5,
            'energy' => 4.0,
            'utilities' => 3.8,
            'real_estate' => 4.5,
            'default' => 3.0
        ];
        
        // Simple sector detection based on ticker patterns (bisa diperbaiki)
        if (str_contains(strtolower($ticker), 'reit') || 
            str_contains(strtolower($ticker), 'rt')) {
            return $sector_defaults['real_estate'];
        }
        
        // Default fallback
        return $sector_defaults['default'];
    }

    public function calculateOptionProfit(array $data): array
    {
        $share_price  = (float) ($data['share_price'] ?? 0);
        $option_price = (float) ($data['option_price'] ?? 0);
        $strike_price = (float) ($data['strike_price'] ?? 0);
        $contracts    = (int)   ($data['contracts'] ?? 0);

        $total_shares = $contracts * 100;
        $total_value  = $share_price * $total_shares;
        $total_strike = $strike_price * $total_shares;
        $total_cost   = $option_price * $total_shares;
        $total_profit = $total_value - $total_strike - $total_cost;
        
        // INVESTMENT AMOUNT
        $investment_amount = (float) ($data['investment_amount'] ?? 0);
        
        if ($investment_amount <= 0) {
            $investment_amount = $total_cost + $total_strike;
        }

        return [
            'total_shares' => $total_shares,
            'total_value'  => round($total_value, 2),
            'total_strike' => round($total_strike, 2),
            'total_cost'   => round($total_cost, 2),
            'total_profit' => round($total_profit, 2),
            'investment_amount' => round($investment_amount, 2),
        ];
    }
}