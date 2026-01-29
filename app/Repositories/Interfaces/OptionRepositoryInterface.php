<?php
namespace App\Repositories\Interfaces;

interface OptionRepositoryInterface
{
    public function getHistoricalFromDb(string $symbol): array;
}
