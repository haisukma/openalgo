<?php
// app/Repositories/Interfaces/CompanyFinancialsRepositoryInterface.php

namespace App\Repositories\Interfaces;

interface CompanyFinancialsRepositoryInterface
{
    /**
     * Ambil raw JSON income statement dari Alpha Vantage.
     * @return array<string, mixed>
     */
    public function fetchCompanyIncomeStatement(string $symbol): array;


    public function getIncomeStatement(string $symbol, string $period = 'annual'): array;
    public function getBalanceSheet(string $symbol, string $period = 'annual'): array;
    public function getCashFlow(string $symbol, string $period = 'annual'): array;

    public function getRatios(string $symbol, string $period = 'annual'): array;
}
