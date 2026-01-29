<?php

namespace App\Services\Interfaces;

interface PennyStockServiceInterface
{
    /**
     * Get all penny stocks
     */
    public function getAllStocks(int $limit = 100, string $sort = 'recent'): array;
    
    /**
     * Get today's penny stocks
     */
    public function getTodayStocks(): array;
    
    /**
     * Get stock by symbol
     */
    public function getStockBySymbol(string $symbol): ?array;
    
    /**
     * Search stocks
     */
    public function searchStocks(string $query): array;
    
    /**
     * Get file statistics
     */
    public function getFileStats(): array;
    
    /**
     * Get stocks by date
     */
    public function getStocksByDate(string $date): array;
    
    /**
     * Get unique symbols
     */
    public function getUniqueSymbols(int $limit = 50): array;
    
    /**
     * Export stocks as CSV
     */
    public function exportAsCsv(): string;
}