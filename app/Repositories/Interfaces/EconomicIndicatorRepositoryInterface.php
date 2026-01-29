<?php

namespace App\Repositories\Interfaces;

interface EconomicIndicatorRepositoryInterface
{
    public function getSeriesLatest(string $seriesId, string $frequency = 'm'): ?float;

    public function getGdpSeries(string $seriesId): array;
}
