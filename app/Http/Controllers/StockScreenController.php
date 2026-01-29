<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Interfaces\StockScreenServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class StockScreenController extends Controller
{
    protected $stockService;

    public function __construct(StockScreenServiceInterface $stockService)
    {
        $this->stockService = $stockService;
    }

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'sector', 'min_market_cap', 'min_volume', 'price_change']);
        
        $stocks = $this->stockService->getAllStocks($filters);
        $sectors = $this->stockService->getSectors();
        
        // Top movers untuk sidebar
        $topGainers = $this->stockService->getTopGainers(5);
        $topLosers = $this->stockService->getTopLosers(5);
        $mostActive = $this->stockService->getMostActive(5);
        
        return view('stocks.index', compact('stocks', 'sectors', 'filters', 'topGainers', 'topLosers', 'mostActive'));
    }

    public function show(string $symbol): View
    {
        $stock = $this->stockService->getStockBySymbol($symbol);
        
        if (!$stock) {
            abort(404, 'Stock not found');
        }
        
        return view('stocks.show', compact('stock'));
    }

    public function gainers(): View
    {
        $stocks = $this->stockService->getTopGainers(50);
        
        return view('stocks.movers', [
            'stocks' => $stocks,
            'title' => 'Top Gainers',
            'type' => 'gainers'
        ]);
    }

    public function losers(): View
    {
        $stocks = $this->stockService->getTopLosers(50);
        
        return view('stocks.movers', [
            'stocks' => $stocks,
            'title' => 'Top Losers',
            'type' => 'losers'
        ]);
    }

    public function active(): View
    {
        $stocks = $this->stockService->getMostActive(50);
        
        return view('stocks.movers', [
            'stocks' => $stocks,
            'title' => 'Most Active',
            'type' => 'active'
        ]);
    }

    public function sector(string $sector): View
    {
        // Implement jika perlu
        return view('stocks.sector', compact('sector'));
    }

    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:1|max:10'
        ]);
        
        // Implement search
        return response()->json([]);
    }
}