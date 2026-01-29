<?php

namespace App\Repositories\Interfaces;

interface TrendingStocksRepositoryInterface
{
    /**
     * Ambil semua ticker valid dari database
     *
     * @return array
     */
    public function getExistingTickers(): array;
}
