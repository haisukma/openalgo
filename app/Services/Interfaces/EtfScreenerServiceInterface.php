<?php

namespace App\Services\Interfaces;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface EtfScreenerServiceInterface
{
    public function getAllEtfScreener(array $filters = [], int $perPage = 20): LengthAwarePaginator;
    public function getEtfScreenerById(string $id);
    public function getEtfScreenerBySymbolId(int $symbolId): Collection;
    public function getLatestEtfData(): Collection;
    public function getTopPerformers(int $limit = 10): Collection;
    public function getTopLosers(int $limit = 10): Collection;
    public function getTopVolume(int $limit = 10): Collection;
    public function getStatistics(): array;
    
    // New methods
    public function getPriceRangeStatistics(): array;
    public function getConsensusDistribution(): array;
    public function getAvailableSnapshotDates(): Collection;
    public function getDateRange(): array;
    public function getEtfScreenerByDate(string $date): Collection;
    public function searchEtfScreener(string $query, int $limit = 20): Collection;
    public function getByAnalystConsensus(string $consensus): Collection;
    public function getLowestExpenseRatio(int $limit = 10): Collection;
    public function getEtfScreenerBySymbolIdAndDateRange(
        int $symbolId, 
        string $startDate, 
        string $endDate
    ): Collection;
}