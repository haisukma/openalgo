<?php

namespace App\Repositories;

use App\Repositories\Interfaces\EtfRepositoryInterface;
use App\Models\MdSymbol;

class CsvEtfRepository implements EtfRepositoryInterface
{
    protected $file = 'compare_etf_data.csv';

    public function getEtfData(): array
    {
        $path = public_path("storage/{$this->file}");

        if (!file_exists($path)) {
            return [
                'records' => [],
                'message' => 'File tidak ditemukan.'
            ];
        }

        $existingTickers = MdSymbol::pluck('symbol')->toArray();

        $rows = array_map('str_getcsv', file($path));
        $headers = array_map('trim', array_shift($rows));

        $records = array_map(function ($row) use ($headers, $existingTickers) {
            $assoc = array_combine($headers, $row);
            $ticker = $assoc['Ticker'] ?? $assoc['ticker'] ?? null;
            $assoc['hasLink'] = $ticker && in_array($ticker, $existingTickers);
            return $assoc;
        }, $rows);

        return [
            'records' => $records,
            'message' => null
        ];
    }
}
