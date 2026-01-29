<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;
use App\Repositories\Interfaces\OpenInterestRepositoryInterface;

class OpenInterestRepository implements OpenInterestRepositoryInterface
{
    public function getBySymbol(string $symbol)
    {
        return DB::table('option_histories')
            ->join('md_symbols', 'md_symbols.id', '=', 'option_histories.symbol_id')
            ->where('md_symbols.symbol', $symbol)
            ->select(
                'option_histories.trade_date',
                'option_histories.expiration',
                'option_histories.strike',
                'option_histories.type',
                'option_histories.volume',
                'option_histories.open_interest',
                'option_histories.implied_volatility'
            )
            ->get();
    }
}
