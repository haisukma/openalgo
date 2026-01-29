<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MdSymbol;

class DailyAnalisRatingController extends Controller
{
    public function index()
    {
        // === 1. Baca CSV utama ===
        $file = storage_path('app/public/dailytradingrating_data.csv');
        if (!file_exists($file)) {
            return view('DailyAnalisRating.index', [
                'stocks' => [],
                'error' => 'CSV file not found.'
            ]);
        }

        // Baca CSV - format khusus (transposed)
        $data = $this->readTransposedCSV($file);
        
        \Log::info("Data processed: " . count($data) . " tickers");

        // === 2. Baca tickers.json ===
        $tickersPath = storage_path('app/public/tickers.json');
        $companyMap = [];
        if (file_exists($tickersPath)) {
            $json = json_decode(file_get_contents($tickersPath), true);
            if (isset($json['data']) && is_array($json['data'])) {
                foreach ($json['data'] as $row) {
                    if (isset($row[2]) && isset($row[1])) {
                        $companyMap[trim($row[2])] = trim($row[1]);
                    }
                }
            }
        }

        // === 3. Ambil semua ticker dari database ===
        $existingTickers = MdSymbol::pluck('symbol')->map(function($symbol) {
            return trim($symbol);
        })->toArray();

        // === 4. Process data ===
        $stocks = [];
        $count = 0;

        foreach ($data as $ticker => $item) {
            $rating = $item['analystRatings'] ?? '';
            
            if (empty($ticker) || empty($rating) || $rating === '0') {
                continue;
            }

            $count++;
            
            // Parse nilai dengan safe parsing
            $price = $this->safeParseFloat($item['open'] ?? null);
            $priceTarget = $this->safeParseFloat($item['priceTarget'] ?? null);
            $lynchUpside = $this->safeParseFloat($item['lynchUpside'] ?? null);
            
            // Parse untuk perhitungan
            $eps = $this->safeParseFloat($item['eps'] ?? null);
            $sharesOut = $this->safeParseFloat($item['sharesOut'] ?? null);
            $bvPerShare = $this->safeParseFloat($item['bvPerShare'] ?? null);
            $assets = $this->safeParseFloat($item['assets'] ?? null);
            $revenue = $this->safeParseFloat($item['revenue'] ?? null);
            
            // Hitung metrik dengan validasi
            $roe = null;
            $roa = null;
            $netMargin = null;
            
            if ($bvPerShare !== null && $bvPerShare > 0 && $eps !== null) {
                $roe = ($eps / $bvPerShare) * 100;
            }
            
            $netIncome = null;
            if ($eps !== null && $sharesOut !== null) {
                $netIncome = $eps * $sharesOut;
            }
            
            if ($assets !== null && $assets > 0 && $netIncome !== null) {
                $roa = ($netIncome / $assets) * 100;
            }
            
            if ($revenue !== null && $revenue > 0 && $netIncome !== null) {
                $netMargin = ($netIncome / $revenue) * 100;
            }
            
            // Company name
            $companyName = $companyMap[$ticker] ?? $ticker;
            
            // Check link
            $hasLink = in_array($ticker, $existingTickers);
            
            // Format rating
            $ratingDisplay = $this->formatRating($rating);
            
            $stocks[] = [
                'ticker'       => $ticker,
                'company'      => $companyName,
                'price'        => $price,
                'price_formatted' => $price !== null ? '$' . number_format($price, 2) : '-',
                'rating'       => $ratingDisplay,
                'raw_rating'   => $rating,
                'target_price' => $priceTarget,
                'target_price_formatted' => $priceTarget !== null ? '$' . number_format($priceTarget, 2) : '-',
                'upside'       => $lynchUpside,
                'upside_formatted' => $lynchUpside !== null ? number_format($lynchUpside, 2) . '%' : '-',
                'ROE_%'        => $roe,
                'ROE_formatted' => $roe !== null ? number_format($roe, 2) . '%' : '-',
                'ROA_%'        => $roa,
                'ROA_formatted' => $roa !== null ? number_format($roa, 2) . '%' : '-',
                'NetMargin_%'  => $netMargin,
                'NetMargin_formatted' => $netMargin !== null ? number_format($netMargin, 2) . '%' : '-',
                'date'         => $item['lastReportDate'] ?? '-',
                'hasLink'      => $hasLink,
            ];
            
            // Batasi untuk testing
            if ($count >= 100) {
                break;
            }
        }

        return view('DailyAnalisRating.index', [
            'stocks' => $stocks,
            'total_stocks' => count($stocks),
            'debug' => ['total_tickers_found' => count($data)]
        ]);
    }
    
    /**
     * Baca CSV format transposed (ticker sebagai header)
     */
    private function readTransposedCSV($file)
    {
        $data = [];
        
        if (($handle = fopen($file, "r")) !== FALSE) {
            // Baris 1: Header berisi ticker
            $tickers = fgetcsv($handle);
            
            // Baris 2 dan seterusnya: Data untuk setiap kolom
            $rowIndex = 0;
            while (($row = fgetcsv($handle)) !== FALSE) {
                $fieldName = trim($row[0] ?? '');
                
                // Map data ke setiap ticker
                for ($i = 1; $i < count($row); $i++) {
                    $ticker = trim($tickers[$i] ?? '');
                    if (!empty($ticker) && !empty($fieldName)) {
                        if (!isset($data[$ticker])) {
                            $data[$ticker] = [];
                        }
                        $data[$ticker][$fieldName] = trim($row[$i]);
                    }
                }
                
                $rowIndex++;
            }
            fclose($handle);
            
            \Log::info("Read {$rowIndex} data rows for " . count($data) . " tickers");
        }
        
        return $data;
    }
    
    /**
     * Safe parse float dengan validasi
     */
    private function safeParseFloat($value)
    {
        if (is_null($value) || $value === '' || $value === 'N/A' || $value === 'NA') {
            return null;
        }
        
        // Jika sudah float, return langsung
        if (is_float($value)) {
            return $value;
        }
        
        // Jika sudah integer, convert ke float
        if (is_int($value)) {
            return (float) $value;
        }
        
        // Jika string, bersihkan dan parse
        if (is_string($value)) {
            // Hapus karakter non-numeric kecuali titik dan minus
            $cleaned = preg_replace('/[^0-9\.\-]/', '', $value);
            
            if ($cleaned === '' || !is_numeric($cleaned)) {
                return null;
            }
            
            return (float) $cleaned;
        }
        
        return null;
    }
    
    /**
     * Format rating
     */
    private function formatRating($rating)
    {
        if (is_numeric($rating)) {
            $value = (float) $rating;
            if ($value >= 4.5) return 'STRONG BUY';
            if ($value >= 3.5) return 'BUY';
            if ($value >= 2.5) return 'HOLD';
            if ($value >= 1.5) return 'SELL';
            return 'STRONG SELL';
        }
        
        return strtoupper(trim($rating));
    }
}