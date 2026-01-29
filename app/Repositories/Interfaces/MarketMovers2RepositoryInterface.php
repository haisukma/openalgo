<?php

namespace App\Repositories\Interfaces;

interface MarketMovers2RepositoryInterface
{
    public function getAllMarketData(): array;
    public function getLastUpdated(): string;
}
