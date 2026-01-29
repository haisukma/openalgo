<?php

namespace App\Repositories;

use App\Repositories\Interfaces\ScreenerRepositoryInterface;
use App\Models\MdSymbol;

class ScreenerRepository implements ScreenerRepositoryInterface
{
    public function getAll(): array
    {
        $file = storage_path('app/public/stockscreener.csv');
        
        if (!file_exists($file)) {
            return [];
        }

        $handle = fopen($file, 'r');
        $headers = fgetcsv($handle);

        if ($headers === false) {
            fclose($handle);
            return [];
        }

        $rows = [];

        while (($data = fgetcsv($handle)) !== false) {
            $rows[] = $data;
        }

        fclose($handle);

        $existingTickers = MdSymbol::pluck('symbol')->toArray();

        // Proses rows dan tambahkan kolom 'hasLink'
        $records = array_map(function ($row) use ($headers, $existingTickers) {
            $assoc = array_combine($headers, $row);
            $ticker = $assoc['Ticker'] ?? $assoc['ticker'] ?? null;
            $assoc['hasLink'] = $ticker && in_array($ticker, $existingTickers);
            return $assoc;
        }, $rows);

        return $records;
    }
}
