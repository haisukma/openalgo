<?php
// app/Repositories/Interfaces/EarningsCalendarRepositoryInterface.php
namespace App\Repositories\Interfaces;

interface EarningsCalendarRepositoryInterface
{
    /**
     * Fetch raw rows from AlphaVantage (JSON preferred with CSV fallback).
     * Returns normalized array rows:
     * [symbol,name,reportDate,fiscalDateEnding,estimate,currency,time]
     *
     * @return array{items: array<int,array>, source: 'json'|'csv'}
     */
    public function fetch(string $horizon = '3month', int $ttlSeconds = 300): array;
}
