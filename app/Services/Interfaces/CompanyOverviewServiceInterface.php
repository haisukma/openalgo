<?php

namespace App\Services\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use App\Models\CompanyOverview;

interface CompanyOverviewServiceInterface
{
    /** Kembalikan array siap dipakai Resource (boleh raw). */
    public function getOverview(string $symbol): array;

    /** Untuk web typeahead (ringan) */
    public function suggest(string $q, int $limit = 10): Collection;

    /** Untuk API search (siap pagination) */
    public function search(string $q = '', int $perPage = 20): LengthAwarePaginator;

    /** Ambil satu perusahaan by symbol */
    public function getBySymbol(string $symbol): CompanyOverview;


    public function getHistoricalPrices(string $symbol, string $outputSize = 'compact'): array;
}
