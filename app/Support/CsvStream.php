<?php

namespace App\Support;

use Illuminate\Support\LazyCollection;

class CsvStream
{
    /** Baca CSV header-based, return LazyCollection<array<string,string>> */
    public static function read(string $path, string $delimiter = ','): LazyCollection
    {
        return LazyCollection::make(function () use ($path, $delimiter) {
            $h = fopen($path, 'r');
            if (!$h) {
                // stop generator
                return;
            }

            $headers = null;
            while (($row = fgetcsv($h, 0, $delimiter)) !== false) {
                if ($headers === null) {
                    $headers = $row;
                    continue;
                }
                $assoc = [];
                foreach ($headers as $i => $key) {
                    $assoc[$key] = $row[$i] ?? null;
                }
                yield $assoc;
            }
            fclose($h);
        });
    }
}
