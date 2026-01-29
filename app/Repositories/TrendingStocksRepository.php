<?php

namespace App\Repositories;

use App\Models\MdSymbol;
use App\Repositories\Interfaces\TrendingStocksRepositoryInterface; 

class TrendingStocksRepository implements TrendingStocksRepositoryInterface
{
    /**
     * Ambil semua ticker valid dari database
     *
     * @return array
     */
    public function getExistingTickers(): array
    {
        return MdSymbol::pluck('symbol')->toArray();
    }
}
