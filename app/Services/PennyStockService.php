<?php

namespace App\Services;

use App\Services\Interfaces\PennyStockServiceInterface;
use App\Repositories\Interfaces\PennyStockRepositoryInterface;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PennyStockService implements PennyStockServiceInterface
{
    private PennyStockRepositoryInterface $repository;
    
    public function __construct(PennyStockRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }
    
    public function getAllStocks(int $limit = 100, string $sort = 'recent'): array
    {
        $stocks = $this->repository->getWithLimit($limit, true);
        
        // Apply additional sorting
        switch ($sort) {
            case 'price_asc':
                usort($stocks, fn($a, $b) => ($a['Price'] ?? 0) <=> ($b['Price'] ?? 0));
                break;
            case 'price_desc':
                usort($stocks, fn($a, $b) => ($b['Price'] ?? 0) <=> ($a['Price'] ?? 0));
                break;
            case 'market_cap_asc':
                usort($stocks, function ($a, $b) {
                    $capA = $this->extractNumericValue($a['Market Cap'] ?? '0');
                    $capB = $this->extractNumericValue($b['Market Cap'] ?? '0');
                    return $capA <=> $capB;
                });
                break;
            case 'market_cap_desc':
                usort($stocks, function ($a, $b) {
                    $capA = $this->extractNumericValue($a['Market Cap'] ?? '0');
                    $capB = $this->extractNumericValue($b['Market Cap'] ?? '0');
                    return $capB <=> $capA;
                });
                break;
        }
        
        Log::info('Fetched penny stocks', [
            'total' => count($stocks),
            'limit' => $limit,
            'sort' => $sort
        ]);
        
        return $stocks;
    }
    
    public function getTodayStocks(): array
    {
        $today = Carbon::now()->format('Y-m-d');
        $stocks = $this->repository->getByDate($today);
        
        Log::info('Fetched today\'s penny stocks', [
            'date' => $today,
            'count' => count($stocks)
        ]);
        
        return $stocks;
    }
    
    public function getStockBySymbol(string $symbol): ?array
    {
        $stock = $this->repository->getBySymbol($symbol);
        
        if (!$stock) {
            Log::warning('Stock not found', ['symbol' => $symbol]);
        }
        
        return $stock;
    }
    
    public function searchStocks(string $query): array
    {
        $stocks = $this->repository->search($query);
        
        Log::info('Searched penny stocks', [
            'query' => $query,
            'results' => count($stocks)
        ]);
        
        return $stocks;
    }
    
    public function getFileStats(): array
    {
        return $this->repository->getFileStats();
    }
    
    public function getStocksByDate(string $date): array
    {
        $stocks = $this->repository->getByDate($date);
        
        Log::info('Fetched stocks by date', [
            'date' => $date,
            'count' => count($stocks)
        ]);
        
        return $stocks;
    }
    
    public function getUniqueSymbols(int $limit = 50): array
    {
        return $this->repository->getUniqueSymbols($limit);
    }
    
    public function exportAsCsv(): string
    {
        $stocks = $this->repository->getWithLimit(0, true);
        
        if (empty($stocks)) {
            return '';
        }
        
        $output = fopen('php://temp', 'r+');
        
        // Write header
        fputcsv($output, array_keys($stocks[0]));
        
        // Write rows
        foreach ($stocks as $stock) {
            fputcsv($output, $stock);
        }
        
        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);
        
        return $csvContent;
    }
    
    /**
     * Extract numeric value from formatted string like "$1.2B" or "$500M"
     */
    private function extractNumericValue(string $formatted): float
    {
        $value = preg_replace('/[^\d.]/', '', $formatted);
        $numeric = floatval($value);
        
        if (stripos($formatted, 'B') !== false) {
            $numeric *= 1_000_000_000;
        } elseif (stripos($formatted, 'M') !== false) {
            $numeric *= 1_000_000;
        } elseif (stripos($formatted, 'K') !== false) {
            $numeric *= 1_000;
        }
        
        return $numeric;
    }
}