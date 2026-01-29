<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\MdSymbol;

class StockCompareController extends Controller
{
    public function index(Request $request)
    {
        $path = storage_path('app/public/stockanalysis_screener.csv');

        $records = [];
        $sectors = [];

        // Ambil semua ticker valid dari database
        $existingTickers = MdSymbol::pluck('symbol')->toArray();

        if (!file_exists($path)) {
            Log::warning("CSV file not found at path: {$path}");
            return view('stock-compare.compare', [
                'records' => [],
                'sectors' => [],
                'selectedSector' => '',
                'selectedTickers' => [],
            ]);
        }

        if (($handle = fopen($path, 'r')) !== false) {
            $header = fgetcsv($handle, 0, ",");

            while (($row = fgetcsv($handle, 0, ",")) !== false) {
                $record = array_combine($header, $row);

                // Validasi dasar sebelum push
                if (!isset($record['sector']) || !isset($record['ticker'])) {
                    continue;
                }

                // Tambahkan hasLink berdasarkan ticker
                $record['hasLink'] = in_array($record['ticker'], $existingTickers);

                $records[] = $record;

                if (!in_array($record['sector'], $sectors)) {
                    $sectors[] = $record['sector'];
                }
            }

            fclose($handle);
        }

        // Ambil filter dari query string
        $sectorFilter = $request->input('sector');
        $tickerFilter = $request->input('tickers'); // comma-separated string

        // Filter by sector
        if (!empty($sectorFilter)) {
            $records = array_filter($records, function ($r) use ($sectorFilter) {
                return isset($r['sector']) && $r['sector'] === $sectorFilter;
            });
        }

        // Filter by tickers
        if (!empty($tickerFilter)) {
            $tickers = is_array($tickerFilter)
                ? $tickerFilter
                : explode(',', $tickerFilter);

            $tickers = array_map('trim', $tickers);

            $records = array_filter($records, function ($r) use ($tickers) {
                return isset($r['ticker']) && in_array($r['ticker'], $tickers);
            });
        }

        return view('stock-compare.compare', [
            'records' => array_values($records),
            'sectors' => $sectors,
            'selectedSector' => $sectorFilter ?? '',
            'selectedTickers' => $tickerFilter ?? [],
        ]);
    }
}
