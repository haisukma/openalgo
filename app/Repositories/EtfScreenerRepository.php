<?php

namespace App\Repositories;

use App\Repositories\Interfaces\EtfScreenerRepositoryInterface;
use App\Models\MdEtfScreenerSnapshot;
use App\Models\MdSymbol;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class EtfScreenerRepository implements EtfScreenerRepositoryInterface
{
    protected $model;

    public function __construct(MdEtfScreenerSnapshot $model)
    {
        $this->model = $model;
    }

    // ------------------------------------------------------------------
    // CORE METHODS
    // ------------------------------------------------------------------

    /**
     * Get all ETF screener records with pagination
     */
    public function getAll(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = $this->model::query();
        
        // Eager load symbol relationship
        $query->with(['symbol' => function($q) {
            $q->select('id', 'symbol', 'name', 'sector', 'industry');
        }]);
        
        // Apply filters
        $this->applyFilters($query, $filters);
        
        // Apply sorting
        $this->applySorting($query, $filters);
        
        return $query->paginate($perPage);
    }

    /**
     * Find single ETF screener record by ID
     */
    public function findById(string $id): ?MdEtfScreenerSnapshot
    {
        return $this->model::with([
            'symbol:id,symbol,name,sector,industry'
        ])->find($id);
    }

    /**
     * Find all ETF screener records by symbol ID
     */
    public function findBySymbolId(int $symbolId): Collection
    {
        return $this->model::with(['symbol:id,symbol,name'])
            ->where('symbol_id', $symbolId)
            ->orderBy('snapshot_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get latest ETF screener snapshot (most recent date)
     */
    public function getLatestSnapshot(): Collection
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return collect();
        }

        return $this->model::with(['symbol:id,symbol,name'])
            ->whereDate('snapshot_date', $latestDate)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get ETF screener records within date range
     */
    public function getByDateRange(string $startDate, string $endDate, array $filters = []): Collection
    {
        $query = $this->model::with(['symbol:id,symbol,name'])
            ->whereBetween('snapshot_date', [
                Carbon::parse($startDate)->startOfDay(),
                Carbon::parse($endDate)->endOfDay()
            ]);

        if (!empty($filters['symbol_id'])) {
            $query->where('symbol_id', $filters['symbol_id']);
        }

        return $query->orderBy('snapshot_date', 'desc')->get();
    }

    /**
     * Get top performers (highest positive change percentage)
     */
    public function getTopPerformers(int $limit = 10): Collection
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return collect();
        }

        return $this->model::with(['symbol:id,symbol,name'])
            ->whereDate('snapshot_date', $latestDate)
            ->where('change_pct', '>', 0)
            ->orderBy('change_pct', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get top volume ETFs
     */
    public function getTopVolume(int $limit = 10): Collection
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return collect();
        }

        return $this->model::with(['symbol:id,symbol,name'])
            ->whereDate('snapshot_date', $latestDate)
            ->orderBy('volume', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get basic statistics for latest snapshot
     */
    public function getSymbolStatistics(): array
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return $this->getEmptyStatistics();
        }

        $stats = $this->model::select(
                DB::raw('COUNT(*) as total_etfs'),
                DB::raw('AVG(change_pct) as avg_change_pct'),
                DB::raw('SUM(volume) as total_volume'),
                DB::raw('SUM(aum) as total_aum'),
                DB::raw('MAX(change_pct) as max_gainer'),
                DB::raw('MIN(change_pct) as max_loser'),
                DB::raw('AVG(price) as avg_price'),
                DB::raw('SUM(total_holdings) as total_holdings_sum'),
                DB::raw('MAX(high_52w) as max_52w_high'),
                DB::raw('MIN(low_52w) as min_52w_low')
            )
            ->whereDate('snapshot_date', $latestDate)
            ->first();

        return $stats ? $stats->toArray() : $this->getEmptyStatistics();
    }

    // ------------------------------------------------------------------
    // OPTIONAL METHODS
    // ------------------------------------------------------------------

    /**
     * Get top losers (lowest change percentage)
     */
    public function getTopLosers(int $limit = 10): Collection
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return collect();
        }

        return $this->model::with(['symbol:id,symbol,name'])
            ->whereDate('snapshot_date', $latestDate)
            ->where('change_pct', '<', 0)
            ->orderBy('change_pct', 'asc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get analyst consensus distribution
     */
    public function getAnalystConsensusDistribution(): array
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return [];
        }

        $distribution = $this->model::select(
                'analyst_consensus',
                DB::raw('COUNT(*) as count')
            )
            ->whereDate('snapshot_date', $latestDate)
            ->whereNotNull('analyst_consensus')
            ->where('analyst_consensus', '!=', '')
            ->groupBy('analyst_consensus')
            ->orderBy('count', 'desc')
            ->get();

        if ($distribution->isEmpty()) {
            return [];
        }

        $total = $distribution->sum('count');
        
        return $distribution->map(function($item) use ($total) {
            return [
                'consensus' => $item->analyst_consensus,
                'count' => $item->count,
                'percentage' => $total > 0 ? round(($item->count / $total) * 100, 2) : 0
            ];
        })->toArray();
    }

    /**
     * Get oldest snapshot date available
     */
    public function getOldestSnapshotDate(): ?string
    {
        return $this->model::min('snapshot_date');
    }

    /**
     * Get latest snapshot date available
     */
    public function getLatestSnapshotDateRaw(): ?string
    {
        static $latestDate = null;
        
        if ($latestDate === null) {
            $latestDate = $this->model::max('snapshot_date');
        }
        
        return $latestDate;
    }

    /**
     * Get all available snapshot dates
     */
    public function getAvailableSnapshotDates(): Collection
    {
        return $this->model::select(DB::raw('DISTINCT DATE(snapshot_date) as date'))
            ->orderBy('date', 'desc')
            ->pluck('date');
    }

    /**
     * Get ETFs with lowest expense ratio
     */
    public function getLowestExpenseRatio(int $limit = 10): Collection
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return collect();
        }

        return $this->model::with(['symbol:id,symbol,name'])
            ->whereDate('snapshot_date', $latestDate)
            ->whereNotNull('expense_ratio')
            ->where('expense_ratio', '!=', '')
            ->orderByRaw('CAST(REPLACE(expense_ratio, "%", "") AS DECIMAL(5,2)) ASC')
            ->limit($limit)
            ->get();
    }

    /**
     * Get ETFs with highest AUM
     */
    public function getHighestAum(int $limit = 10): Collection
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return collect();
        }

        return $this->model::with(['symbol:id,symbol,name'])
            ->whereDate('snapshot_date', $latestDate)
            ->orderBy('aum', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get average price for latest snapshot
     */
    public function getAveragePrice(): float
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return 0.0;
        }

        return (float) $this->model::whereDate('snapshot_date', $latestDate)
            ->avg('price') ?? 0.0;
    }

    /**
     * Get minimum price for latest snapshot
     */
    public function getMinPrice(): float
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return 0.0;
        }

        return (float) $this->model::whereDate('snapshot_date', $latestDate)
            ->min('price') ?? 0.0;
    }

    /**
     * Get maximum price for latest snapshot
     */
    public function getMaxPrice(): float
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return 0.0;
        }

        return (float) $this->model::whereDate('snapshot_date', $latestDate)
            ->max('price') ?? 0.0;
    }

    /**
     * Search ETFs by symbol or name
     */
    public function search(string $query, int $limit = 20): Collection
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return collect();
        }

        return $this->model::with(['symbol:id,symbol,name'])
            ->whereDate('snapshot_date', $latestDate)
            ->where(function($q) use ($query) {
                // Search only in symbol table
                $q->whereHas('symbol', function($symbolQuery) use ($query) {
                    $symbolQuery->where('symbol', 'like', '%' . $query . '%')
                               ->orWhere('name', 'like', '%' . $query . '%');
                });
            })
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get ETFs by specific analyst consensus
     */
    public function getByAnalystConsensus(string $consensus, int $limit = 100): Collection
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return collect();
        }

        return $this->model::with(['symbol:id,symbol,name'])
            ->whereDate('snapshot_date', $latestDate)
            ->where('analyst_consensus', $consensus)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get ETFs with positive change
     */
    public function getPositiveChange(int $limit = 20): Collection
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return collect();
        }

        return $this->model::with(['symbol:id,symbol,name'])
            ->whereDate('snapshot_date', $latestDate)
            ->where('change_pct', '>', 0)
            ->orderBy('change_pct', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get ETFs with negative change
     */
    public function getNegativeChange(int $limit = 20): Collection
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return collect();
        }

        return $this->model::with(['symbol:id,symbol,name'])
            ->whereDate('snapshot_date', $latestDate)
            ->where('change_pct', '<', 0)
            ->orderBy('change_pct', 'asc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get count of ETFs by different criteria
     */
    public function getCounts(): array
    {
        $latestDate = $this->getLatestSnapshotDateRaw();
        
        if (!$latestDate) {
            return $this->getEmptyCounts();
        }

        $total = $this->model::whereDate('snapshot_date', $latestDate)->count();
        $positive = $this->model::whereDate('snapshot_date', $latestDate)
            ->where('change_pct', '>', 0)->count();
        $negative = $this->model::whereDate('snapshot_date', $latestDate)
            ->where('change_pct', '<', 0)->count();
        $neutral = $this->model::whereDate('snapshot_date', $latestDate)
            ->where('change_pct', 0)->count();

        $buyConsensus = $this->model::whereDate('snapshot_date', $latestDate)
            ->whereIn('analyst_consensus', ['Buy', 'Strong Buy'])->count();
        $holdConsensus = $this->model::whereDate('snapshot_date', $latestDate)
            ->where('analyst_consensus', 'Hold')->count();
        $sellConsensus = $this->model::whereDate('snapshot_date', $latestDate)
            ->whereIn('analyst_consensus', ['Sell', 'Strong Sell'])->count();

        return [
            'total' => $total,
            'positive' => $positive,
            'negative' => $negative,
            'neutral' => $neutral,
            'buy_consensus' => $buyConsensus,
            'hold_consensus' => $holdConsensus,
            'sell_consensus' => $sellConsensus
        ];
    }

    /**
     * Get historical data for a symbol with date range
     */
    public function getHistoricalData(int $symbolId, ?string $startDate = null, ?string $endDate = null): Collection
    {
        $query = $this->model::where('symbol_id', $symbolId);

        if ($startDate) {
            $query->where('snapshot_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('snapshot_date', '<=', $endDate);
        }

        return $query->orderBy('snapshot_date', 'asc')->get();
    }

    // ------------------------------------------------------------------
    // PRIVATE HELPER METHODS
    // ------------------------------------------------------------------

    /**
     * Apply filters to query - FIXED: Removed 'company' column reference
     */
    private function applyFilters($query, array $filters): void
{
    // Search filter - FIXED dengan relationship yang benar
    if (!empty($filters['search'])) {
        $searchTerm = trim($filters['search']);
        
        \Log::info('Searching ETF for: ' . $searchTerm);
        
        $query->whereHas('symbol', function($q) use ($searchTerm) {
            $q->where('symbol', 'like', '%' . $searchTerm . '%')
              ->orWhere('name', 'like', '%' . $searchTerm . '%');
        });
    }
        
        // Filter by specific date
        if (!empty($filters['snapshot_date'])) {
            $query->whereDate('snapshot_date', $filters['snapshot_date']);
        }
        
        // Filter by date range
        if (!empty($filters['date_from'])) {
            $query->where('snapshot_date', '>=', $filters['date_from']);
        }
        
        if (!empty($filters['date_to'])) {
            $query->where('snapshot_date', '<=', $filters['date_to']);
        }
        
        // Filter by analyst consensus
        if (!empty($filters['analyst_consensus'])) {
            $query->where('analyst_consensus', $filters['analyst_consensus']);
        }
        
        // Filter by price range
        if (!empty($filters['min_price'])) {
            $query->where('price', '>=', $filters['min_price']);
        }
        
        if (!empty($filters['max_price'])) {
            $query->where('price', '<=', $filters['max_price']);
        }
        
        // Filter by volume
        if (!empty($filters['min_volume'])) {
            $query->where('volume', '>=', $filters['min_volume']);
        }
        
        // Filter by AUM
        if (!empty($filters['min_aum'])) {
            $query->where('aum', '>=', $filters['min_aum']);
        }
        
        if (!empty($filters['max_aum'])) {
            $query->where('aum', '<=', $filters['max_aum']);
        }
        
        // Filter by expense ratio
        if (!empty($filters['min_expense_ratio'])) {
            $query->whereRaw('CAST(REPLACE(expense_ratio, "%", "") AS DECIMAL(5,2)) >= ?', [$filters['min_expense_ratio']]);
        }
        
        if (!empty($filters['max_expense_ratio'])) {
            $query->whereRaw('CAST(REPLACE(expense_ratio, "%", "") AS DECIMAL(5,2)) <= ?', [$filters['max_expense_ratio']]);
        }
        
        // Filter by 52-week high/low
        if (!empty($filters['min_high_52w'])) {
            $query->where('high_52w', '>=', $filters['min_high_52w']);
        }
        
        if (!empty($filters['max_low_52w'])) {
            $query->where('low_52w', '<=', $filters['max_low_52w']);
        }
    }

    /**
     * Apply sorting to query
     */
    private function applySorting($query, array $filters): void
    {
        $sortBy = $filters['sort_by'] ?? 'snapshot_date';
        $sortDir = $filters['sort_dir'] ?? 'desc';

        // Map sort fields to actual columns
        $sortMap = [
            'symbol' => 'symbol',
            'name' => 'name',
            'price' => 'price',
            'high_52w' => 'high_52w',
            'low_52w' => 'low_52w',
            'change_pct' => 'change_pct',
            'volume' => 'volume',
            'avg_volume' => 'avg_volume',
            'aum' => 'aum',
            'expense_ratio' => 'expense_ratio',
            'total_holdings' => 'total_holdings',
            'analyst_price_target' => 'analyst_price_target',
            'snapshot_date' => 'snapshot_date',
            'created_at' => 'created_at',
        ];

        if (isset($sortMap[$sortBy])) {
            if (in_array($sortBy, ['symbol', 'name'])) {
                // Untuk sorting by symbol atau name, kita perlu join
                $query->join('md_symbols', 'md_etf_screener_snapshots.symbol_id', '=', 'md_symbols.id')
                      ->orderBy('md_symbols.' . $sortBy, $sortDir)
                      ->select('md_etf_screener_snapshots.*');
            } else {
                $query->orderBy($sortMap[$sortBy], $sortDir);
            }
        } else {
            $query->orderBy('snapshot_date', 'desc')
                  ->orderBy('created_at', 'desc');
        }
    }

    /**
     * Return empty statistics array
     */
    private function getEmptyStatistics(): array
    {
        return [
            'total_etfs' => 0,
            'avg_change_pct' => 0,
            'total_volume' => 0,
            'total_aum' => 0,
            'max_gainer' => 0,
            'max_loser' => 0,
            'avg_price' => 0,
            'total_holdings_sum' => 0,
            'max_52w_high' => 0,
            'min_52w_low' => 0
        ];
    }

    /**
     * Return empty counts array
     */
    private function getEmptyCounts(): array
    {
        return [
            'total' => 0,
            'positive' => 0,
            'negative' => 0,
            'neutral' => 0,
            'buy_consensus' => 0,
            'hold_consensus' => 0,
            'sell_consensus' => 0
        ];
    }

    /**
     * Get table structure for debugging
     */
    public function getTableStructure(): array
    {
        $columns = DB::getSchemaBuilder()->getColumnListing('md_etf_screener_snapshots');
        
        $columnDetails = [];
        foreach ($columns as $column) {
            $columnDetails[$column] = DB::getSchemaBuilder()->getColumnType('md_etf_screener_snapshots', $column);
        }
        
        return [
            'table_name' => 'md_etf_screener_snapshots',
            'columns' => $columns,
            'column_details' => $columnDetails,
            'total_records' => $this->model::count()
        ];
    }
}