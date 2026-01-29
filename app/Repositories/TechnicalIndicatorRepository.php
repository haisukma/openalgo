<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Repositories\Interfaces\TechnicalIndicatorRepositoryInterface;
use App\Services\AlphaVantageClient; // pakai client milikmu

final class TechnicalIndicatorRepository implements TechnicalIndicatorRepositoryInterface
{
    public function __construct(private readonly AlphaVantageClient $av) {}

    public function vwap(string $symbol, string $interval = '15min'): array
    {
        return $this->av->vwap($symbol, $interval);
    }

    public function macd(string $symbol, string $interval = 'daily', string $seriesType = 'open'): array
    {
        return $this->av->macd($symbol, $interval, $seriesType);
    }

    public function rsi(string $symbol, string $interval = 'weekly', int $period = 10, string $seriesType = 'open'): array
    {
        return $this->av->rsi($symbol, $interval, $period, $seriesType);
    }

    public function bbands(string $symbol, string $interval = 'weekly', int $period = 5, string $seriesType = 'close', int $nbup = 3, int $nbdn = 3): array
    {
        return $this->av->bbands($symbol, $interval, $period, $seriesType, $nbup, $nbdn);
    }
}
