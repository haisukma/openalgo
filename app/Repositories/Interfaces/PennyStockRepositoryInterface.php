<?php

namespace App\Repositories\Interfaces;

interface PennyStockRepositoryInterface
{
    /**
     * Get all records from CSV
     */
    public function getAll(): array;
    
    /**
     * Get records with limit and sorting
     */
    public function getWithLimit(int $limit = 100, bool $recentFirst = true): array;
    
    /**
     * Get records by date
     */
    public function getByDate(string $date): array;
    
    /**
     * Get record by symbol
     */
    public function getBySymbol(string $symbol): ?array;
    
    /**
     * Search records
     */
    public function search(string $query): array;
    
    /**
     * Get unique symbols
     */
    public function getUniqueSymbols(int $limit = 50): array;
    
    /**
     * Get file statistics
     */
    public function getFileStats(): array;
    
    /**
     * Check if file exists
     */
    public function fileExists(): bool;
    
    /**
     * Get file path
     */
    public function getFilePath(): string;
}