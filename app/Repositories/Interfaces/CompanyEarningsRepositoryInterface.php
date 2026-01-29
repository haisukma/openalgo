<?php

namespace App\Repositories\Interfaces;

use App\Models\CompanyOverview;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CompanyEarningsRepositoryInterface
{
    /** Ambil payload mentah dari Alpha Vantage EARNINGS */
    public function fetchFromApi(string $symbol): array;
}
