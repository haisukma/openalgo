<?php

namespace App\Repositories;

use App\Models\MdSymbol;
use App\Repositories\Interfaces\StockSplitRepositoryInterface;

class StockSplitRepository implements StockSplitRepositoryInterface
{
    public function getExistingTickers(): array
    {
        return MdSymbol::pluck('symbol')->toArray();
    }

    public function getStockSplitCsvData(string $path): array
    {
        if (!file_exists($path)) {
            return [];
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (empty($lines)) return [];

        $header = str_getcsv(array_shift($lines));
        $records = [];

        foreach ($lines as $line) {
            $row = str_getcsv($line);

            if (count($row) < count($header)) {
                $row = array_pad($row, count($header), '');
            } elseif (count($row) > count($header)) {
                $row = array_slice($row, 0, count($header));
            }

            $records[] = array_combine($header, $row);
        }

        return $records;
    }
}
