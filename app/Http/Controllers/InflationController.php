<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class InflationController extends Controller
{
    protected $jsonFilePath;
    protected $chartMonths = 12;
    protected $tableRows = 36;
    protected $viewPath = 'alphavantage.inflation.index'; // VIEW PATH YANG BENAR

    public function __construct()
    {
        // Path ke file JSON
        $this->jsonFilePath = '/var/www/stockanalysis.baliproject.co.id/storage/app/public/inflation_rate.json';
        
        // Fallback ke storage lokal jika file utama tidak ada
        if (!file_exists($this->jsonFilePath)) {
            $this->jsonFilePath = storage_path('app/public/inflation_rate.json');
        }
    }

    /**
     * Read JSON file
     */
    private function readJsonFile()
    {
        if (!file_exists($this->jsonFilePath)) {
            throw new \Exception("Inflation data file not found: {$this->jsonFilePath}");
        }

        $content = file_get_contents($this->jsonFilePath);
        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception("Invalid JSON format: " . json_last_error_msg());
        }

        return $data;
    }

    /**
     * Sort data by date (descending)
     */
    private function sortDataByDate($data, $limit = null)
    {
        if (empty($data)) {
            return [];
        }

        // Urutkan berdasarkan tanggal descending (terbaru ke terlama)
        usort($data, function($a, $b) {
            $dateA = strtotime($a['date'] ?? '1970-01-01');
            $dateB = strtotime($b['date'] ?? '1970-01-01');
            return $dateB <=> $dateA; // Descending
        });

        if ($limit && $limit > 0) {
            return array_slice($data, 0, $limit);
        }

        return $data;
    }

    /**
     * Format date for display
     */
    private function formatDisplayDate($dateString)
    {
        try {
            return Carbon::parse($dateString)->format('M d, Y');
        } catch (\Exception $e) {
            return $dateString;
        }
    }

    /**
     * Format chart date (short month year)
     */
    private function formatChartDate($dateString)
    {
        try {
            return Carbon::parse($dateString)->format('M y');
        } catch (\Exception $e) {
            return $dateString;
        }
    }

    /**
     * Format value with + sign and %
     */
    private function formatValue($value)
    {
        try {
            $floatValue = (float) $value;
            $sign = $floatValue > 0 ? '+' : ($floatValue < 0 ? '-' : '');
            return $sign . number_format(abs($floatValue), 2) . '%';
        } catch (\Exception $e) {
            return '0.00%';
        }
    }

    /**
     * Get related indicators (static data from image)
     */
    private function getRelatedIndicators()
    {
        return [
            ['name' => 'Federal Funds Rate', 'value' => '3.88%'],
            ['name' => 'Real GDP Growth', 'value' => '4.30%'],
            ['name' => 'Unemployment Rate', 'value' => '4.60%'],
            ['name' => 'US 10 Year Gov. Bond', 'value' => '4.17%'],
            ['name' => 'Bank Prime Rate', 'value' => '6.75%'],
            ['name' => 'Discount Rate', 'value' => '3.75%'],
            ['name' => 'Retail Sales', 'value' => '0.09%'],
        ];
    }

    /**
     * Prepare monthly data for chart (past X months)
     */
    private function prepareMonthlyData($data, $months = 12)
    {
        $sortedData = $this->sortDataByDate($data, $months);
        
        $labels = [];
        $values = [];
        $formattedValues = [];

        foreach ($sortedData as $item) {
            $labels[] = $this->formatChartDate($item['date']);
            $values[] = (float) $item['value'];
            $formattedValues[] = $this->formatValue($item['value']);
        }

        // Reverse untuk chronological order (oldest to newest untuk chart)
        return [
            'labels' => array_reverse($labels),
            'values' => array_reverse($values),
            'formatted_values' => array_reverse($formattedValues)
        ];
    }

    /**
     * Prepare historical table data
     */
    private function prepareHistoricalTable($data, $limit = 36)
    {
        $sortedData = $this->sortDataByDate($data, $limit);
        $historicalTable = [];

        foreach ($sortedData as $item) {
            $historicalTable[] = [
                'date' => $this->formatDisplayDate($item['date']),
                'value' => $this->formatValue($item['value']),
                'raw_value' => (float) $item['value'],
                'original_date' => $item['date']
            ];
        }

        return $historicalTable;
    }

    /**
     * Prepare yearly comparison (January data only)
     */
    private function prepareYearlyComparison($data)
    {
        $yearlyData = [];
        
        foreach ($data as $item) {
            try {
                $date = Carbon::parse($item['date']);
                if ($date->month == 1) { // January data only
                    $yearlyData[] = [
                        'year' => $date->format('Y'),
                        'value' => (float) $item['value'],
                        'formatted_value' => $this->formatValue($item['value'])
                    ];
                }
            } catch (\Exception $e) {
                continue;
            }
        }
        
        // Sort by year descending
        usort($yearlyData, function($a, $b) {
            return $b['year'] <=> $a['year'];
        });

        return $yearlyData;
    }

    /**
     * Main page - Inflation Rate Dashboard
     */
    public function index()
    {
        try {
            // Baca data dari JSON file
            $jsonData = $this->readJsonFile();
            
            // Get current rate (latest data)
            $currentRate = $this->getCurrentRateData($jsonData);
            
            // Prepare chart data
            $chartData = $this->prepareMonthlyData($jsonData, $this->chartMonths);
            
            // Prepare historical table
            $historicalTable = $this->prepareHistoricalTable($jsonData, $this->tableRows);
            
            // Prepare yearly comparison
            $yearlyComparison = $this->prepareYearlyComparison($jsonData);
            
            // Get related indicators
            $relatedIndicators = $this->getRelatedIndicators();

            // Last updated time
            $lastUpdated = $this->getLastUpdatedTime();

            // Prepare data untuk view
            $viewData = [
                'currentRate' => $currentRate,
                'historicalChart' => $chartData,
                'historicalTable' => $historicalTable,
                'yearlyComparison' => $yearlyComparison,
                'relatedIndicators' => $relatedIndicators,
                'lastUpdated' => $lastUpdated,
                'jsonFilePath' => $this->jsonFilePath,
                'dataCount' => count($jsonData),
                'pageTitle' => 'Inflation Rate Dashboard'
            ];

            // Return view dengan path yang benar
            return view($this->viewPath, $viewData);

        } catch (\Exception $e) {
            // Fallback data jika file tidak ditemukan
            $fallbackData = [
                'currentRate' => null,
                'historicalChart' => [
                    'labels' => [],
                    'values' => [],
                    'formatted_values' => []
                ],
                'historicalTable' => [],
                'yearlyComparison' => [],
                'relatedIndicators' => $this->getRelatedIndicators(),
                'lastUpdated' => 'N/A',
                'error' => $e->getMessage(),
                'jsonFilePath' => $this->jsonFilePath,
                'dataCount' => 0,
                'pageTitle' => 'Inflation Rate - Error'
            ];

            return view($this->viewPath, $fallbackData);
        }
    }

    /**
     * Get current rate data
     */
    private function getCurrentRateData($jsonData)
    {
        $latestData = $this->sortDataByDate($jsonData, 1);
        
        if (empty($latestData)) {
            return null;
        }

        $latest = $latestData[0];
        return [
            'value' => (float) $latest['value'],
            'formatted' => $this->formatValue($latest['value']),
            'date' => Carbon::parse($latest['date'])->format('F Y'),
            'original_date' => $latest['date'],
            'is_positive' => (float) $latest['value'] > 0
        ];
    }

    /**
     * Get last updated time
     */
    private function getLastUpdatedTime()
    {
        if (file_exists($this->jsonFilePath)) {
            $timestamp = filemtime($this->jsonFilePath);
            return date('F d, Y H:i', $timestamp);
        }
        
        return 'N/A';
    }

    /**
     * API: Get historical data
     */
    public function getHistoricalData(Request $request)
    {
        try {
            $jsonData = $this->readJsonFile();
            $limit = $request->get('limit', 36);
            
            $tableData = $this->prepareHistoricalTable($jsonData, $limit);
            
            return response()->json([
                'success' => true,
                'data' => $tableData,
                'count' => count($tableData),
                'timestamp' => now()->toISOString()
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'file_path' => $this->jsonFilePath
            ], 500);
        }
    }

    /**
     * API: Get chart data
     */
    public function getChartData(Request $request)
    {
        try {
            $jsonData = $this->readJsonFile();
            $months = $request->get('months', $this->chartMonths);
            
            $chartData = $this->prepareMonthlyData($jsonData, $months);
            
            return response()->json([
                'success' => true,
                'labels' => $chartData['labels'],
                'values' => $chartData['values'],
                'formatted_values' => $chartData['formatted_values'],
                'months' => $months,
                'timestamp' => now()->toISOString()
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'file_path' => $this->jsonFilePath
            ], 500);
        }
    }

    /**
     * API: Get current rate
     */
    public function getCurrentRate()
    {
        try {
            $jsonData = $this->readJsonFile();
            $currentRate = $this->getCurrentRateData($jsonData);
            
            if (!$currentRate) {
                return response()->json([
                    'success' => false,
                    'message' => 'No data available'
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'data' => $currentRate,
                'timestamp' => now()->toISOString()
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'file_path' => $this->jsonFilePath
            ], 500);
        }
    }

    /**
     * Check file status
     */
    public function checkFileStatus()
    {
        $fileExists = file_exists($this->jsonFilePath);
        
        if ($fileExists) {
            $fileInfo = [
                'exists' => true,
                'path' => $this->jsonFilePath,
                'size' => filesize($this->jsonFilePath),
                'size_formatted' => $this->formatFileSize(filesize($this->jsonFilePath)),
                'modified' => date('Y-m-d H:i:s', filemtime($this->jsonFilePath)),
                'readable' => is_readable($this->jsonFilePath),
                'writable' => is_writable($this->jsonFilePath)
            ];
            
            // Try to read sample data
            try {
                $data = $this->readJsonFile();
                $fileInfo['data_count'] = count($data);
                $fileInfo['sample'] = array_slice($data, 0, 3);
            } catch (\Exception $e) {
                $fileInfo['read_error'] = $e->getMessage();
            }
        } else {
            $fileInfo = [
                'exists' => false,
                'path' => $this->jsonFilePath,
                'error' => 'File not found',
                'alternative_paths' => [
                    storage_path('app/public/inflation_rate.json'),
                    '/var/www/openalgo.ai/storage/app/public/inflation_rate.json'
                ]
            ];
        }
        
        return response()->json($fileInfo);
    }

    /**
     * Format file size
     */
    private function formatFileSize($bytes)
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } else {
            return $bytes . ' bytes';
        }
    }

    /**
     * Refresh data manually
     */
    public function refreshData(Request $request)
    {
        try {
            // Clear cache jika ada
            Cache::forget('inflation_data');
            
            // Baca ulang file untuk validasi
            $jsonData = $this->readJsonFile();
            
            return response()->json([
                'success' => true,
                'message' => 'Data refreshed successfully',
                'data_count' => count($jsonData),
                'file_path' => $this->jsonFilePath,
                'last_modified' => date('Y-m-d H:i:s', filemtime($this->jsonFilePath)),
                'timestamp' => now()->toISOString()
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'file_path' => $this->jsonFilePath
            ], 500);
        }
    }

    /**
     * Get raw JSON data for debugging
     */
    public function debugJson()
    {
        try {
            $jsonData = $this->readJsonFile();
            $sortedData = $this->sortDataByDate($jsonData, 10);
            
            return response()->json([
                'file_info' => [
                    'path' => $this->jsonFilePath,
                    'exists' => file_exists($this->jsonFilePath),
                    'size' => filesize($this->jsonFilePath),
                    'modified' => date('Y-m-d H:i:s', filemtime($this->jsonFilePath))
                ],
                'data_info' => [
                    'total_count' => count($jsonData),
                    'sorted_count' => count($sortedData),
                    'date_range' => [
                        'oldest' => end($jsonData)['date'] ?? 'N/A',
                        'newest' => $jsonData[0]['date'] ?? 'N/A'
                    ]
                ],
                'sample_data' => $sortedData,
                'view_path' => $this->viewPath,
                'timestamp' => now()->toISOString()
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'file_path' => $this->jsonFilePath,
                'view_path' => $this->viewPath
            ], 500);
        }
    }

    /**
     * Test view path
     */
    public function testView()
    {
        // Test apakah view bisa di-load
        try {
            $exists = view()->exists($this->viewPath);
            
            return response()->json([
                'view_path' => $this->viewPath,
                'view_exists' => $exists,
                'full_path' => view()->getFinder()->find($this->viewPath),
                'alternative_paths' => [
                    'alphavantage.inflation.index',
                    'inflation.index',
                    'alphavantage/inflation/index'
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'view_path' => $this->viewPath,
                'view_exists' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}