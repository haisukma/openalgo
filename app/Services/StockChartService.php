<?php

namespace App\Services;

use App\Repositories\Interfaces\StockChartRepositoryInterface;

class StockChartService
{
    private $stockChartRepository;

    public function __construct(StockChartRepositoryInterface $stockChartRepository)
    {
        $this->stockChartRepository = $stockChartRepository;
    }

    public function getStockData(string $symbol, string $interval): array
    {
        // Mendapatkan data harga saham dari repository
        return $this->stockChartRepository->getStockData($symbol, $interval);
    }
}
