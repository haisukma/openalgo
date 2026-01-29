<?php
namespace App\Services\Interfaces;

interface ScreenerServiceInterface
{
    /**
     * Ambil data screener dan filter minimal Smart Score
     *
     * @param int $minScore
     * @return array
     */
    public function getFilteredStocks(int $minScore = 0): array;
}
