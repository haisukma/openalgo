<?php

namespace App\Services;

use App\Services\Interfaces\EtfScreenerServiceInterface;
use App\Repositories\Interfaces\EtfScreenerRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class EtfScreenerService implements EtfScreenerServiceInterface
{
    protected $etfScreenerRepository;

    public function __construct(EtfScreenerRepositoryInterface $etfScreenerRepository)
    {
        $this->etfScreenerRepository = $etfScreenerRepository;
    }

    /**
     * Get all ETF screener data with pagination and filters
     */
    public function getAllEtfScreener(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        // Validate and limit perPage
        $perPage = min(max($perPage, 10), 100);
        
        // Apply default sorting if not provided
        if (!isset($filters['sort_by'])) {
            $filters['sort_by'] = 'snapshot_date';
            $filters['sort_dir'] = 'desc';
        }
        
        return $this->etfScreenerRepository->getAll($filters, $perPage);
    }

    /**
     * Get single ETF screener record by ID
     */
    public function getEtfScreenerById(string $id)
    {
        $etf = $this->etfScreenerRepository->findById($id);
        
        if (!$etf) {
            throw new ModelNotFoundException('ETF screener data not found with ID: ' . $id);
        }
        
        return $etf;
    }

    /**
     * Get all ETF data for a specific symbol
     */
    public function getEtfScreenerBySymbolId(int $symbolId): Collection
    {
        return $this->etfScreenerRepository->findBySymbolId($symbolId);
    }

    /**
     * Get ETF data for a specific symbol within date range
     */
    public function getEtfScreenerBySymbolIdAndDateRange(
        int $symbolId, 
        string $startDate, 
        string $endDate
    ): Collection {
        return $this->etfScreenerRepository->getByDateRange($startDate, $endDate, [
            'symbol_id' => $symbolId
        ]);
    }

    /**
     * Get latest ETF data (most recent snapshot date)
     */
    public function getLatestEtfData(): Collection
    {
        return $this->etfScreenerRepository->getLatestSnapshot();
    }

    /**
     * Get top gainers (positive change percentage)
     */
    public function getTopPerformers(int $limit = 10): Collection
    {
        $limit = min(max($limit, 1), 50); // Limit between 1-50
        return $this->etfScreenerRepository->getTopPerformers($limit);
    }

    /**
     * Get top losers (negative change percentage)
     */
    public function getTopLosers(int $limit = 10): Collection
    {
        $limit = min(max($limit, 1), 50);
        return $this->etfScreenerRepository->getTopLosers($limit);
    }

    /**
     * Get ETFs with highest volume
     */
    public function getTopVolume(int $limit = 10): Collection
    {
        $limit = min(max($limit, 1), 50);
        return $this->etfScreenerRepository->getTopVolume($limit);
    }

    /**
     * Get ETFs with lowest expense ratio
     */
    public function getLowestExpenseRatio(int $limit = 10): Collection
    {
        // Method ini perlu ditambahkan di repository
        // return $this->etfScreenerRepository->getLowestExpenseRatio($limit);
        
        // Temporary implementation
        return $this->etfScreenerRepository->getLatestSnapshot()
            ->sortBy(function($item) {
                // Parse expense ratio string to float
                $ratio = str_replace(['%', ','], '', $item->expense_ratio);
                return is_numeric($ratio) ? (float)$ratio : 999;
            })
            ->take($limit);
    }

    /**
     * Get basic statistics for the latest snapshot
     */
    public function getStatistics(): array
    {
        $stats = $this->etfScreenerRepository->getSymbolStatistics();
        
        // Add calculated fields
        if (!empty($stats)) {
            $stats['positive_change_count'] = $this->getPositiveChangeCount();
            $stats['negative_change_count'] = $this->getNegativeChangeCount();
            $stats['total_market_cap'] = $this->getTotalMarketCap();
        }
        
        return $stats;
    }

    /**
     * Get price range statistics
     */
    public function getPriceRangeStatistics(): array
    {
        $latestData = $this->getLatestEtfData();
        
        if ($latestData->isEmpty()) {
            return [
                'avg_price' => 0,
                'min_price' => 0,
                'max_price' => 0,
                'median_price' => 0,
                'price_distribution' => []
            ];
        }
        
        $prices = $latestData->pluck('price')->filter()->values();
        
        return [
            'avg_price' => $prices->avg() ?? 0,
            'min_price' => $prices->min() ?? 0,
            'max_price' => $prices->max() ?? 0,
            'median_price' => $this->calculateMedian($prices->toArray()),
            'price_distribution' => $this->getPriceDistribution($latestData)
        ];
    }

    /**
     * Get analyst consensus distribution
     */
    public function getConsensusDistribution(): array
    {
        $distribution = $this->etfScreenerRepository->getAnalystConsensusDistribution();
        
        // Fallback if repository method not implemented
        if (empty($distribution)) {
            $latestData = $this->getLatestEtfData();
            
            $distribution = $latestData->groupBy('analyst_consensus')
                ->map(function($group, $consensus) use ($latestData) {
                    $count = $group->count();
                    $total = $latestData->count();
                    
                    return [
                        'consensus' => $consensus ?: 'Not Rated',
                        'count' => $count,
                        'percentage' => $total > 0 ? round(($count / $total) * 100, 2) : 0
                    ];
                })
                ->values()
                ->toArray();
        }
        
        return $distribution;
    }

    /**
     * Get available snapshot dates
     */
    public function getAvailableSnapshotDates(): Collection
    {
        // Jika repository memiliki method ini
        // return $this->etfScreenerRepository->getAvailableSnapshotDates();
        
        // Temporary implementation
        $dates = $this->etfScreenerRepository->getAll(['perPage' => 1000])
            ->pluck('snapshot_date')
            ->unique()
            ->sortDesc()
            ->values();
            
        return $dates;
    }

    /**
     * Get ETFs by date
     */
    public function getEtfScreenerByDate(string $date): Collection
    {
        return $this->etfScreenerRepository->getAll([
            'snapshot_date' => $date,
            'perPage' => 1000
        ])->getCollection();
    }

    /**
     * Search ETFs by symbol or name
     */
    public function searchEtfScreener(string $query, int $limit = 20): Collection
    {
        return $this->etfScreenerRepository->getAll([
            'search' => $query,
            'perPage' => $limit
        ])->getCollection();
    }

    /**
     * Get ETFs with specific analyst consensus
     */
    public function getByAnalystConsensus(string $consensus): Collection
    {
        return $this->etfScreenerRepository->getAll([
            'analyst_consensus' => $consensus,
            'perPage' => 100
        ])->getCollection();
    }

    // ------------------------------------------------------------------
    // PRIVATE HELPER METHODS
    // ------------------------------------------------------------------
    
    /**
     * Calculate median value
     */
    private function calculateMedian(array $numbers): float
    {
        if (empty($numbers)) {
            return 0;
        }
        
        sort($numbers);
        $count = count($numbers);
        $middle = floor($count / 2);
        
        if ($count % 2 == 0) {
            return ($numbers[$middle - 1] + $numbers[$middle]) / 2;
        }
        
        return $numbers[$middle];
    }
    
    /**
     * Get price distribution
     */
    private function getPriceDistribution(Collection $data): array
    {
        $distribution = [
            'under_10' => 0,
            '10_50' => 0,
            '50_100' => 0,
            '100_200' => 0,
            'over_200' => 0,
        ];
        
        foreach ($data as $item) {
            $price = $item->price;
            
            if (!$price) continue;
            
            if ($price < 10) {
                $distribution['under_10']++;
            } elseif ($price < 50) {
                $distribution['10_50']++;
            } elseif ($price < 100) {
                $distribution['50_100']++;
            } elseif ($price < 200) {
                $distribution['100_200']++;
            } else {
                $distribution['over_200']++;
            }
        }
        
        return $distribution;
    }
    
    /**
     * Get count of ETFs with positive change
     */
    private function getPositiveChangeCount(): int
    {
        $latestData = $this->getLatestEtfData();
        return $latestData->where('change_pct', '>', 0)->count();
    }
    
    /**
     * Get count of ETFs with negative change
     */
    private function getNegativeChangeCount(): int
    {
        $latestData = $this->getLatestEtfData();
        return $latestData->where('change_pct', '<', 0)->count();
    }
    
    /**
     * Calculate total market cap (using AUM as proxy)
     */
    private function getTotalMarketCap(): int
    {
        $latestData = $this->getLatestEtfData();
        return $latestData->sum('aum') ?? 0;
    }
    
    /**
     * Get date range of available data
     */
    public function getDateRange(): array
    {
        return [
            'oldest' => $this->etfScreenerRepository->getOldestSnapshotDate(),
            'latest' => $this->etfScreenerRepository->getLatestSnapshotDateRaw(),
        ];
    }
}