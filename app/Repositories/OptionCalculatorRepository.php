<?php

namespace App\Repositories;

use App\Repositories\Interfaces\OptionCalculatorRepositoryInterface;
use Illuminate\Support\Facades\Log;

class OptionCalculatorRepository implements OptionCalculatorRepositoryInterface
{
    protected string $csvPath;

    public function __construct()
    {
        $this->csvPath = storage_path('app/public/filtered_profuds_psdlyhld.csv');
    }

    public function getAllTickers(): array
    {
        $tickers = [];

        if (!file_exists($this->csvPath)) {
            Log::error("CSV not found at: {$this->csvPath}");
            return $tickers;
        }

        if (($handle = fopen($this->csvPath, 'r')) !== false) {
            $header = null;

            // Cari baris header
            while (($row = fgetcsv($handle)) !== false) {
                $trimmed = array_map('trim', $row);
                if (count(array_filter($trimmed)) === 0) continue;

                if (in_array('Fund Ticker', $trimmed) || in_array('FundTicker', $trimmed)) {
                    $header = $trimmed;
                    break;
                }
            }

            if ($header === null) {
                fclose($handle);
                Log::error("Header not found in CSV");
                return $tickers;
            }

            $fundTickerIndex = array_search('Fund Ticker', $header);
            $secTickerIndex  = array_search('Security Ticker', $header);
            if ($secTickerIndex === false) {
                $secTickerIndex = array_search('SecurityTicker', $header);
            }

            while (($row = fgetcsv($handle)) !== false) {
                if (!is_array($row)) continue;
                $row = array_map(fn($v) => is_string($v) ? trim($v, "\"' ") : $v, $row);

                $ticker = null;
                if ($secTickerIndex !== false && isset($row[$secTickerIndex])) {
                    $ticker = trim($row[$secTickerIndex]);
                }

                if (empty($ticker)) continue;
                $ticker = strtoupper($ticker);

                if (!in_array($ticker, $tickers)) {
                    $tickers[] = $ticker;
                }
            }

            fclose($handle);
        }

        sort($tickers);
        return $tickers;
    }
}
