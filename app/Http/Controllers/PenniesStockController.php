<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\PennyStockServiceInterface;
use App\Models\MdSymbol;
use Illuminate\Http\Request;

class PenniesStockController extends Controller
{
    private PennyStockServiceInterface $pennyStockService;

    public function __construct(PennyStockServiceInterface $pennyStockService)
    {
        $this->pennyStockService = $pennyStockService;
    }

    public function index(Request $request)
    {
        $limit = (int) $request->get('limit', 50);
        $sort  = $request->get('sort', 'recent');

        /*
        |--------------------------------------------------
        | Ambil data penny stocks dari service
        |--------------------------------------------------
        */
        $stocks = collect(
            $this->pennyStockService->getAllStocks($limit, $sort)
        );

        $stats = $this->pennyStockService->getFileStats();

        /*
        |--------------------------------------------------
        | Kumpulkan ticker (symbol) dari data penny stocks
        |--------------------------------------------------
        */
        $symbols = $stocks
            ->pluck('ticker')
            ->filter()
            ->map(fn ($s) => strtoupper(trim($s)))
            ->unique()
            ->values();

        /*
        |--------------------------------------------------
        | Ambil symbol yang ADA di md_symbols
        | (overview optional, tinggal tambah whereHas)
        |--------------------------------------------------
        */
        $existingSymbols = MdSymbol::query()
            ->whereIn('symbol', $symbols)
            ->pluck('symbol')
            ->map(fn ($s) => strtoupper($s))
            ->flip(); // lookup set

        /*
        |--------------------------------------------------
        | Inject FLAG has_symbol ke setiap row
        |--------------------------------------------------
        */
        $stocks = $stocks
            ->map(function ($row) use ($existingSymbols) {
                $ticker = isset($row['ticker'])
                    ? strtoupper(trim($row['ticker']))
                    : null;

                $row['has_symbol'] = $ticker && isset($existingSymbols[$ticker]);

                return $row;
            })
            ->values()
            ->all();

        /*
        |--------------------------------------------------
        | Render view
        |--------------------------------------------------
        */
        return view('penniesstock.index', [
            'stockData'   => $stocks,
            'fileStats'   => $stats,
            'totalStocks' => count($stocks),
            'lastUpdated' => $stats['last_modified'] ?? null,
            'csvPath'     => $stats['path'] ?? null,
        ]);
    }

    public function exportCsv()
    {
        $csvContent = $this->pennyStockService->exportAsCsv();
        $filename = 'penny_stocks_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(
            fn () => print $csvContent,
            $filename,
            ['Content-Type' => 'text/csv']
        );
    }

    public function refresh(Request $request)
    {
        $limit = (int) $request->get('limit', 50);

        $stocks = $this->pennyStockService->getAllStocks($limit, 'recent');

        return response()->json([
            'success'   => true,
            'data'      => $stocks,
            'total'     => count($stocks),
            'timestamp' => now()->toDateTimeString(),
        ]);
    }

    public function getStats()
    {
        return response()->json([
            'success' => true,
            'stats'   => $this->pennyStockService->getFileStats(),
        ]);
    }
}
