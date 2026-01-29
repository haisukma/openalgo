<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

interface TechnicalIndicatorRepositoryInterface
{
    public function vwap(string $symbol, string $interval = '15min'): array;
    public function macd(string $symbol, string $interval = 'daily', string $seriesType = 'open'): array;
    public function rsi(string $symbol, string $interval = 'weekly', int $period = 10, string $seriesType = 'open'): array;
    public function bbands(string $symbol, string $interval = 'weekly', int $period = 5, string $seriesType = 'close', int $nbup = 3, int $nbdn = 3): array;
}
