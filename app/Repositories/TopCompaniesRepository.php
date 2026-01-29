<?php

namespace App\Repositories;

use App\Models\CompanyOverview;
use App\Repositories\Interfaces\TopCompaniesRepositoryInterface;

class TopCompaniesRepository implements TopCompaniesRepositoryInterface
{
    public function getCompanyOverviews()
    {
        return CompanyOverview::query()
            ->whereNotNull('market_capitalization')
            ->orderByDesc('market_capitalization')
            ->limit(2000)
            ->get();
    }

    public function getDividendBySymbol(string $symbol): ?float
    {
        $company = CompanyOverview::where('symbol', $symbol)->first();
        return $company ? $company->dividend_per_share : null;
    }

    public function getDividendYieldBySymbol(string $symbol): ?float
    {
        $company = CompanyOverview::where('symbol', $symbol)->first();
        return $company ? $company->dividend_yield : null;
    }
}
