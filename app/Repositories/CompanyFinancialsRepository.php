<?php

namespace App\Repositories;

use App\Repositories\Interfaces\CompanyFinancialsRepositoryInterface;
use App\Services\AlphaVantageClient;

class CompanyFinancialsRepository implements CompanyFinancialsRepositoryInterface
{
    private AlphaVantageClient $client;

    public function __construct(AlphaVantageClient $client)
    {
        $this->client = $client;
    }

    public function fetchCompanyIncomeStatement(string $symbol): array
    {
        $r = $this->client->fetchFunction('INCOME_STATEMENT', $symbol);
        return $r['data'] ?? [];
    }

    public function getIncomeStatement(string $symbol, string $period = 'annual'): array
    {
        $r = $this->client->fetchFunction('INCOME_STATEMENT', $symbol);
        if (!($r['ok'] ?? false)) return [];

        $key = $period === 'quarterly' ? 'quarterlyReports' : 'annualReports';
        return $r['data'][$key] ?? [];
    }

    public function getBalanceSheet(string $symbol, string $period = 'annual'): array
    {
        $r = $this->client->fetchFunction('BALANCE_SHEET', $symbol);
        if (!($r['ok'] ?? false)) return [];

        $key = $period === 'quarterly' ? 'quarterlyReports' : 'annualReports';
        return $r['data'][$key] ?? [];
    }

    public function getCashFlow(string $symbol, string $period = 'annual'): array
    {
        $r = $this->client->fetchFunction('CASH_FLOW', $symbol);
        if (!($r['ok'] ?? false)) return [];

        $key = $period === 'quarterly' ? 'quarterlyReports' : 'annualReports';
        return $r['data'][$key] ?? [];
    }

    // app/Repositories/CompanyFinancialsRepository.php

    public function getRatios(string $symbol, string $period = 'annual'): array
    {
        $is = $this->getIncomeStatement($symbol, $period);
        $bs = $this->getBalanceSheet($symbol, $period);
        $cf = $this->getCashFlow($symbol, $period);

        // ---- helpers ----
        $yearOf = fn($d) => $d ? (int) \Carbon\Carbon::parse($d)->format('Y') : null;

        // Robust numeric casting: return null for "None", "", "-" ; strip commas/spaces
        $num = function ($v): ?float {
            if ($v === null) return null;
            $s = trim(str_replace([' ', ','], ['', ''], (string)$v));
            if ($s === '' || $s === '-' || strcasecmp($s, 'None') === 0) return null;
            // allow things like "1.23E+5"
            return is_numeric($s) ? (float)$s : null;
        };

        $safeDiv = function ($a, $b, float $mul = 1.0) {
            if ($a === null || $b === null || $b == 0.0) return null;
            return ($a / $b) * $mul;
        };

        // Cari SATU baris untuk tahun tertentu dari sebuah array laporan
        $pickByYear = function (array $rows, int $Y): ?array {
            foreach ($rows as $r) {
                if (!empty($r['fiscalDateEnding']) && (int)\Carbon\Carbon::parse($r['fiscalDateEnding'])->format('Y') === $Y) {
                    return $r;
                }
            }
            return null;
        };

        // Kumpulkan daftar tahun dari income statement (supaya kesinambungan dengan margin yang sudah muncul)
        $years = collect($is)
            ->filter(fn($r) => !empty($r['fiscalDateEnding']))
            ->map(fn($r) => $yearOf($r['fiscalDateEnding']))
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $out = [];
        foreach ($years as $Y) {
            $I = $pickByYear($is, $Y) ?? [];
            $B = $pickByYear($bs, $Y) ?? [];  // <- lebih fleksibel dari keyBy
            $C = $pickByYear($cf, $Y) ?? [];

            // ---------- Income ----------
            $rev    = $num($I['totalRevenue']     ?? null);
            $gross  = $num($I['grossProfit']      ?? null);
            $ebitda = $num($I['ebitda']           ?? null);
            $opinc  = $num($I['operatingIncome']  ?? null);
            $pretax = $num($I['incomeBeforeTax']  ?? null);
            $netinc = $num($I['netIncome']        ?? null);

            // ---------- Balance ----------
            $ta   = $num($B['totalAssets']                            ?? null);
            $tl   = $num($B['totalLiabilities']                       ?? null);
            $tse  = $num($B['totalShareholderEquity']                 ?? ($B['totalShareholdersEquity'] ?? null));
            $tca  = $num($B['totalCurrentAssets']                     ?? null);
            $tcl  = $num($B['totalCurrentLiabilities']                ?? null);
            $cash = $num($B['cashAndCashEquivalentsAtCarryingValue']  ?? ($B['cashAndCashEquivalents'] ?? ($B['cash'] ?? ($B['cashAndShortTermInvestments'] ?? null))));
            $inv  = $num($B['inventory']                              ?? null);
            $debt = $num($B['totalDebt']                              ?? ($B['shortLongTermDebtTotal'] ?? ($B['longTermDebt'] ?? null)));
            $stI  = $num($B['cashAndShortTermInvestments']            ?? ($B['shortTermInvestments'] ?? null));

            $netDebt = ($debt === null || $stI === null) ? null : $debt - $stI;

            $out[] = [
                'fiscalDateEnding' => $Y . '-12-31',

                // Profitability (%)
                'grossProfitRatio'   => $safeDiv($gross,  $rev, 100.0),
                'ebitdaRatio'        => $safeDiv($ebitda, $rev, 100.0),
                'opIncomeRatio'      => $safeDiv($opinc,  $rev, 100.0),
                'pretaxRatio'        => $safeDiv($pretax, $rev, 100.0),
                'netProfitMargin'    => $safeDiv($netinc, $rev, 100.0),

                // Liquidity
                'currentRatio'       => $safeDiv($tca, $tcl, 1.0),
                'quickRatio'         => ($tca !== null && $tcl !== null) ? $safeDiv(($inv !== null ? max($tca - $inv, 0) : $tca), $tcl, 1.0) : null,
                'cashRatio'          => $safeDiv($cash, $tcl, 1.0),

                // Leverage
                'debtToAssetsPct'    => $safeDiv($tl, $ta, 100.0),               // Liabilities/Assets
                'debtToEquity'       => $safeDiv($tl, $tse, 1.0),                // Liabilities/Equity
                'debtToCapital'      => ($tse === null || $debt === null || ($tse + $debt) == 0.0) ? null : ($debt / ($tse + $debt)),
                'netDebt'            => $netDebt,
            ];
        }

        return $out;
    }
}
