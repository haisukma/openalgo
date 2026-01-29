<?php

namespace App\Services\Interfaces;

interface CompanyDividendApiServiceInterface
{
    /**
     * Ambil data dividen (daftar pembayaran + ringkasan).
     *
     * @param array $params ['symbol' => 'AAPL', ...]
     * @return array [
     *     'status' => bool,
     *     'data' => [
     *         'summary'   => [...],   // ringkasan dividen & metrik
     *         'dividends' => [...],  // daftar pembayaran dividen
     *     ]
     * ]
     */
    public function fetchDividends(array $params): array;
}
