<?php

namespace App\Services;

use App\Services\Interfaces\IndicesIndexServiceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class IndicesIndexService implements IndicesIndexServiceInterface
{
    public function fetchIndices()
    {
        // ✅ Direct fetch dari Yahoo Finance, no FastAPI dependency
        $indices = [
            '^GSPC' => 'S&P 500',
            '^NDX' => 'NASDAQ 100', 
            '^IXIC' => 'NASDAQ Composite',
            '^DJI' => 'Dow Jones Industrial Average',
            '^RUT' => 'Russell 2000'
        ];
        
        $result = [];
        
        foreach ($indices as $symbol => $label) {
            try {
                $url = "https://query1.finance.yahoo.com/v8/finance/chart/{$symbol}";
                $response = Http::timeout(10)->get($url);
                
                if ($response->successful()) {
                    $data = $response->json();
                    $chart = $data['chart']['result'][0] ?? null;
                    
                    if ($chart) {
                        $meta = $chart['meta'];
                        $currentPrice = $meta['regularMarketPrice'] ?? 0;
                        $previousClose = $meta['previousClose'] ?? 0;
                        $change = $currentPrice - $previousClose;
                        $percentChange = $previousClose > 0 ? ($change / $previousClose) : 0;
                        
                        // Get sparkline data
                        $indicators = $chart['indicators']['quote'][0] ?? [];
                        $closes = $indicators['close'] ?? [];
                        $sparkline = array_slice($closes, -7); // Last 7 values
                        
                        $result[] = [
                            'label' => $label,
                            'symbol' => "I:" . str_replace('^', '', $symbol),
                            'price' => round($currentPrice, 2),
                            'change' => round($change, 2),
                            'percent_change' => round($percentChange, 6),
                            'sparkline' => array_map('round', $sparkline),
                            'success' => true
                        ];
                    }
                }
            } catch (\Exception $e) {
                // Fallback data
                $result[] = [
                    'label' => $label,
                    'symbol' => "I:" . str_replace('^', '', $symbol),
                    'price' => 0,
                    'change' => 0,
                    'percent_change' => 0,
                    'sparkline' => [],
                    'success' => false
                ];
            }
        }
        
        return [
            'data' => $result,
            'status' => 200
        ];
    }
}
