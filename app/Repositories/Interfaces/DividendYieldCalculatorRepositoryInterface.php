<?php

namespace App\Repositories\Interfaces;

interface DividendYieldCalculatorRepositoryInterface
{
    public function searchSymbols(string $query, int $limit = 15);
    public function getSymbolBySymbol(string $symbol);
    public function getSymbols(array $symbols);
    public function getPopularSymbols(int $limit = 10);
    public function saveSymbolData(array $data): bool;
}