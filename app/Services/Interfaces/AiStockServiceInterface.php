<?php

namespace App\Services\Interfaces;

interface AiStockServiceInterface
{
    public function getDjia();
    public function getNasdaq100();
    public function getSp500();
    public function getStockInfo(string $symbol);
    public function getChart(string $symbol);
    public function getDividends(string $symbol);
    public function getFinancials(string $symbol);
    public function searchStocks(string $query);

    // Chat + analyze
    public function chat(string $question, string $symbols = '', string $language = 'en');
    public function analyzeSymbols(string $symbols, string $language = 'en');
}
