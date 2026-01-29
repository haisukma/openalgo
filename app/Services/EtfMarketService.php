<?php

namespace App\Services;

use App\Services\Interfaces\EtfMarketServiceInterface;
use App\Repositories\Interfaces\EtfMarketRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EtfMarketService implements EtfMarketServiceInterface
{
    protected EtfMarketRepositoryInterface $repository;

    public function __construct(EtfMarketRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getMarketData(
        string $type,
        ?string $search,
        string $sort,
        string $dir,
        int $perPage
    ): LengthAwarePaginator {

        return match ($type) {
            'gainers' => $this->repository->getTopGainers($search, $sort, $dir, $perPage),
            'losers' => $this->repository->getTopLosers($search, $sort, $dir, $perPage),
            'most-active' => $this->repository->getMostActive($search, $sort, $dir, $perPage),
            '52w-high' => $this->repository->get52WeekHigh($search, $sort, $dir, $perPage),
            '52w-low' => $this->repository->get52WeekLow($search, $sort, $dir, $perPage),
            'unusual-volume' => $this->repository->getUnusualVolume($search, $sort, $dir, $perPage),
            default => $this->repository->getTopGainers($search, $sort, $dir, $perPage),
        };
    }
}
