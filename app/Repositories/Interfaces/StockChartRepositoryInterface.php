<?php

namespace App\Repositories\Interfaces;

interface StockChartRepositoryInterface
{
    public function getStockData(string $symbol, string $interval): array;
}
