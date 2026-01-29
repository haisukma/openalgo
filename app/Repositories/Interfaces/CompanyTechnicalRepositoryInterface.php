<?php

namespace App\Repositories\Interfaces;

interface CompanyTechnicalRepositoryInterface
{
    /**
     * Ambil time series OHLCV (newest -> oldest), sudah di-cache.
     * @param string $symbol
     * @param string $frame  1m|5m|15m|30m|60m|1h|1d|1w|1mo
     * @return array [ ['time'=>..., 'open'=>..,'high'=>..,'low'=>..,'close'=>..,'volume'=>..], ... ]
     */
    public function getSeries(string $symbol, string $frame = '1d'): array;
}
