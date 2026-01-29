<?php

namespace App\Repositories;

use App\Repositories\Interfaces\EconomicIndicatorRepositoryInterface;
use App\Services\FredService;

class EconomicIndicatorRepository implements EconomicIndicatorRepositoryInterface
{
    protected FredService $fred;

    public function __construct(FredService $fred)
    {
        $this->fred = $fred;
    }

    public function getSeriesLatest(string $seriesId, string $frequency = 'm'): ?float
    {
        $res = $this->fred->getSeriesObservations($seriesId, [
            'frequency'  => $frequency,
            'sort_order' => 'desc',
            'limit'      => 1,
            'file_type'  => 'json',
        ]);

        return isset($res['observations'][0]['value'])
            ? (float) $res['observations'][0]['value']
            : null;
    }

    public function getGdpSeries(string $seriesId): array
    {
        $res = $this->fred->getSeriesObservations($seriesId, [
            'frequency'  => 'q',
            'sort_order' => 'desc',
            'limit'      => 2,
            'file_type'  => 'json',
        ]);

        return $res['observations'] ?? [];
    }
}
