<?php

namespace App\Services;

use App\Services\Interfaces\BuybackServiceInterface;
use App\Models\MdSymbol;

class BuybackService implements BuybackServiceInterface
{
    /**
     * Ambil data buyback dari file CSV dan simbol yang terkait.
     *
     * @return array
     */
    public function getBuybackData(): array
    {
        $path = public_path('storage/buybacks.csv');

        if (!file_exists($path)) {
            return [];
        }

        $file = file_get_contents($path);
        $lines = explode("\n", $file);
        $data = [];

        if (count($lines) > 1) {
            $headers = str_getcsv(array_shift($lines));

            // Ambil semua symbol dari database, buat keyBy 'symbol'
            $symbols = MdSymbol::all()->keyBy('symbol');

            foreach ($lines as $line) {
                if (trim($line) === '') continue;

                $row = str_getcsv($line);

                // Pastikan jumlah kolom sesuai header
                if (count($row) < count($headers)) {
                    $row = array_pad($row, count($headers), '');
                } elseif (count($row) > count($headers)) {
                    $row = array_slice($row, 0, count($headers));
                }

                $rowData = array_combine($headers, $row);

                $tickerString = $rowData['ticker'] ?? null;
                $rowData['market_cap'] = 'N/A';
                $rowData['linked_tickers'] = [];

                if ($tickerString) {
                    // Pisahkan dan trim setiap ticker
                    $tickers = array_map('trim', explode(',', $tickerString));

                    $foundSymbol = null;

                    foreach ($tickers as $ticker) {
                        if (isset($symbols[$ticker])) {
                            $rowData['linked_tickers'][] = $ticker;

                            // Ambil market cap hanya dari ticker pertama yang valid
                            if (!$foundSymbol) {
                                $foundSymbol = $symbols[$ticker];
                            }
                        }
                    }

                    // Set market cap jika ditemukan simbol valid
                    if ($foundSymbol) {
                        $marketCap = $foundSymbol->getMarketCap();
                        $rowData['market_cap'] = $this->formatMarketCap($marketCap) ?: 'N/A';
                    }
                }

                $data[] = $rowData;
            }
        }

        return $data;
    }

    /**
     * Format market cap ke bentuk M / B / angka biasa
     */
    private function formatMarketCap($marketCap)
    {
        if (is_numeric($marketCap)) {
            if ($marketCap >= 1_000_000_000) {
                return '$' . number_format($marketCap / 1_000_000_000, 2) . 'B';
            } elseif ($marketCap >= 1_000_000) {
                return '$' . number_format($marketCap / 1_000_000, 2) . 'M';
            } else {
                return '$' . number_format($marketCap, 2);
            }
        }

        return 'N/A';
    }
}
