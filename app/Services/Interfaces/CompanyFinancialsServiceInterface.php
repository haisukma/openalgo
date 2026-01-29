<?php
// app/Services/Interfaces/CompanyFinancialsServiceInterface.php

namespace App\Services\Interfaces;

interface CompanyFinancialsServiceInterface
{
    /**
     * Income Statement normalize + limit.
     * @return array<array<string, mixed>>
     */
    public function getCompanyIncomeStatement(string $symbol, string $period, int $limit = 12): array;


    public function fetchAll(string $symbol, string $period = 'annual'): array;
}
