<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Interfaces\EtfScreenerServiceInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ETFScreenController extends Controller
{
    protected $etfScreenerService;

    public function __construct(EtfScreenerServiceInterface $etfScreenerService)
    {
        $this->etfScreenerService = $etfScreenerService;
    }

    /**
     * Display main ETF screener dashboard with filtering
     */
    public function index(Request $request): View
    {
        // Validasi input parameters
        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'date' => 'nullable|date',
            'analyst_consensus' => 'nullable|string|in:Buy,Strong Buy,Hold,Sell,Strong Sell',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'per_page' => 'nullable|integer|min:10|max:100',
            'sort_by' => 'nullable|string|in:symbol,price,change_pct,volume,aum,expense_ratio,total_holdings,snapshot_date',
            'sort_dir' => 'nullable|string|in:asc,desc',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'min_volume' => 'nullable|integer|min:0',
            'min_aum' => 'nullable|integer|min:0',
            'max_expense_ratio' => 'nullable|numeric|min:0|max:100',
        ]);

        // Build filters array dengan nilai default
        $filters = [
            'search' => $validated['search'] ?? null,
            'snapshot_date' => $validated['date'] ?? null,
            'analyst_consensus' => $validated['analyst_consensus'] ?? null,
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'sort_by' => $validated['sort_by'] ?? 'snapshot_date',
            'sort_dir' => $validated['sort_dir'] ?? 'desc',
            'min_price' => $validated['min_price'] ?? null,
            'max_price' => $validated['max_price'] ?? null,
            'min_volume' => $validated['min_volume'] ?? null,
            'min_aum' => $validated['min_aum'] ?? null,
            'max_expense_ratio' => $validated['max_expense_ratio'] ?? null,
        ];

        // Clean empty filters
        $filters = array_filter($filters, function($value) {
            return !is_null($value) && $value !== '';
        });

        $perPage = $validated['per_page'] ?? 20;
        
        // Get data from service
        $etfData = $this->etfScreenerService->getAllEtfScreener($filters, $perPage);
        $statistics = $this->etfScreenerService->getStatistics();

        // Additional data for filters dropdown
        $consensusOptions = ['Buy', 'Strong Buy', 'Hold', 'Sell', 'Strong Sell'];
        
        // Get date range for date filter
        $dateRange = $this->etfScreenerService->getDateRange();
        
        return view('etfscreen.index', compact(
            'etfData', 
            'statistics', 
            'filters',
            'consensusOptions',
            'dateRange'
        ));
    }

    /**
     * Display single ETF screener record
     */
    public function show(string $id): View
    {
        try {
            $etf = $this->etfScreenerService->getEtfScreenerById($id);
            
            // Get historical data for this symbol (last 90 days)
            $historicalData = $this->etfScreenerService->getEtfScreenerBySymbolId(
                $etf->symbol_id
            )->take(90);
            
            // Get price statistics for this symbol
            $priceStats = $this->calculateSymbolPriceStats($historicalData);
            
            return view('etfscreen.show', compact(
                'etf', 
                'historicalData',
                'priceStats'
            ));
            
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404, 'ETF data not found');
        } catch (\Exception $e) {
            abort(500, 'An error occurred while retrieving ETF data');
        }
    }

    /**
     * Display top performers (gainers) and highest volume ETFs
     */
    public function topPerformers(): View
    {
        $topGainers = $this->etfScreenerService->getTopPerformers(10);
        $topLosers = $this->etfScreenerService->getTopLosers(10);
        $topVolume = $this->etfScreenerService->getTopVolume(10);
        $lowestExpense = $this->etfScreenerService->getLowestExpenseRatio(10);

        return view('etfscreen.top-performers', compact(
            'topGainers', 
            'topLosers', 
            'topVolume',
            'lowestExpense'
        ));
    }

    /**
     * Display latest ETF data (most recent snapshot)
     */
    public function latestData(): View
    {
        $latestData = $this->etfScreenerService->getLatestEtfData();
        $statistics = $this->etfScreenerService->getStatistics();
        
        // Additional statistics
        $priceStats = $this->etfScreenerService->getPriceRangeStatistics();
        $consensusStats = $this->etfScreenerService->getConsensusDistribution();
        
        // Date information
        $dateRange = $this->etfScreenerService->getDateRange();

        return view('etfscreen.latest', compact(
            'latestData', 
            'statistics',
            'priceStats',
            'consensusStats',
            'dateRange'
        ));
    }

    /**
     * Display all ETF data for a specific symbol
     */
    public function bySymbol(int $symbolId): View
    {
        $etfData = $this->etfScreenerService->getEtfScreenerBySymbolId($symbolId);
        
        if ($etfData->isEmpty()) {
            abort(404, 'No ETF data found for this symbol');
        }

        $symbol = $etfData->first()->symbol;
        $latestRecord = $etfData->first();
        $oldestRecord = $etfData->last();
        
        // Calculate comprehensive statistics for this symbol
        $symbolStats = $this->calculateSymbolStatistics($etfData);

        return view('etfscreen.by-symbol', compact(
            'etfData', 
            'symbol', 
            'symbolStats'
        ));
    }

    /**
     * API endpoint for AJAX requests - DataTables compatible
     */
    public function apiIndex(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'draw' => 'sometimes|integer',
                'start' => 'sometimes|integer|min:0',
                'length' => 'sometimes|integer|min:1|max:100',
                'search.value' => 'nullable|string|max:100',
                'search.regex' => 'sometimes|boolean',
            ]);

            // Build filters from DataTables request
            $filters = $this->buildFiltersFromDataTables($request);
            
            // Get paginated data
            $perPage = $request->input('length', 25);
            $page = ($request->input('start', 0) / $perPage) + 1;
            
            $etfData = $this->etfScreenerService->getAllEtfScreener($filters, $perPage);
            
            // Format data for DataTables
            $formattedData = $this->formatDataForDataTables($etfData->items());

            return response()->json([
                'draw' => (int) $request->input('draw', 1),
                'recordsTotal' => $etfData->total(),
                'recordsFiltered' => $etfData->total(),
                'data' => $formattedData,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'draw' => (int) $request->input('draw', 1),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export ETF data to CSV
     */
    public function export(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'format' => 'nullable|in:csv,excel',
            'date' => 'nullable|date',
            'analyst_consensus' => 'nullable|string',
        ]);

        $filters = [
            'snapshot_date' => $validated['date'] ?? null,
            'analyst_consensus' => $validated['analyst_consensus'] ?? null,
        ];

        $filters = array_filter($filters);
        
        $etfData = $this->etfScreenerService->getAllEtfScreener($filters, 1000);
        $format = $validated['format'] ?? 'csv';
        
        $fileName = 'etf-screener-' . date('Y-m-d') . '.' . $format;
        
        $headers = [
            'Content-Type' => $format === 'csv' ? 'text/csv' : 'application/vnd.ms-excel',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        return response()->stream(function() use ($etfData, $format) {
            $file = fopen('php://output', 'w');
            
            // Add BOM for UTF-8 Excel compatibility
            if ($format === 'excel') {
                fwrite($file, "\xEF\xBB\xBF");
            }
            
            // Header
            fputcsv($file, [
                'Symbol', 'Name', 'Price ($)', 'Change (%)', 'Volume', 
                'Avg Volume', 'AUM ($)', 'Expense Ratio (%)', 
                'Analyst Consensus', 'Analyst Price Target ($)',
                'Total Holdings', 'Snapshot Date'
            ], $format === 'excel' ? ';' : ',');
            
            // Data
            foreach ($etfData as $etf) {
                fputcsv($file, [
                    $etf->symbol->symbol ?? 'N/A',
                    $etf->symbol->name ?? 'N/A',
                    $etf->price ?? 0,
                    $etf->change_pct ?? 0,
                    $etf->volume ?? 0,
                    $etf->avg_volume ?? 0,
                    $etf->aum ?? 0,
                    str_replace('%', '', $etf->expense_ratio) ?? 0,
                    $etf->analyst_consensus ?? 'N/A',
                    str_replace(['$', ','], '', $etf->analyst_price_target) ?? 0,
                    $etf->total_holdings ?? 0,
                    $etf->snapshot_date->format('Y-m-d'),
                ], $format === 'excel' ? ';' : ',');
            }
            
            fclose($file);
        }, 200, $headers);
    }

    /**
     * Get available snapshot dates for dropdown
     */
    public function getSnapshotDates(): JsonResponse
    {
        try {
            $dates = $this->etfScreenerService->getAvailableSnapshotDates();
            
            return response()->json([
                'success' => true,
                'dates' => $dates->toArray(),
                'count' => $dates->count(),
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'dates' => [],
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Search API endpoint for autocomplete
     */
    public function searchApi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => 'required|string|min:2|max:50',
            'limit' => 'sometimes|integer|min:1|max:50',
        ]);

        $query = $validated['q'];
        $limit = $validated['limit'] ?? 10;
        
        $results = $this->etfScreenerService->searchEtfScreener($query, $limit);
        
        return response()->json([
            'success' => true,
            'query' => $query,
            'results' => $results->map(function($item) {
                return [
                    'id' => $item->id,
                    'symbol' => $item->symbol->symbol ?? '',
                    'name' => $item->symbol->name ?? '',
                    'price' => $item->price,
                    'change_pct' => $item->change_pct,
                    'url' => route('etfscreen.show', $item->id),
                ];
            })
        ]);
    }

    /**
     * Get statistics API endpoint
     */
    public function statisticsApi(): JsonResponse
    {
        try {
            $statistics = $this->etfScreenerService->getStatistics();
            $priceStats = $this->etfScreenerService->getPriceRangeStatistics();
            $consensusStats = $this->etfScreenerService->getConsensusDistribution();
            $dateRange = $this->etfScreenerService->getDateRange();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'basic' => $statistics,
                    'price' => $priceStats,
                    'consensus' => $consensusStats,
                    'date_range' => $dateRange,
                ],
                'timestamp' => now()->toDateTimeString(),
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ------------------------------------------------------------------
    // PRIVATE HELPER METHODS
    // ------------------------------------------------------------------

    /**
     * Build filters from DataTables request
     */
    private function buildFiltersFromDataTables(Request $request): array
    {
        $filters = [];
        
        // Global search
        if ($request->has('search.value') && !empty($request->input('search.value'))) {
            $filters['search'] = $request->input('search.value');
        }
        
        // Column-specific search
        if ($request->has('columns')) {
            foreach ($request->input('columns') as $index => $column) {
                if (!empty($column['search']['value'])) {
                    $columnName = $column['data'] ?? $column['name'] ?? $index;
                    
                    switch ($columnName) {
                        case 'symbol':
                            $filters['symbol_search'] = $column['search']['value'];
                            break;
                        case 'analyst_consensus':
                            $filters['analyst_consensus'] = $column['search']['value'];
                            break;
                        case 'price':
                            // Handle price range if needed
                            break;
                    }
                }
            }
        }
        
        // Sorting
        if ($request->has('order.0')) {
            $orderColumnIndex = $request->input('order.0.column', 0);
            $orderDirection = $request->input('order.0.dir', 'asc');
            
            $columnMap = $this->getDataTablesColumnMap();
            
            if (isset($columnMap[$orderColumnIndex])) {
                $filters['sort_by'] = $columnMap[$orderColumnIndex];
                $filters['sort_dir'] = $orderDirection;
            }
        }
        
        return $filters;
    }

    /**
     * Format data for DataTables
     */
    private function formatDataForDataTables(array $data): array
    {
        return array_map(function($item) {
            return [
                'DT_RowId' => 'row_' . $item->id,
                'id' => $item->id,
                'symbol' => $item->symbol->symbol ?? 'N/A',
                'name' => $item->symbol->name ?? 'N/A',
                'price' => $item->price ? number_format($item->price, 2) : '0.00',
                'change_pct' => $item->change_pct ? number_format($item->change_pct, 2) . '%' : '0.00%',
                'change_pct_raw' => $item->change_pct,
                'volume' => $item->volume ? number_format($item->volume) : '0',
                'avg_volume' => $item->avg_volume ? number_format($item->avg_volume) : '0',
                'aum' => $item->aum ? number_format($item->aum) : '0',
                'expense_ratio' => $item->expense_ratio ?? 'N/A',
                'analyst_consensus' => $item->analyst_consensus ?? 'N/A',
                'analyst_price_target' => $item->analyst_price_target ?? 'N/A',
                'total_holdings' => $item->total_holdings ?? 0,
                'snapshot_date' => $item->snapshot_date->format('Y-m-d'),
                'actions' => [
                    'view' => route('etfscreen.show', $item->id),
                    'symbol' => route('etfscreen.by-symbol', $item->symbol_id),
                ],
            ];
        }, $data);
    }

    /**
     * Get DataTables column mapping
     */
    private function getDataTablesColumnMap(): array
    {
        return [
            0 => 'symbol',          // Symbol
            1 => 'price',           // Price
            2 => 'change_pct',      // Change %
            3 => 'volume',          // Volume
            4 => 'avg_volume',      // Avg Volume
            5 => 'aum',             // AUM
            6 => 'expense_ratio',   // Expense Ratio
            7 => 'analyst_consensus', // Analyst Consensus
            8 => 'total_holdings',  // Total Holdings
            9 => 'snapshot_date',   // Snapshot Date
        ];
    }

    /**
     * Calculate comprehensive statistics for a symbol
     */
    private function calculateSymbolStatistics($etfData): array
    {
        if ($etfData->isEmpty()) {
            return [
                'total_records' => 0,
                'date_range' => ['first' => null, 'last' => null],
                'price_stats' => [],
                'volume_stats' => [],
                'performance' => [],
            ];
        }

        $latestRecord = $etfData->first();
        $oldestRecord = $etfData->last();
        
        $prices = $etfData->pluck('price')->filter();
        $changes = $etfData->pluck('change_pct')->filter();
        $volumes = $etfData->pluck('volume')->filter();
        
        return [
            'total_records' => $etfData->count(),
            'date_range' => [
                'first' => $oldestRecord->snapshot_date,
                'last' => $latestRecord->snapshot_date,
                'days' => $oldestRecord->snapshot_date->diffInDays($latestRecord->snapshot_date),
            ],
            'price_stats' => [
                'current' => $latestRecord->price,
                'first' => $oldestRecord->price,
                'change' => $latestRecord->price - $oldestRecord->price,
                'change_pct' => $oldestRecord->price > 0 
                    ? (($latestRecord->price - $oldestRecord->price) / $oldestRecord->price) * 100 
                    : 0,
                'avg' => $prices->avg(),
                'min' => $prices->min(),
                'max' => $prices->max(),
            ],
            'volume_stats' => [
                'current' => $latestRecord->volume,
                'avg' => $volumes->avg(),
                'min' => $volumes->min(),
                'max' => $volumes->max(),
                'avg_vs_current' => $latestRecord->avg_volume 
                    ? round(($latestRecord->volume / $latestRecord->avg_volume) * 100, 2)
                    : 0,
            ],
            'performance' => [
                'positive_days' => $changes->where('>', 0)->count(),
                'negative_days' => $changes->where('<', 0)->count(),
                'neutral_days' => $changes->where('=', 0)->count(),
                'best_day' => $changes->max(),
                'worst_day' => $changes->min(),
                'avg_daily_change' => $changes->avg(),
            ],
        ];
    }

    /**
     * Calculate price statistics for symbol historical data
     */
    private function calculateSymbolPriceStats($historicalData): array
    {
        if ($historicalData->isEmpty()) {
            return [];
        }

        $prices = $historicalData->pluck('price')->filter()->values();
        $changes = $historicalData->pluck('change_pct')->filter()->values();
        
        return [
            'price_range' => [
                'low' => $prices->min() ?? 0,
                'high' => $prices->max() ?? 0,
                'current' => $historicalData->first()->price ?? 0,
            ],
            'volatility' => $this->calculateVolatility($prices->toArray()),
            'trend' => $this->calculateTrend($prices->toArray()),
            'distribution' => $this->calculatePriceDistribution($prices->toArray()),
        ];
    }

    /**
     * Calculate price volatility
     */
    private function calculateVolatility(array $prices): float
    {
        if (count($prices) < 2) {
            return 0;
        }

        $mean = array_sum($prices) / count($prices);
        $variance = 0;
        
        foreach ($prices as $price) {
            $variance += pow($price - $mean, 2);
        }
        
        $variance /= count($prices);
        
        return sqrt($variance) / $mean * 100; // Return as percentage
    }

    /**
     * Calculate price trend
     */
    private function calculateTrend(array $prices): string
    {
        if (count($prices) < 2) {
            return 'neutral';
        }
        
        $first = $prices[0];
        $last = $prices[count($prices) - 1];
        
        if ($last > $first * 1.05) {
            return 'up';
        } elseif ($last < $first * 0.95) {
            return 'down';
        }
        
        return 'neutral';
    }

    /**
     * Calculate price distribution
     */
    private function calculatePriceDistribution(array $prices): array
    {
        if (empty($prices)) {
            return [];
        }
        
        $min = min($prices);
        $max = max($prices);
        $range = $max - $min;
        
        if ($range == 0) {
            return ['single_price' => $min];
        }
        
        $bins = 5;
        $binSize = $range / $bins;
        
        $distribution = [];
        for ($i = 0; $i < $bins; $i++) {
            $lower = $min + ($i * $binSize);
            $upper = $min + (($i + 1) * $binSize);
            
            $count = 0;
            foreach ($prices as $price) {
                if ($price >= $lower && $price < $upper) {
                    $count++;
                }
            }
            
            $distribution[] = [
                'range' => number_format($lower, 2) . ' - ' . number_format($upper, 2),
                'count' => $count,
                'percentage' => round(($count / count($prices)) * 100, 2),
            ];
        }
        
        return $distribution;
    }
}