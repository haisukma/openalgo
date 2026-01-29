<?php

namespace App\Services\Interfaces;

interface CompanyStatisticsServiceInterface
{
    public function get(string $symbol): array;
}
