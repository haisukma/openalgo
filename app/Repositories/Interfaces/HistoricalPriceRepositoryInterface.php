<?php

namespace App\Repositories\Interfaces;

interface HistoricalPriceRepositoryInterface
{
    /**
     * Ambil TIME_SERIES_DAILY_ADJUSTED dari Alpha Vantage dan hasilkan rows
     * newest→oldest + kolom turunan: %chg (DoD) & rv (Relative Volume = Vol / SMA20 Vol).
     *
     * @param string $symbol
     * @param 'compact'|'full' $outputSize
     * @return array<int, array{
     *   date:string, open:float, high:float, low:float, close:float,
     *   adj:float, volume:int, %chg:float|null, rv:float|null
     * }>
     */
    public function fetchDailyAdjusted(string $symbol, string $outputSize = 'compact'): array;
}
