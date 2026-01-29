<?php

namespace App\Services\Interfaces;

interface CompanyDividendServiceInterface
{
    /**
     * Ambil data lengkap untuk halaman Dividends:
     * - overview (dari DB lokal)
     * - history (dari API, dinormalisasi & diurutkan DESC)
     * - ringkasan (lastExDate, lastPayDate, lastAmount)
     * - data chart (12 terakhir, kronologis)
     *
     * @return array{
     *   symbol: string,
     *   overview: \App\Models\CompanyOverview,
     *   history: array<int,array<string,mixed>>,
     *   lastExDate: ?string,
     *   lastPayDate: ?string,
     *   lastAmount: ?float,
     *   chartLabels: string[],
     *   chartData: float[],
     * }
     */
    public function getViewData(string $symbol): array;
}
