<?php
// app/Http/Resources/CompanyIncomeStatementApiResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CompanyIncomeStatementApiResource extends JsonResource
{
    public function toArray($request)
    {
        // Asumsikan $this sudah berisi key camelCase hasil mapAlphaOrder()
        return [
            'fiscalDateEnding'                  => $this['fiscalDateEnding'] ?? null,
            'reportedCurrency'                  => $this['reportedCurrency'] ?? null,
            'grossProfit'                       => $this['grossProfit'] ?? null,
            'totalRevenue'                      => $this['totalRevenue'] ?? null,
            'costOfRevenue'                     => $this['costOfRevenue'] ?? null,
            'costofGoodsAndServicesSold'        => $this['costofGoodsAndServicesSold'] ?? null,
            'operatingIncome'                   => $this['operatingIncome'] ?? null,
            'sellingGeneralAndAdministrative'   => $this['sellingGeneralAndAdministrative'] ?? null,
            'researchAndDevelopment'            => $this['researchAndDevelopment'] ?? null,
            'operatingExpenses'                 => $this['operatingExpenses'] ?? null,
            'investmentIncomeNet'               => $this['investmentIncomeNet'] ?? null,
            'netInterestIncome'                 => $this['netInterestIncome'] ?? null,
            'interestIncome'                    => $this['interestIncome'] ?? null,
            'interestExpense'                   => $this['interestExpense'] ?? null,
            'nonInterestIncome'                 => $this['nonInterestIncome'] ?? null,
            'otherNonOperatingIncome'           => $this['otherNonOperatingIncome'] ?? null,
            'depreciation'                      => $this['depreciation'] ?? null,
            'depreciationAndAmortization'       => $this['depreciationAndAmortization'] ?? null,
            'incomeBeforeTax'                   => $this['incomeBeforeTax'] ?? null,
            'incomeTaxExpense'                  => $this['incomeTaxExpense'] ?? null,
            'interestAndDebtExpense'            => $this['interestAndDebtExpense'] ?? null,
            'netIncomeFromContinuingOperations' => $this['netIncomeFromContinuingOperations'] ?? null,
            'comprehensiveIncomeNetOfTax'       => $this['comprehensiveIncomeNetOfTax'] ?? null,
            'ebit'                              => $this['ebit'] ?? null,
            'ebitda'                            => $this['ebitda'] ?? null,
            'netIncome'                         => $this['netIncome'] ?? null,
        ];
    }
}
