<?php

namespace App\Repositories\Interfaces;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use App\Models\MdEtfScreenerSnapshot;

interface EtfScreenerRepositoryInterface
{
    // CORE METHODS (yang sudah diimplementasi)
    public function getAll(array $filters = [], int $perPage = 20): LengthAwarePaginator;
    public function findById(string $id): ?MdEtfScreenerSnapshot;
    public function findBySymbolId(int $symbolId): Collection;
    public function getLatestSnapshot(): Collection;
    public function getByDateRange(string $startDate, string $endDate, array $filters = []): Collection;
    public function getTopPerformers(int $limit = 10): Collection;
    public function getTopVolume(int $limit = 10): Collection;
    public function getSymbolStatistics(): array;
    
    // OPTIONAL METHODS (yang sudah ada di repository)
    public function getTopLosers(int $limit = 10): Collection;
    public function getAnalystConsensusDistribution(): array;
    public function getOldestSnapshotDate(): ?string;
    public function getLatestSnapshotDateRaw(): ?string;
    public function getAvailableSnapshotDates(): Collection;
    public function getLowestExpenseRatio(int $limit = 10): Collection;
    public function getHighestAum(int $limit = 10): Collection;
    public function getAveragePrice(): float;
    public function getMinPrice(): float;
    public function getMaxPrice(): float;
    public function search(string $query, int $limit = 20): Collection;
    public function getByAnalystConsensus(string $consensus, int $limit = 100): Collection;
    public function getPositiveChange(int $limit = 20): Collection;
    public function getNegativeChange(int $limit = 20): Collection;
    public function getCounts(): array;
    public function getHistoricalData(int $symbolId, ?string $startDate = null, ?string $endDate = null): Collection;
    
    // HAPUS/COMMENT METHOD YANG TIDAK DIPERLUKAN:
    // public function getByExpenseRatioRange(float $min, float $max, int $limit = 50): Collection;
    // public function getByAumRange(int $minAum, int $maxAum, int $limit = 50): Collection;
}