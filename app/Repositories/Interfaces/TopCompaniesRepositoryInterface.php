<?php

namespace App\Repositories\Interfaces;

interface TopCompaniesRepositoryInterface
{
    public function getCompanyOverviews();
    public function getDividendBySymbol(string $symbol): ?float;
    public function getDividendYieldBySymbol(string $symbol): ?float;
}
