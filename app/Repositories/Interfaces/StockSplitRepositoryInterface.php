<?php

namespace App\Repositories\Interfaces;

interface StockSplitRepositoryInterface
{
    /**
     * Get existing tickers from database
     *
     * @return array
     */
    public function getExistingTickers(): array;

    /**
     * Read and parse stock split CSV file
     *
     * @param string $path
     * @return array
     */
    public function getStockSplitCsvData(string $path): array;
}
