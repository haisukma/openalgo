<?php

namespace App\Services\Interfaces;

interface LargeCompanyServiceInterface
{
    /**
     * Get largest companies aggregated data ready for view/API.
     *
     * @param int $limit
     * @return array  list of merged company data
     */
    public function getLargestCompanies(int $limit = 100): array;

    /**
     * Get single company detail by symbol (merged caches + DB).
     *
     * @param string $symbol
     * @return array|null
     */
    public function getCompanyDetail(string $symbol): ?array;
}
