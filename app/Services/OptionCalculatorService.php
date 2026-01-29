<?php

namespace App\Services;

use App\Repositories\Interfaces\OptionCalculatorRepositoryInterface;
use App\Services\Interfaces\OptionCalculatorServiceInterface;

class OptionCalculatorService implements OptionCalculatorServiceInterface
{
    protected OptionCalculatorRepositoryInterface $repository;

    public function __construct(OptionCalculatorRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getTickers(): array
    {
        return $this->repository->getAllTickers();
    }

    public function calculate(array $data): array
    {
        $type = strtolower($data['option_type']);
        $sharePrice  = (float)$data['share_price'];
        $strikePrice = (float)$data['strike_price'];
        $optionPrice = (float)$data['option_price'];
        $contracts   = (int)$data['contracts'];

        if ($type === 'call') {
            $profitPerShare = max($sharePrice - $strikePrice, 0) - $optionPrice;
            $breakEven      = $strikePrice + $optionPrice;
        } else {
            $profitPerShare = max($strikePrice - $sharePrice, 0) - $optionPrice;
            $breakEven      = $strikePrice - $optionPrice;
        }

        $totalShares = $contracts * 100;
        $totalProfit = $profitPerShare * $totalShares;
        $totalValue  = $sharePrice * $totalShares;
        $totalStrike = $strikePrice * $totalShares;
        $totalCost   = $optionPrice * $totalShares;

        return [
            'total_value'  => $totalValue,
            'total_strike' => $totalStrike,
            'total_cost'   => $totalCost,
            'total_profit' => $totalProfit,
            'total_shares' => $totalShares,
            'break_even'   => $breakEven,
        ];
    }
}
