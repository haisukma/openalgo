<?php

namespace App\Repositories;

use App\Repositories\Interfaces\AirtableRepositoryInterface;

class AirtableRepository implements AirtableRepositoryInterface
{
    protected $filePath;

    public function __construct()
    {
        $this->filePath = storage_path('app/public/airtable_data.csv');
    }

    public function getAll(): array
    {
        if (!file_exists($this->filePath)) {
            return [];
        }

        $file = new \SplFileObject($this->filePath);
        $file->setFlags(\SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY);
        $file->setCsvControl(',', '"');

        $header = null;
        $data = [];

        foreach ($file as $row) {
            if ($row === [null] || $row === false) {
                continue; // skip empty lines
            }

            // Bersihkan karakter aneh dari setiap kolom di row
            $row = array_map(function ($value) {
                return trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $value));
            }, $row);

            if (!$header) {
                $header = $row;
                continue;
            }

            if (count($row) !== count($header)) {
                // Optional: Log baris yang malformed untuk debugging
                logger()->warning('Skipped CSV row due to column count mismatch', [
                    'expected' => count($header),
                    'actual' => count($row),
                    'row' => $row,
                ]);
                continue;
            }

            $item = array_combine($header, $row);

            // Contoh debug untuk tanggal 10/17/2025
            if (($item['Name'] ?? '') === '10/17/2025') {
                logger()->info('Found 10/17/2025 trade:', $item);
            }

            $data[] = $item;
        }

        return $data;
    }
}
