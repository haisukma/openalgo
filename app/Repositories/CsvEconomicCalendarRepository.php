<?php

namespace App\Repositories;

use App\Repositories\Interfaces\EconomicCalendarRepositoryInterface;

class CsvEconomicCalendarRepository implements EconomicCalendarRepositoryInterface
{
    protected $file = 'economic_calendar.csv';

   public function getEconomicCalendar(): array
{
    $path = storage_path("app/public/{$this->file}");

    $rows = [];
    $header = [];

    if (file_exists($path) && ($handle = fopen($path, 'r')) !== false) {
        $header = fgetcsv($handle, 1000, ",");
        while (($row = fgetcsv($handle, 1000, ",")) !== false) {
            $rows[] = array_combine($header, $row);
        }
        fclose($handle);
    }

    return [
        'economic' => [
            'header' => $header,
            'rows'   => $rows,
        ],
    ];
}
}
