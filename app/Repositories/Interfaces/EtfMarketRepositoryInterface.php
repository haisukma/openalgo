<?php

namespace App\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface EtfMarketRepositoryInterface
{
    public function getTopGainers(?string $search, string $sort, string $dir, int $perPage): LengthAwarePaginator;
    public function getTopLosers(?string $search, string $sort, string $dir, int $perPage): LengthAwarePaginator;
    public function getMostActive(?string $search, string $sort, string $dir, int $perPage): LengthAwarePaginator;
    public function get52WeekHigh(?string $search, string $sort, string $dir, int $perPage): LengthAwarePaginator;
    public function get52WeekLow(?string $search, string $sort, string $dir, int $perPage): LengthAwarePaginator;
    public function getUnusualVolume(?string $search, string $sort, string $dir, int $perPage): LengthAwarePaginator;
}
