<?php

namespace App\Services\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface EtfMarketServiceInterface
{
    public function getMarketData(
        string $type,
        ?string $search,
        string $sort,
        string $dir,
        int $perPage
    ): LengthAwarePaginator;
}
