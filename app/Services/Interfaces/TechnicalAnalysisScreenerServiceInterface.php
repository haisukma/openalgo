<?php

namespace App\Services\Interfaces;

interface TechnicalAnalysisScreenerServiceInterface
{
    public function getScreenerData(array $filters = [], int $perPage = 20);
}
