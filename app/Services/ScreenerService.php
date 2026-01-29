<?php
namespace App\Services;

use App\Services\Interfaces\ScreenerServiceInterface;
use App\Repositories\Interfaces\ScreenerRepositoryInterface;

class ScreenerService implements ScreenerServiceInterface
{
    protected ScreenerRepositoryInterface $repository;

    public function __construct(ScreenerRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getFilteredStocks(int $minScore = 0): array
    {
        $data = $this->repository->getAll();

        $filtered = array_filter($data, function($item) use ($minScore) {
            return isset($item['Smart Score']) && intval($item['Smart Score']) >= $minScore;
        });

        return array_values($filtered);
    }
}
