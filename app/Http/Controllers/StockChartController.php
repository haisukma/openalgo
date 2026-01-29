<?php

namespace App\Http\Controllers;

use App\Services\StockChartService;

class StockChartController extends Controller
{
    private $stockChartService;

    public function __construct(StockChartService $stockChartService)
    {
        $this->stockChartService = $stockChartService;
    }

    public function index($symbol)  // Terima parameter symbol dari URL
    {
        $interval = '5min';  // Interval data (bisa disesuaikan)

        // Mendapatkan data harga saham dari service dengan symbol yang diterima
        $stockData = $this->stockChartService->getStockData($symbol, $interval);

        // Jika ada error dari API
        if (isset($stockData['error'])) {
            return view('alphavantage.company_chart.show', ['error' => $stockData['error']]);
        }

        // Mengirimkan data harga saham ke view
       return view('alphavantage.company_chart.show', [
    'symbol' => $symbol,
    'dates' => $stockData['dates'],
    'closePrices' => $stockData['closePrices'],
    'activeTab' => 'chart', // 🔥 untuk menandai tab aktif di layout
    'company' => [
        'symbol' => strtoupper($symbol),
        'name' => strtoupper($symbol), // bisa nanti diganti real company name kalau ada
    ],
]);
    }
}
