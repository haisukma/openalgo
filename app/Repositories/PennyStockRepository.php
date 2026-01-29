<?php

namespace App\Repositories;

use App\Repositories\Interfaces\PennyStockRepositoryInterface;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PennyStockRepository implements PennyStockRepositoryInterface
{
    private string $csvPath;
    
    public function __construct()
    {
        $this->csvPath = storage_path('app/public/penny_stocks.csv');
    }
    
    public function getAll(): array
    {
        return $this->parseCSVFile($this->csvPath);
    }
    
    public function getWithLimit(int $limit = 100, bool $recentFirst = true): array
    {
        $stocks = $this->getAll();
        
        // Untuk CSV format baru, kita tidak punya timestamp
        // Jadi kita anggap semua data adalah hari ini
        if ($recentFirst) {
            // Sort by price atau criteria lain
            usort($stocks, function ($a, $b) {
                $priceA = floatval(str_replace(['$', ','], '', $a['Price'] ?? 0));
                $priceB = floatval(str_replace(['$', ','], '', $b['Price'] ?? 0));
                return $priceB <=> $priceA; // Highest price first
            });
        }
        
        // Get unique by symbol
        $uniqueStocks = $this->getUniqueStocks($stocks);
        
        if ($limit > 0) {
            $uniqueStocks = array_slice($uniqueStocks, 0, $limit);
        }
        
        return $uniqueStocks;
    }
    
    public function getByDate(string $date): array
    {
        // Karena CSV tidak punya date column, return all
        return $this->getAll();
    }
    
    public function getBySymbol(string $symbol): ?array
    {
        $stocks = $this->getAll();
        
        foreach ($stocks as $stock) {
            if (isset($stock['Symbol']) && strtoupper($stock['Symbol']) === strtoupper($symbol)) {
                return $stock;
            }
        }
        
        return null;
    }
    
    public function search(string $query): array
    {
        $stocks = $this->getAll();
        $query = strtolower(trim($query));
        
        $results = array_filter($stocks, function ($stock) use ($query) {
            $symbol = strtolower($stock['Symbol'] ?? '');
            $name = strtolower($stock['Name'] ?? '');
            
            return strpos($symbol, $query) !== false || 
                   strpos($name, $query) !== false;
        });
        
        return array_values($results);
    }
    
    public function getUniqueSymbols(int $limit = 50): array
    {
        $stocks = $this->getWithLimit(0, true);
        
        $symbols = [];
        foreach ($stocks as $stock) {
            $symbol = $stock['Symbol'] ?? null;
            if ($symbol && !in_array($symbol, $symbols)) {
                $symbols[] = $symbol;
                
                if (count($symbols) >= $limit) {
                    break;
                }
            }
        }
        
        return $symbols;
    }
    
    public function getFileStats(): array
    {
        if (!$this->fileExists()) {
            return [
                'exists' => false,
                'path' => $this->csvPath,
                'size' => 0,
                'last_modified' => null,
                'records' => 0,
                'unique_symbols' => 0
            ];
        }
        
        $stocks = $this->getAll();
        $fileStats = stat($this->csvPath);
        
        return [
            'exists' => true,
            'path' => $this->csvPath,
            'size_bytes' => $fileStats['size'],
            'size_mb' => round($fileStats['size'] / (1024 * 1024), 2),
            'last_modified' => Carbon::createFromTimestamp($fileStats['mtime'])->toDateTimeString(),
            'total_records' => count($stocks),
            'unique_symbols' => count($this->getUniqueStocks($stocks))
        ];
    }
    
    public function fileExists(): bool
    {
        return file_exists($this->csvPath);
    }
    
    public function getFilePath(): string
    {
        return $this->csvPath;
    }
    
    /**
     * Parse CSV file into array
     */
    private function parseCSVFile(string $filePath): array
    {
        if (!file_exists($filePath)) {
            return [];
        }
        
        $rows = [];
        
        try {
            $handle = fopen($filePath, 'r');
            if ($handle === false) {
                return [];
            }
            
            // Read BOM if exists (for UTF-8 with BOM)
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                // Not a BOM, rewind
                rewind($handle);
            }
            
            // Read header
            $headers = fgetcsv($handle);
            if ($headers === false) {
                fclose($handle);
                return [];
            }
            
            // Clean headers (remove BOM and trim)
            $headers = array_map(function($header) {
                return trim($header, " \t\n\r\0\x0B\xEF\xBB\xBF");
            }, $headers);
            
            // Read rows
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) === count($headers)) {
                    $combined = array_combine($headers, $row);
                    
                    // Clean data
                    foreach ($combined as $key => $value) {
                        $combined[$key] = trim($value);
                    }
                    
                    $rows[] = $combined;
                }
            }
            
            fclose($handle);
            
        } catch (\Exception $e) {
            Log::error('Error parsing CSV file', [
                'path' => $filePath,
                'error' => $e->getMessage()
            ]);
        }
        
        return $rows;
    }
    
    /**
     * Get unique stocks by symbol
     */
    private function getUniqueStocks(array $stocks): array
    {
        $unique = [];
        
        foreach ($stocks as $stock) {
            $symbol = $stock['Symbol'] ?? null;
            if ($symbol) {
                $unique[$symbol] = $stock;
            }
        }
        
        return array_values($unique);
    }
}