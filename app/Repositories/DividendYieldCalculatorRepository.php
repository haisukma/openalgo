<?php

namespace App\Repositories;

use App\Models\MdSymbol;
use App\Repositories\Interfaces\DividendYieldCalculatorRepositoryInterface;
use Illuminate\Support\Facades\Log;

class DividendYieldCalculatorRepository implements DividendYieldCalculatorRepositoryInterface
{
    /**
     * Search for stock symbols
     */
    public function searchSymbols(string $query, int $limit = 15)
    {
        try {
            $searchQuery = trim($query);
            
            if (empty($searchQuery) || strlen($searchQuery) < 1) {
                return collect([]);
            }
            
            return MdSymbol::query()
                ->when(method_exists(MdSymbol::class, 'scopeActive'), function ($q) {
                    $q->active(); // Jika ada scope active
                })
                ->where(function ($q) use ($searchQuery) {
                    $q->where('symbol', 'like', $searchQuery . '%')
                      ->orWhere('symbol', 'like', '%' . $searchQuery . '%')
                      ->orWhere('name', 'like', '%' . $searchQuery . '%');
                })
                ->orderByRaw("
                    CASE 
                        WHEN symbol LIKE ? THEN 1
                        WHEN symbol LIKE ? THEN 2
                        ELSE 3
                    END", [$searchQuery . '%', '%' . $searchQuery . '%'])
                ->orderBy('symbol')
                ->limit($limit)
                ->get(['symbol', 'name', 'id']);
                
        } catch (\Throwable $e) {
            Log::error('Repository search error: ' . $e->getMessage(), [
                'query' => $query,
                'trace' => $e->getTraceAsString()
            ]);
            
            return collect([]);
        }
    }

    /**
     * Get symbol details by symbol
     */
    public function getSymbolBySymbol(string $symbol)
    {
        try {
            return MdSymbol::query()
                ->where('symbol', strtoupper(trim($symbol)))
                ->first(['symbol', 'name', 'id', 'exchange', 'currency']);
        } catch (\Throwable $e) {
            Log::error('Repository get symbol error: ' . $e->getMessage(), [
                'symbol' => $symbol
            ]);
            
            return null;
        }
    }

    /**
     * Get multiple symbols by array of symbols
     */
    public function getSymbols(array $symbols)
    {
        try {
            $cleanSymbols = array_map('strtoupper', array_map('trim', $symbols));
            
            return MdSymbol::query()
                ->whereIn('symbol', $cleanSymbols)
                ->get(['symbol', 'name', 'id', 'exchange', 'currency']);
        } catch (\Throwable $e) {
            Log::error('Repository get multiple symbols error: ' . $e->getMessage(), [
                'symbols' => $symbols
            ]);
            
            return collect([]);
        }
    }

    /**
     * Get popular symbols (for suggestions)
     */
    public function getPopularSymbols(int $limit = 10)
    {
        try {
            // Anda bisa menyesuaikan logika ini berdasarkan kebutuhan
            // Misalnya: saham dengan volume tertinggi, atau saham favorit
            
            return MdSymbol::query()
                ->when(method_exists(MdSymbol::class, 'scopeActive'), function ($q) {
                    $q->active();
                })
                ->whereIn('symbol', ['AAPL', 'MSFT', 'GOOGL', 'AMZN', 'TSLA', 'NVDA', 'META', 'BRK-B', 'V', 'JNJ'])
                ->orderByRaw('FIELD(symbol, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', 
                    ['AAPL', 'MSFT', 'GOOGL', 'AMZN', 'TSLA', 'NVDA', 'META', 'BRK-B', 'V', 'JNJ'])
                ->limit($limit)
                ->get(['symbol', 'name']);
                
        } catch (\Throwable $e) {
            Log::error('Repository get popular symbols error: ' . $e->getMessage());
            
            // Fallback ke default symbols
            return $this->getDefaultPopularSymbols();
        }
    }

    /**
     * Default popular symbols if database query fails
     */
    private function getDefaultPopularSymbols()
    {
        $popularSymbols = [
            ['symbol' => 'AAPL', 'name' => 'Apple Inc'],
            ['symbol' => 'MSFT', 'name' => 'Microsoft Corporation'],
            ['symbol' => 'GOOGL', 'name' => 'Alphabet Inc (Google)'],
            ['symbol' => 'AMZN', 'name' => 'Amazon.com Inc'],
            ['symbol' => 'TSLA', 'name' => 'Tesla Inc'],
            ['symbol' => 'NVDA', 'name' => 'NVIDIA Corporation'],
            ['symbol' => 'META', 'name' => 'Meta Platforms Inc'],
            ['symbol' => 'BRK-B', 'name' => 'Berkshire Hathaway Inc'],
            ['symbol' => 'V', 'name' => 'Visa Inc'],
            ['symbol' => 'JNJ', 'name' => 'Johnson & Johnson'],
        ];
        
        return collect($popularSymbols);
    }

    /**
     * Save or update symbol data (jika perlu menyimpan data dari API)
     */
    public function saveSymbolData(array $data): bool
    {
        try {
            $symbol = strtoupper(trim($data['symbol'] ?? ''));
            
            if (empty($symbol)) {
                return false;
            }
            
            MdSymbol::updateOrCreate(
                ['symbol' => $symbol],
                [
                    'name' => $data['name'] ?? null,
                    'exchange' => $data['exchange'] ?? null,
                    'currency' => $data['currency'] ?? 'USD',
                    'is_active' => true,
                ]
            );
            
            return true;
            
        } catch (\Throwable $e) {
            Log::error('Repository save symbol error: ' . $e->getMessage(), [
                'data' => $data
            ]);
            
            return false;
        }
    }
}