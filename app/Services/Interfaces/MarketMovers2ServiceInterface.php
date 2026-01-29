<?php

namespace App\Services\Interfaces;

interface MarketMovers2ServiceInterface
{
    public function getMarketData(): array;
    public function safeNumber($value): float;
    public function formatNumber($number): string;
}
