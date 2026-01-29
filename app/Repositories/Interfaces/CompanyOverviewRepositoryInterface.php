<?php

namespace App\Repositories\Interfaces;

use App\Models\CompanyOverview;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CompanyOverviewRepositoryInterface
{
    /**
     * Panggil API Alpha Vantage: function=OVERVIEW
     * Return raw array (apa adanya dari API).
     */
    public function fetchOverview(string $symbol): array;


    public function findBySymbol(string $symbol): ?CompanyOverview;

    /**
     * Upsert dari payload Alpha Vantage (Company Overview).
     * Me-return row yang sudah tersimpan.
     */
    public function upsertFromAlphaPayload(string $symbol, array $payload): CompanyOverview;

    /**
     * Upsert minimal/placeholder untuk simbol saat payload kosong/error/rate-limit.
     * $meta bisa berisi misalnya: ['_sync_error' => '...', '_rate_note' => '...'].
     * Mengembalikan row yang tersimpan.
     */
    public function upsertMinimal(string $symbol, array $meta = []): CompanyOverview;


    //search & suggest

    public function suggest(string $q, int $limit = 10): Collection;

    public function search(string $q = '', int $perPage = 20): LengthAwarePaginator;

    public function findBySymbolOrFail(string $symbol): CompanyOverview;

    public function findBySymbols(string $symbol, array $columns = ['*']): ?CompanyOverview;
}
