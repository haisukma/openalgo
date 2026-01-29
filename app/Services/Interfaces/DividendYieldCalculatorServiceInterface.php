<?php

namespace App\Services\Interfaces;

interface DividendYieldCalculatorServiceInterface
{
    public function calculateDividendYield(float $dividendAmount, int $frequency, float $sharePrice): array;
    public function calculateAutoDividendYield(string $symbol): array;
    public function getCompleteStockData(string $symbol): array;
    public function quickCalculate(string $symbol): array;
    public function getRealtimePrice(string $symbol): array;
    public function getDividendData(string $symbol): array;
    public function searchSymbols(string $query): array;
    public function getStockProfile(string $symbol): array;
    public function getStockAnalysis(string $symbol): array;
    public function clearCache(string $symbol): bool;
    public function testApiConnection(): array;
}