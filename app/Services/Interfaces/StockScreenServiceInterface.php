<?php

namespace App\Services\Interfaces;

interface StockScreenServiceInterface
{
    public function getAllStocks(array $filters = []): array;
    public function getStockBySymbol(string $symbol): ?array;
    public function getTopGainers(int $limit = 10): array;
    public function getTopLosers(int $limit = 10): array;
    public function getMostActive(int $limit = 10): array;
    public function getSectors(): array;
    public function searchStocks(string $keyword): array;
    
    // Optional: additional business methods
    public function getStockStatistics(): array;
    public function compareStocks(array $symbols): array;
    public function getStockHistory(string $symbol, int $days = 30): array;
}