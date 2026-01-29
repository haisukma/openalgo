<?php

namespace App\Services;

use App\Services\Interfaces\CompanyStatisticsServiceInterface;
use App\Repositories\MarketData\AlphaRepo;
use Illuminate\Support\Arr;

class CompanyStatisticsService implements CompanyStatisticsServiceInterface
{
    public function __construct(private AlphaRepo $repo) {}

    public function get(string $symbol): array
    {
        $symbol = strtoupper($symbol);

        $ov = $this->repo->overview($symbol);
        $er = $this->repo->earnings($symbol);
        $bs = $this->repo->balanceSheet($symbol);
        $is = $this->repo->incomeStatement($symbol);
        $cf = $this->repo->cashFlow($symbol);
        $px = $this->repo->dailyPrices($symbol);
        $so = $this->repo->sharesOutstanding($symbol);

        // helper pilih angka terbaru (annual → quarterly)
        $pickAnnual = fn(array $arr, string $key) => (float) (Arr::get($arr, "annualReports.0.$key") ?? 0);
        $pickQuarter = fn(array $arr, string $key) => (float) (Arr::get($arr, "quarterlyReports.0.$key") ?? 0);

        // BALANCE SHEET
        $totalCurrentAssets = $pickAnnual($bs, 'totalCurrentAssets') ?: $pickQuarter($bs, 'totalCurrentAssets');
        $totalCurrentLiab   = $pickAnnual($bs, 'totalCurrentLiabilities') ?: $pickQuarter($bs, 'totalCurrentLiabilities');
        $inventory          = $pickAnnual($bs, 'inventory') ?: $pickQuarter($bs, 'inventory');
        $shortLongDebtTotal = $pickAnnual($bs, 'shortLongTermDebtTotal') ?: $pickQuarter($bs, 'shortLongTermDebtTotal');
        $cashAndEq          = $pickAnnual($bs, 'cashAndCashEquivalentsAtCarryingValue') ?: $pickQuarter($bs, 'cashAndCashEquivalentsAtCarryingValue');
        $totalAssets        = $pickAnnual($bs, 'totalAssets') ?: $pickQuarter($bs, 'totalAssets');
        $totalEquity        = $pickAnnual($bs, 'totalShareholderEquity') ?: $pickQuarter($bs, 'totalShareholderEquity');

        // INCOME STATEMENT
        $netIncome       = $pickAnnual($is, 'netIncome') ?: $pickQuarter($is, 'netIncome');
        $totalRevenue    = $pickAnnual($is, 'totalRevenue') ?: $pickQuarter($is, 'totalRevenue');
        $grossProfit     = $pickAnnual($is, 'grossProfit') ?: $pickQuarter($is, 'grossProfit');
        $operatingIncome = $pickAnnual($is, 'operatingIncome') ?: $pickQuarter($is, 'operatingIncome');
        $incomeBeforeTax = $pickAnnual($is, 'incomeBeforeTax') ?: $pickQuarter($is, 'incomeBeforeTax');
        $ebitdaIS        = $pickAnnual($is, 'ebitda') ?: $pickQuarter($is, 'ebitda');
        $ebit            = $pickAnnual($is, 'ebit') ?: $pickQuarter($is, 'ebit');
        $incomeTax       = $pickAnnual($is, 'incomeTaxExpense') ?: $pickQuarter($is, 'incomeTaxExpense');

        // CASH FLOW
        $operatingCashflow   = $pickAnnual($cf, 'operatingCashflow') ?: $pickQuarter($cf, 'operatingCashflow');
        $capex               = $pickAnnual($cf, 'capitalExpenditures') ?: $pickQuarter($cf, 'capitalExpenditures');
        $freeCashFlow        = $operatingCashflow - $capex;
        $sharesBasic         = $so ?? (float) ($ov['SharesOutstanding'] ?? 0);
        $fcfPerShare         = ($sharesBasic > 0) ? ($freeCashFlow / $sharesBasic) : null;

        // Price (latest close: ambil key terbaru)
        $series = Arr::get($px, 'Time Series (Daily)', []);
        $latestClose = null;
        if (is_array($series) && $series) {
            $dates = array_keys($series);
            rsort($dates); // jaga-jaga
            $latest = $dates[0];
            $latestClose = (float) (Arr::get($series, "$latest.4. close") ?? 0);
        }

        // Overview
        $marketCap  = isset($ov['MarketCapitalization']) ? (float) $ov['MarketCapitalization'] : null;
        $eps        = isset($ov['EPS']) ? (float) $ov['EPS'] : null;
        $evToEbitda = isset($ov['EVToEBITDA']) ? (float) $ov['EVToEBITDA'] : null;
        $ebitdaOV   = isset($ov['EBITDA']) ? (float) $ov['EBITDA'] : null;

        // helper safe-divide
        $div = fn($a, $b) => ($b && (float)$b != 0.0) ? ((float)$a / (float)$b) : null;

        return [
            'symbol' => $symbol,

            'total_valuation' => [
                'market_cap'       => $marketCap,
                // sesuai permintaanmu: EV = EVToEBITDA * EBITDA (keduanya dari OVERVIEW)
                'enterprise_value' => ($evToEbitda !== null && $ebitdaOV !== null) ? $evToEbitda * $ebitdaOV : null,
            ],

            'share_statistics' => [
                'shares_outstanding'   => $sharesBasic ?: null,
                'owned_by_insiders'    => isset($ov['PercentInsiders']) ? (float) $ov['PercentInsiders'] : null,
                'owned_by_institutions' => isset($ov['PercentInstitutions']) ? (float) $ov['PercentInstitutions'] : null,
            ],

            'important_dates' => [
                'last_earnings_date' => Arr::get($er, 'quarterlyEarnings.0.reportedDate'),
                'ex_dividend_date'   => $ov['ExDividendDate'] ?? null,
            ],

            'financial_position' => [
                'current_ratio'      => $div($totalCurrentAssets, $totalCurrentLiab),
                'quick_ratio'        => $div(($totalCurrentAssets - $inventory), $totalCurrentLiab), // (CA - inventory)/CL
                'debt_to_market_cap' => $div($shortLongDebtTotal, $marketCap),
                'net_debt_to_ebitda' => $div(($shortLongDebtTotal - $cashAndEq), ($ebitdaOV ?: $ebitdaIS ?: null)),
            ],

            'financial_efficiency' => [
                'roe' => $div($netIncome, $totalEquity), // netIncome / equity
                'roa' => $div($netIncome, $totalAssets), // netIncome / assets
            ],

            'taxes' => [
                'income_tax'         => $incomeTax ?: null,
                'effective_tax_rate' => $div($incomeTax, $incomeBeforeTax),
            ],

            'valuation_ratios' => [
                'pe'            => ($latestClose && $eps) ? $div($latestClose, $eps) : null,
                'ps'            => ($marketCap && $totalRevenue) ? $div($marketCap, $totalRevenue) : null,
                'price_to_fcf'  => ($latestClose && $fcfPerShare && $fcfPerShare != 0.0) ? $div($latestClose, $fcfPerShare) : null,
                'fcf_per_share' => $fcfPerShare,
            ],

            'margins' => [
                'gross'     => ($div($grossProfit, $totalRevenue)      ?? 0) * 100 ?: null,
                'operating' => ($div($operatingIncome, $totalRevenue)  ?? 0) * 100 ?: null,
                'pretax'    => ($div($incomeBeforeTax, $totalRevenue)  ?? 0) * 100 ?: null,
                'net'       => ($div($netIncome, $totalRevenue)        ?? 0) * 100 ?: null,
                'ebitda'    => ($div(($ebitdaOV ?: $ebitdaIS), $totalRevenue) ?? 0) * 100 ?: null,
                'ebit'      => ($div($ebit, $totalRevenue)             ?? 0) * 100 ?: null,
            ],

            '_meta' => ['latest_close' => $latestClose],
        ];
    }
}
