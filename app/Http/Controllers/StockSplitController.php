<?php

namespace App\Http\Controllers;

use App\Services\StockSplitService;
use App\Models\MdSymbol;

class StockSplitController extends Controller
{
    protected $service;

    public function __construct(StockSplitService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        /*
        |--------------------------------------------------------------------------
        | Ambil data stock split dari service
        |--------------------------------------------------------------------------
        */
        $path = storage_path('app/public/stock_splits_edgar.csv');
        $splits = $this->service->getStockSplits($path);

        /*
        |--------------------------------------------------------------------------
        | Ambil semua ticker dari upcoming + history
        |--------------------------------------------------------------------------
        | Asumsi struktur:
        | $row['ticker'] atau $row['Ticker']
        |--------------------------------------------------------------------------
        */
        $symbols = collect($splits)
            ->flatMap(fn ($group) => $group ?? [])
            ->pluck('ticker') // sesuaikan key jika 'Ticker'
            ->filter()
            ->map(fn ($s) => strtoupper(trim($s)))
            ->unique()
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Ambil ticker yang ADA di md_symbols
        |--------------------------------------------------------------------------
        */
        $symbolSet = MdSymbol::query()
            ->whereIn('symbol', $symbols)
            ->pluck('symbol')
            ->map(fn ($s) => strtoupper($s))
            ->flip(); // lookup set

        /*
        |--------------------------------------------------------------------------
        | Inject flag has_symbol ke setiap row
        |--------------------------------------------------------------------------
        */
        $splits = collect($splits)->map(function ($group) use ($symbolSet) {
            return collect($group)->map(function ($row) use ($symbolSet) {
                $ticker = isset($row['ticker'])
                    ? strtoupper(trim($row['ticker']))
                    : null;

                // FLAG UNTUK VIEW
                $row['has_symbol'] = $ticker && isset($symbolSet[$ticker]);

                return $row;
            });
        });

        /*
        |--------------------------------------------------------------------------
        | Render view
        |--------------------------------------------------------------------------
        */
        return view('stocksplits.index', [
            'upcoming' => $splits['upcoming'] ?? collect(),
            'history'  => $splits['history'] ?? collect(),
        ]);
    }
}
