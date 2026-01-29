<?php

namespace App\Repositories\Interfaces;

interface StockRTPriceRepositoryInterface
{
    public function getRealTimePrice(string $ticker): ?float;
}
