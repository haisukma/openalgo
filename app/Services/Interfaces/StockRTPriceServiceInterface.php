<?php

namespace App\Services\Interfaces;

interface StockRTPriceServiceInterface
{
    /**
     * Get real-time stock price only
     */
    public function getPrice(string $ticker): array;

    /**
     * Get stock snapshot for UI auto-fill
     * (price + expected dividend yield)
     */
    public function getStockSnapshot(string $ticker): array;

    /**
     * Calculate option profit (business logic only)
     */
    public function calculateOptionProfit(array $data): array;
}
