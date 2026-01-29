<?php

namespace App\Services;

use App\Services\Interfaces\PennyScreenerServiceInterface;
use App\Repositories\Interfaces\PennyScreenerRepositoryInterface;
use Illuminate\Support\Facades\Cache;

class PennyScreenerService implements PennyScreenerServiceInterface
{
    protected $repository;

    public function __construct(PennyScreenerRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

   public function getPennyStocks(): array
{
    return Cache::remember('penny_screener_data', 300, function () {
        $tickers = collect($this->repository->getAllListedTickers())->shuffle()->take(20);
        $results = [];

        foreach ($tickers as $t) {
            try {
                $details = $this->repository->fetchStockDetails($t);
                if ($details) $results[] = $details;
            } catch (\Throwable $e) {
                continue;
            }
        }

        return $results;
    });

    }
}
