<?php

namespace App\Repositories;

use App\Models\MdSymbol;

class CSVIPORepository implements IPORepositoryInterface
{
    protected $files = [
        'upcoming'   => 'ipo_upcoming.csv',
        'pricing'    => 'ipo_pricing.csv',
        'filings'    => 'ipo_filings.csv',
        'withdrawn'  => 'ipo_withdrawn.csv',
    ];

    public function getIPOData(): array
    {
        $data = [];

        // Ambil semua ticker dari database
        $existingTickers = MdSymbol::pluck('symbol')->toArray();

        foreach ($this->files as $key => $filename) {
            $path = storage_path("app/public/{$filename}");

            $rows = [];
            $header = [];

            if (file_exists($path) && ($handle = fopen($path, 'r')) !== false) {
                // Baca header
                $header = fgetcsv($handle, 1000, ",");

                while (($row = fgetcsv($handle, 1000, ",")) !== false) {
                    // Buat associative array
                    $assoc = array_combine($header, $row);

                    // Ambil ticker (case insensitive)
                    $ticker = $assoc['Ticker'] ?? $assoc['ticker'] ?? null;

                    // Tambahkan kolom hasLink jika ticker ada di database
                    $assoc['hasLink'] = $ticker && in_array($ticker, $existingTickers);

                    $rows[] = $assoc;
                }
                fclose($handle);
            }

            $data[$key] = [
                'header' => $header,
                'rows'   => $rows,
            ];
        }

        return $data;
    }
}
