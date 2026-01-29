<?php

namespace App\Services;

use App\Services\Interfaces\StockScreenServiceInterface;
use App\Repositories\Interfaces\StockScreenRepositoryInterface;

class StockScreenService implements StockScreenServiceInterface
{
    protected $repository;

    public function __construct(StockScreenRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getAllStocks(array $filters = []): array
    {
        $stocks = $this->repository->getAllStockSnapshots($filters);
        
        return array_map(function($stock) {
            return [
                'id' => $stock->id,
                'symbol' => $stock->symbol,
                'company_name' => $stock->company_name ?? $stock->symbol,
                'price' => number_format($stock->price, 2),
                'change_pct' => number_format($stock->change_pct, 2) . '%',
                'change_raw' => $stock->change_pct,
                'change_class' => $stock->change_pct >= 0 ? 'text-success' : 'text-danger',
                'volume' => $stock->volume_formatted ?? number_format($stock->volume),
                'avg_volume' => $stock->avg_volume_formatted ?? number_format($stock->avg_volume),
                'market_cap' => $stock->market_cap_formatted ?? number_format($stock->aum),
                'sector' => $stock->sector ?? 'N/A',
                'industry' => $stock->industry ?? 'N/A',
                'dividend_yield' => $stock->dividend_yield ?? '-', // Asumsi expense_ratio = dividend yield
                'institutional_holders' => $stock->institutional_holders ?? '-', // Asumsi total_holdings = institutional holders
                'date' => $stock->snapshot_date,
            ];
        }, $stocks);
    }

    public function getStockBySymbol(string $symbol): ?array
    {
        $stock = $this->repository->getStockSnapshotBySymbol($symbol);
        
        if (!$stock) return null;
        
        return [
            'symbol' => $stock['symbol'],
            'company_name' => $stock['company_name'],
            'price' => number_format($stock['price'], 2),
            'change_pct' => number_format($stock['change_pct'], 2) . '%',
            'volume' => number_format($stock['volume']),
            'market_cap' => number_format($stock['aum']), // Asumsi aum = market cap
            'sector' => $stock['sector'],
            'industry' => $stock['industry'],
            'country' => $stock['country'],
            'ipo_date' => $stock['ipo_date'],
            'dividend_yield' => $stock['expense_ratio'] ?? '-',
            'institutional_holders' => $stock['total_holdings'] ?? '-',
            'snapshot_date' => $stock['snapshot_date'],
        ];
    }

    public function getTopGainers(int $limit = 10): array
    {
        $stocks = $this->repository->getTopGainers($limit);
        
        return array_map(function($stock) {
            return [
                'symbol' => $stock->symbol,
                'company_name' => $stock->company_name,
                'price' => number_format($stock->price, 2),
                'change_pct' => number_format($stock->change_pct, 2) . '%',
                'volume' => $stock->volume_formatted,
                'sector' => $stock->sector,
            ];
        }, $stocks);
    }

    public function getTopLosers(int $limit = 10): array
    {
        $stocks = $this->repository->getTopLosers($limit);
        
        return array_map(function($stock) {
            return [
                'symbol' => $stock->symbol,
                'company_name' => $stock->company_name,
                'price' => number_format($stock->price, 2),
                'change_pct' => number_format($stock->change_pct, 2) . '%',
                'volume' => $stock->volume_formatted,
                'sector' => $stock->sector,
            ];
        }, $stocks);
    }

    public function getMostActive(int $limit = 10): array
    {
        $stocks = $this->repository->getMostActive($limit);
        
        return array_map(function($stock) {
            return [
                'symbol' => $stock->symbol,
                'company_name' => $stock->company_name,
                'price' => number_format($stock->price, 2),
                'change_pct' => number_format($stock->change_pct, 2) . '%',
                'volume' => $stock->volume_formatted,
                'sector' => $stock->sector,
            ];
        }, $stocks);
    }

    public function getSectors(): array
    {
        return $this->repository->getSectors();
    }
}