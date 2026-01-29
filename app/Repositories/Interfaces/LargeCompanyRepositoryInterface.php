<?php

namespace App\Repositories\Interfaces;

interface LargeCompanyRepositoryInterface
{
    /**
     * Return list of top symbols (from DB) limited by $limit.
     * Should return array of symbols (strings).
     *
     * @param int $limit
     * @return array
     */
    public function getTopSymbols(int $limit = 100): array;

    /**
     * Return DB/company overview row for a symbol (associative array) or null.
     *
     * @param string $symbol
     * @return array|null
     */
    public function getCompanyOverview(string $symbol): ?array;

    /**
     * Read a named cache file and return decoded array.
     * Eg 'price_cache.json', 'market_cache.json', etc.
     *
     * @param string $filename
     * @return array
     */
    public function readCache(string $filename): array;
}
