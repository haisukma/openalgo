<?php

namespace App\Http\Controllers;

use App\Models\MdSymbol;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DividendCalendarController extends Controller
{
    public function index(Request $request)
    {
        $horizon       = $request->query('horizon', '3month');
        $days          = (int) $request->query('days', 14);
        $selectedDate  = $request->query('date');

        // Baca data HANYA dari file JSON
        $jsonPath = '/var/www/openalgo.ai/storage/app/public/dividend_calendar.json';
        $jsonData = [];
        $allJsonData = [];
        $jsonDateGroups = [];
        
        // Ambil semua simbol dari database untuk lookup cepat
        $dbSymbols = MdSymbol::pluck('symbol')
            ->map(fn ($s) => strtoupper(trim($s)))
            ->toArray();
        $symbolLookup = array_flip($dbSymbols); // ['AAPL' => true, 'GOOGL' => true, ...]
        
        if (file_exists($jsonPath)) {
            $jsonContent = file_get_contents($jsonPath);
            $data = json_decode($jsonContent, true);
            $jsonData = $data['items'] ?? [];
            
            // Ambil semua simbol dari data JSON
            $symbols = collect($jsonData)
                ->pluck('symbol')
                ->filter()
                ->map(fn ($s) => strtoupper(trim($s)))
                ->unique()
                ->values();

            // Cek simbol mana yang ada di database dan memiliki overview
            $overviewSymbols = MdSymbol::query()
                ->whereIn('symbol', $symbols)
                ->whereHas('overview')
                ->pluck('symbol')
                ->map(fn ($s) => strtoupper(trim($s)))
                ->flip(); // set: ['AAPL' => true, 'GOOGL' => true, ...]

            // Format SEMUA data JSON untuk tabel
            foreach ($jsonData as $jsonItem) {
                $symbol = $jsonItem['symbol'] ?? null;
                $symbolUpper = $symbol ? strtoupper(trim($symbol)) : null;
                
                $hasLink = isset($symbolLookup[$symbolUpper]); // Ada di database
                $hasOverview = isset($overviewSymbols[$symbolUpper]); // Ada overview
                
                // Format Dividend Yield ke 2 digit
                $dividendYield = $jsonItem['dividend_yield'] ?? null;
                if ($dividendYield && is_numeric($dividendYield)) {
                    $dividendYield = number_format((float)$dividendYield, 2);
                }
                
                // Format Dividend Amount ke 2 digit
                $dividendAmount = $jsonItem['dividend_amount'] ?? null;
                if ($dividendAmount && is_numeric($dividendAmount)) {
                    $dividendAmount = number_format((float)$dividendAmount, 2);
                }
                
                $formattedItem = [
                    'symbol'            => $symbol,
                    'symbol_upper'      => $symbolUpper,
                    'dividend_yield'    => $dividendYield, // Sudah diformat
                    'analyst_consensus' => $jsonItem['analyst_consensus'] ?? '—',
                    'smart_score'       => $jsonItem['smart_score'] ?? '—',
                    'dividend_amount'   => $dividendAmount, // Sudah diformat
                    'payment_date'      => $jsonItem['payment_date'] ?? '—',
                    'payout_ratio'      => $jsonItem['payout_ratio'] ?? null,
                    'company'           => $jsonItem['company'] ?? null,
                    'market_cap'        => $jsonItem['market_cap'] ?? null,
                    'ex_dividend_date'  => $jsonItem['ex_dividend_date'] ?? null,
                    'from_json'         => true,
                    'has_link'          => $hasLink, // Flag untuk link ke company overview
                    'has_overview'      => $hasOverview, // Flag apakah ada overview di database
                    'link'              => $hasLink ? route('companyoverview.show', $symbolUpper) : null,
                ];
                
                $allJsonData[] = $formattedItem;
                
                // Buat groups untuk chips tanggal (hanya dari JSON)
                $date = $jsonItem['ex_dividend_date'] ?? null;
                if ($date && $date !== 'N/A' && $date !== '—') {
                    if (!isset($jsonDateGroups[$date])) {
                        $jsonDateGroups[$date] = [];
                    }
                    $jsonDateGroups[$date][] = [
                        'symbol' => $jsonItem['symbol'] ?? null,
                        'company' => $jsonItem['company'] ?? null,
                        'has_link' => $hasLink,
                        'has_overview' => $hasOverview,
                    ];
                }
            }
            
            // Sort tanggal
            ksort($jsonDateGroups);
        }

        // Tentukan tanggal yang dipilih
        if (!$selectedDate && !empty($jsonDateGroups)) {
            $today   = now()->toDateString();
            $nearest = collect(array_keys($jsonDateGroups))
                ->first(fn($d) => $d >= $today);
            $selectedDate = $nearest ?? array_key_last($jsonDateGroups);
        }

        // Filter data untuk tanggal yang dipilih (HANYA dari JSON)
        $rowsFiltered = [];
        if ($selectedDate) {
            $rowsFiltered = array_filter($allJsonData, function($item) use ($selectedDate) {
                return ($item['ex_dividend_date'] ?? null) === $selectedDate;
            });
            $rowsFiltered = array_values($rowsFiltered); // Reset keys
        } else {
            // Jika tidak ada tanggal yang dipilih, tampilkan SEMUA data JSON
            $rowsFiltered = $allJsonData;
        }

        return view('market.dividend_calendar', [
            'rows'         => $rowsFiltered,  // Data yang difilter tanggal
            'allJsonData'  => $allJsonData,   // SEMUA data dari JSON
            'dateGroups'   => $jsonDateGroups, // Groups HANYA dari JSON
            'selectedDate' => $selectedDate,
            'headerDate'   => now()->format('M j, Y'),
            'horizon'      => $horizon,
            'days'         => $days,
            'overviewCount' => isset($overviewSymbols) ? count($overviewSymbols) : 0,
            'totalSymbols' => isset($symbols) ? count($symbols) : 0,
            'dbSymbolsCount' => count($symbolLookup),
        ]);
    }
}