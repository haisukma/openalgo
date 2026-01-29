<?php

namespace App\Http\Controllers;

use App\Services\IPOServiceInterface;
use App\Models\MdSymbol;

class IPOController extends Controller
{
    protected $ipoService;

    public function __construct(IPOServiceInterface $ipoService)
    {
        $this->ipoService = $ipoService;
    }

    public function index()
    {
        /*
        |--------------------------------------------------------------------------
        | Ambil data IPO
        |--------------------------------------------------------------------------
        */
        $data = $this->ipoService->getAllIPOData();

        /*
        |--------------------------------------------------------------------------
        | Ambil semua ticker dari data IPO (flatten semua tab)
        |--------------------------------------------------------------------------
        */
        $symbols = collect($data ?? [])
            ->flatMap(fn ($group) => $group['rows'] ?? [])
            ->pluck('Ticker')
            ->filter()
            ->map(fn ($s) => strtoupper(trim($s)))
            ->unique()
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Ambil ticker yang ADA di md_symbols (TANPA cek overview)
        |--------------------------------------------------------------------------
        */
        $symbolSet = MdSymbol::query()
            ->whereIn('symbol', $symbols)
            ->pluck('symbol')
            ->map(fn ($s) => strtoupper($s))
            ->flip(); // lookup set

        /*
        |--------------------------------------------------------------------------
        | Inject flag has_overview (sebenarnya: has_symbol)
        |--------------------------------------------------------------------------
        */
        $data = collect($data ?? [])
            ->map(function ($group) use ($symbolSet) {
                $group['rows'] = collect($group['rows'] ?? [])
                    ->map(function ($row) use ($symbolSet) {
                        $ticker = isset($row['Ticker'])
                            ? strtoupper(trim($row['Ticker']))
                            : null;

                        // LINK SELAMA ADA DI md_symbols
                        $row['has_overview'] = $ticker && isset($symbolSet[$ticker]);

                        return $row;
                    })
                    ->values()
                    ->all();

                return $group;
            })
            ->all();

        return view('ipo.index', compact('data'));
    }
}
