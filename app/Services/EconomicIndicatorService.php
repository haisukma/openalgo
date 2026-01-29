<?php

namespace App\Services;

use App\Repositories\Interfaces\EconomicIndicatorRepositoryInterface;

class EconomicIndicatorService
{
    protected EconomicIndicatorRepositoryInterface $repo;

    public function __construct(EconomicIndicatorRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function getIndicators(): array
    {
        $federalFunds  = $this->repo->getSeriesLatest('FEDFUNDS');
        $discountRate  = $this->repo->getSeriesLatest('DISRATE');
        $bankPrimeRate = $this->repo->getSeriesLatest('PRIME');
        $cpi           = $this->repo->getSeriesLatest('CPIAUCSL');
        $unrate        = $this->repo->getSeriesLatest('UNRATE');
        $retailSales   = $this->repo->getSeriesLatest('RSAFS');

        // GDP growth
        $gdpObs = $this->repo->getGdpSeries('GDP');
        $realGdpGrowth = null;
        if (count($gdpObs) >= 2) {
            $current = (float) $gdpObs[0]['value'];
            $prev    = (float) $gdpObs[1]['value'];
            if ($prev != 0) $realGdpGrowth = (($current - $prev) / $prev) * 100;
        }

        // Treasury yields
        $tenors = [
            '1M'  => 'DGS1MO',
            '3M'  => 'DGS3MO',
            '6M'  => 'DGS6MO',
            '1Y'  => 'DGS1',
            '2Y'  => 'DGS2',
            '5Y'  => 'DGS5',
            '10Y' => 'DGS10',
            '20Y' => 'DGS20',
            '30Y' => 'DGS30',
        ];

        $treasury = [];
        foreach ($tenors as $label => $seriesId) {
            $treasury[$label] = $this->repo->getSeriesLatest($seriesId, 'd');
        }

        return compact(
            'federalFunds', 'discountRate', 'bankPrimeRate',
            'cpi', 'unrate', 'realGdpGrowth', 'retailSales', 'treasury'
        );
    }
}
