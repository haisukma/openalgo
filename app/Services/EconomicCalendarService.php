<?php

namespace App\Services;

use App\Repositories\Interfaces\EconomicCalendarRepositoryInterface;
use App\Services\Interfaces\EconomicCalendarServiceInterface;

class EconomicCalendarService implements EconomicCalendarServiceInterface
{
    protected $repository;

    public function __construct(EconomicCalendarRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getCalendarData(): array
    {
        $data = $this->repository->getEconomicCalendar();

        // Kalau perlu ada tambahan filter / sorting bisa di sini
        return $data;
    }
}
