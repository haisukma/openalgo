<?php
// app/Services/CompanyFinancialsService.php

namespace App\Services;

use App\Services\Interfaces\CompanyFinancialsServiceInterface;
use App\Repositories\Interfaces\CompanyFinancialsRepositoryInterface;
use Illuminate\Support\Arr;

class CompanyFinancialsService implements CompanyFinancialsServiceInterface
{
    public function __construct(
        private readonly CompanyFinancialsRepositoryInterface $repo
    ) {}

    /**
     * Kembalikan payload mirror Alpha:
     * [
     *   'symbol' => 'IBM',
     *   'annualReports' | 'quarterlyReports' => [ { row }, ... ]
     * ]
     */
    public function getCompanyIncomeStatement(string $symbol, string $period, int $limit = 12): array
    {
        $json = $this->repo->fetchCompanyIncomeStatement($symbol);

        $reportKey = $period === 'quarterly' ? 'quarterlyReports' : 'annualReports';
        $rows      = $json[$reportKey] ?? [];

        $rows = collect($rows)
            ->map(fn(array $r) => $this->mapAlphaOrder($r))
            ->take(max(1, min($limit, 40)))
            ->values()
            ->all();

        return [
            'symbol'    => $json['symbol'] ?? $symbol,
            $reportKey  => $rows,
        ];
    }

    /**
     * Mapping satu row income statement ke key & urutan Alpha Vantage + paksa string/"None".
     */
    private function mapAlphaOrder(array $r): array
    {
        $S = static fn($v) => ($v === null || $v === '' || $v === 'None') ? 'None' : (string) $v;

        return [
            'fiscalDateEnding'                  => $S(Arr::get($r, 'fiscalDateEnding')),
            'reportedCurrency'                  => $S(Arr::get($r, 'reportedCurrency')),
            'grossProfit'                       => $S(Arr::get($r, 'grossProfit')),
            'totalRevenue'                      => $S(Arr::get($r, 'totalRevenue')),
            'costOfRevenue'                     => $S(Arr::get($r, 'costOfRevenue')),
            'costofGoodsAndServicesSold'        => $S(Arr::get($r, 'costofGoodsAndServicesSold', Arr::get($r, 'costOfRevenue'))),
            'operatingIncome'                   => $S(Arr::get($r, 'operatingIncome')),
            'sellingGeneralAndAdministrative'   => $S(Arr::get($r, 'sellingGeneralAndAdministrative')),
            'researchAndDevelopment'            => $S(Arr::get($r, 'researchAndDevelopment')),
            'operatingExpenses'                 => $S(Arr::get($r, 'operatingExpenses')),
            'investmentIncomeNet'               => $S(Arr::get($r, 'investmentIncomeNet')),
            'netInterestIncome'                 => $S(Arr::get($r, 'netInterestIncome')),
            'interestIncome'                    => $S(Arr::get($r, 'interestIncome')),
            'interestExpense'                   => $S(Arr::get($r, 'interestExpense')),
            'nonInterestIncome'                 => $S(Arr::get($r, 'nonInterestIncome')),
            'otherNonOperatingIncome'           => $S(Arr::get($r, 'otherNonOperatingIncome')),
            'depreciation'                      => $S(Arr::get($r, 'depreciation')),
            'depreciationAndAmortization'       => $S(Arr::get($r, 'depreciationAndAmortization')),
            'incomeBeforeTax'                   => $S(Arr::get($r, 'incomeBeforeTax')),
            'incomeTaxExpense'                  => $S(Arr::get($r, 'incomeTaxExpense')),
            'interestAndDebtExpense'            => $S(Arr::get($r, 'interestAndDebtExpense')),
            'netIncomeFromContinuingOperations' => $S(Arr::get($r, 'netIncomeFromContinuingOperations')),
            'comprehensiveIncomeNetOfTax'       => $S(Arr::get($r, 'comprehensiveIncomeNetOfTax')),
            'ebit'                              => $S(Arr::get($r, 'ebit')),
            'ebitda'                            => $S(Arr::get($r, 'ebitda')),
            'netIncome'                         => $S(Arr::get($r, 'netIncome')),
        ];
    }



    public function fetchAll(string $symbol, string $period = 'annual'): array
    {
        $is = $this->repo->getIncomeStatement($symbol, $period);
        $bs = $this->repo->getBalanceSheet($symbol, $period);
        $cf = $this->repo->getCashFlow($symbol, $period);

        // hitung rasio untuk income statement
        $ratios = collect($is)->map(function ($r) {
            $rev = (float)($r['totalRevenue'] ?? 0);
            $pct = fn($v) => $rev ? round(((float)$v / $rev) * 100, 2) : null;
            return [
                'fiscalDateEnding' => $r['fiscalDateEnding'] ?? null,
                'grossProfitRatio' => $pct($r['grossProfit'] ?? null),
                'ebitdaRatio'      => $pct($r['ebitda'] ?? null),
                'opIncomeRatio'    => $pct($r['operatingIncome'] ?? null),
                'pretaxRatio'      => $pct($r['incomeBeforeTax'] ?? null),
            ];
        })->all();

        return compact('is', 'bs', 'cf', 'ratios');
    }
}
