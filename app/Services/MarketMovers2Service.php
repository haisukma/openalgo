<?php

namespace App\Services;

use App\Models\MdSymbol;
use App\Services\Interfaces\MarketMovers2ServiceInterface;

class MarketMovers2Service implements MarketMovers2ServiceInterface
{
    public function getMarketData(string $tab = null): array
    {
        $path = storage_path('app/public/market_mover.json');

        if (!file_exists($path)) {
            return [
                'rows' => [],
                'lastUpdated' => now()->toDateTimeString(),
            ];
        }

        $json = file_get_contents($path);
        $data = json_decode($json, true);

        if (!is_array($data)) {
            return [
                'rows' => [],
                'lastUpdated' => now()->toDateTimeString(),
            ];
        }

        /**
         * ======================================
         * Ambil SEMUA symbol dari DB (sekali query)
         * ======================================
         */
        $dbSymbols = MdSymbol::pluck('symbol')
            ->map(fn ($s) => strtoupper(trim($s)))
            ->toArray();

        // jadikan lookup cepat
        $symbolLookup = array_flip($dbSymbols);

        $rows = [];

        foreach ($data as $d) {
            if (!is_array($d)) {
                continue;
            }

            $symbol = strtoupper(trim($d['symbol'] ?? ''));

            // after hours (snake / camel safe)
            $afterHours = $d['after_hours']
                ?? $d['afterHours']
                ?? null;

            /**
             * ======================
             * LINK LOGIC (DB BASED)
             * ======================
             */
            $hasLink = isset($symbolLookup[$symbol]);

            $rows[] = [
                'ticker' => $symbol ?: '-',

                // ===== DISPLAY (string) =====
                'price'     => $this->formatNumber($d['price'] ?? null),
                'afterhrs'  => $this->formatNumber($afterHours),
                'marketcap' => $this->formatNumber($d['market_cap'] ?? null),
                'volume'    => $this->formatNumber($d['volume'] ?? null),

                // ===== NUMERIC (float) =====
                'change_amount' => $this->safeNumber($d['change_amount'] ?? 0),
                'volume_raw'    => $this->safeNumber($d['volume'] ?? 0),

                'change_pct' => $d['change_pct'] ?? '-',

                // ===== LINK =====
                'hasLink' => $hasLink,
                'link'    => $hasLink
                    ? route('companyoverview.show', $symbol)
                    : null,
            ];
        }

        return [
            'rows' => $rows,
            'lastUpdated' => now()->toDateTimeString(),
        ];
    }

    /**
     * ALWAYS return float
     */
    public function safeNumber($value): float
    {
        if ($value === null) {
            return 0.0;
        }

        if (is_string($value)) {
            $value = str_replace(',', '', $value);
        }

        return is_numeric($value) ? (float) $value : 0.0;
    }

    /**
     * Format untuk UI: K / M / B / T
     */
    public function formatNumber($number): string
    {
        if ($number === null) {
            return '-';
        }

        if (is_string($number)) {
            $number = str_replace(',', '', $number);
        }

        if (!is_numeric($number)) {
            return '-';
        }

        $number = (float) $number;

        if ($number === 0.0) {
            return '-';
        }

        if ($number >= 1_000_000_000_000) {
            return round($number / 1_000_000_000_000, 2) . 'T';
        }

        if ($number >= 1_000_000_000) {
            return round($number / 1_000_000_000, 2) . 'B';
        }

        if ($number >= 1_000_000) {
            return round($number / 1_000_000, 2) . 'M';
        }

        if ($number >= 1_000) {
            return round($number / 1_000, 2) . 'K';
        }

        return number_format($number, 2);
    }
}
