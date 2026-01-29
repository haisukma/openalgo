<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Interfaces\StockRTPriceServiceInterface;

class StockRTPriceController extends Controller
{
    protected StockRTPriceServiceInterface $stockService;

    public function __construct(StockRTPriceServiceInterface $stockService)
    {
        $this->stockService = $stockService;
    }

    public function getPrice(Request $request)
    {
        $ticker = strtoupper($request->query('ticker'));

        if (!$ticker) {
            return response()->json(['success' => false, 'message' => 'Ticker is required']);
        }

        $result = $this->stockService->getPrice($ticker);

        return response()->json($result, $result['success'] ? 200 : 500);
    }

    // ✅ TAMBAHKAN METHOD snapshot() INI
    public function snapshot(Request $request)
    {
        $ticker = strtoupper($request->query('ticker'));

        if (!$ticker) {
            return response()->json([
                'success' => false,
                'message' => 'Ticker is required'
            ]);
        }

        try {
            // Panggil method getStockSnapshot dari service
            $result = $this->stockService->getStockSnapshot($ticker);
            
            // Log untuk debugging
            \Log::info('Stock snapshot API called', [
                'ticker' => $ticker,
                'success' => $result['success'] ?? false,
                'has_dividend_yield' => isset($result['data']['dividend_yield'])
            ]);
            
            return response()->json($result);
            
        } catch (\Exception $e) {
            \Log::error('Error in snapshot endpoint for ticker ' . $ticker . ': ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error fetching stock snapshot: ' . $e->getMessage()
            ], 500);
        }
    }

    public function calculate(Request $request)
    {
        $validated = $request->validate([
            'share_price' => 'required|numeric',
            'option_price' => 'required|numeric',
            'strike_price' => 'required|numeric',
            'contracts' => 'required|integer|min:1',
            'investment_amount' => 'nullable|numeric',
        ]);

        $result = $this->stockService->calculateOptionProfit($validated);

        return response()->json(['success' => true, 'result' => $result]);
    }
}