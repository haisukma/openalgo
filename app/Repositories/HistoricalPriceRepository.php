<?php

namespace App\Repositories;

use App\Repositories\Interfaces\HistoricalPriceRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class HistoricalPriceRepository implements HistoricalPriceRepositoryInterface
{
    public function __construct(
        private readonly string $baseUrl = 'https://www.alphavantage.co/query'
    ) {}

    public function fetchDailyAdjusted(string $symbol, string $outputSize = 'compact'): array
    {
        $symbol = strtoupper($symbol);
        $apiKey = config('services.alphavantage.key');
        $cacheKey = "av:tsda:{$symbol}:{$outputSize}";

        $json = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($apiKey, $symbol, $outputSize) {
            return Http::timeout(25)->get($this->baseUrl, [
                'function'   => 'TIME_SERIES_DAILY_ADJUSTED',
                'symbol'     => $symbol,
                'outputsize' => $outputSize,   // compact≈100, full=seluruh history
                'apikey'     => $apiKey,
            ])->json();
        });

        $ts = $json['Time Series (Daily)'] ?? [];
        if (!$ts) return [];

        // ===== Penting: iterasi kronologis (lama -> baru) agar rolling window benar =====
        ksort($ts); // <<< sebelumnya krsort
        $rowsChrono = [];

        $prevAdjClose = null;
        $volWindow = []; // simpan max 60 hari volume terakhir

        foreach ($ts as $date => $v) {
            $open   = (float) $v['1. open'];
            $high   = (float) $v['2. high'];
            $low    = (float) $v['3. low'];
            $close  = (float) $v['4. close'];
            $adj    = (float) $v['5. adjusted close'];
            $volume = (int)   $v['6. volume'];

            // % change pakai Adjusted Close (TipRanks-style)
            $pct = $prevAdjClose ? (($adj - $prevAdjClose) / $prevAdjClose) * 100 : null;
            $prevAdjClose = $adj;

            // bangun window 60 hari SEBELUM hari ini (TipRanks ~ avg 3M)
            // calculate rv menggunakan rata-rata dari volWindow (hari-hari sebelumnya)
            $rv = (count($volWindow) >= 60)
                ? ($volume / (array_sum($volWindow) / 60))
                : null;

            // masukkan baris
            $rowsChrono[] = [
                'date'   => $date,
                'open'   => $open,
                'high'   => $high,
                'low'    => $low,
                'close'  => $close,
                'adj'    => $adj,
                'volume' => $volume,
                '%chg'   => $pct,
                'rv'     => $rv,
            ];

            // update window setelah dipakai
            $volWindow[] = $volume;
            if (count($volWindow) > 60) array_shift($volWindow);
        }

        // kembalikan newest → oldest (sesuai tampilan tabelmu)
        return array_reverse($rowsChrono);
    }
}
