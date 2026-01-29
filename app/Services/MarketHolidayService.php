<?php

namespace App\Services;

use App\Repositories\MarketHolidayRepository;

class MarketHolidayService
{
    protected $repository;

    public function __construct(MarketHolidayRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Ambil dan group holidays berdasarkan tahun
     */
    public function getGroupedHolidays(): array
    {
        $holidays = $this->repository->fetchHolidays('US');

        $grouped = [];
        foreach ($holidays as $item) {
            $year = substr($item['atDate'], 0, 4);
            $grouped[$year]['header'] = ['Date', 'Event Name', 'Trading Hours'];
            $grouped[$year]['rows'][] = [
                $item['atDate'],
                $item['eventName'],
                $item['tradingHour'] ?: '-',
            ];
        }

        return $grouped;
    }
}
