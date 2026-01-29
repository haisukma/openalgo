<?php

namespace App\Services\Interfaces;

interface OpenInterestServiceInterface
{
    public function getOverview(string $symbol);
    public function getHistoricalVolatility(string $symbol);
}
