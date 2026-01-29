<?php

namespace App\Services;

use App\Repositories\MarketData\AlphaRepo;
use Illuminate\Support\Arr;
use Carbon\Carbon;

class CompanyMetricsService
{
    public function __construct(private AlphaRepo $repo) {}

    /* ===== util ===== */
    private function latestClose(array $px): ?float
    {
        $series = Arr::get($px, 'Time Series (Daily)', []);
        if (!is_array($series) || !$series) return null;
        $dates = array_keys($series);
        rsort($dates);
        $d = $dates[0] ?? null;
        return $d ? (float)($series[$d]['4. close'] ?? null) : null;
    }

    private function closeSeries(array $px): array
    {
        $series = Arr::get($px, 'Time Series (Daily)', []);
        $out = [];
        foreach ($series as $d => $row) {
            $out[$d] = (float) ($row['4. close'] ?? 0);
        }
        ksort($out);
        return $out;
    }

    private function pctChange(?float $new, ?float $old): ?float
    {
        if (!$new || !$old || $old == 0.0) return null;
        return ($new / $old - 1) * 100.0;
    }

    private function category(?float $mc): ?string
    {
        if ($mc === null) return null;
        if ($mc >= 200_000_000_000) return 'Mega (Over 200B)';
        if ($mc >= 10_000_000_000)  return 'Large (10B–200B)';
        if ($mc >= 2_000_000_000)   return 'Mid (2B–10B)';
        if ($mc >= 300_000_000)     return 'Small (300M–2B)';
        return 'Micro (&lt;300M)';
    }

    /* ===== Tab 1: Statistics (yang sudah kamu punya) ===== */
    public function statistics(string $symbol): array
    {
        // gunakan service Statistics kamu sebelumnya kalau sudah ada;
        // di sini kita panggil ulang untuk utuh
        $symbol = strtoupper($symbol);
        $ov  = $this->repo->overview($symbol);
        $er  = $this->repo->earnings($symbol);
        $bs  = $this->repo->balanceSheet($symbol);
        $is  = $this->repo->incomeStatement($symbol);
        $cf  = $this->repo->cashFlow($symbol);
        $px  = $this->repo->dailyPrices($symbol);

        $pickA = fn($arr, $k) => (float)(Arr::get($arr, "annualReports.0.$k") ?? 0);
        $pickQ = fn($arr, $k) => (float)(Arr::get($arr, "quarterlyReports.0.$k") ?? 0);

        $tca = $pickA($bs, 'totalCurrentAssets') ?: $pickQ($bs, 'totalCurrentAssets');
        $tcl = $pickA($bs, 'totalCurrentLiabilities') ?: $pickQ($bs, 'totalCurrentLiabilities');
        $inv = $pickA($bs, 'inventory') ?: $pickQ($bs, 'inventory');
        $debt = $pickA($bs, 'shortLongTermDebtTotal') ?: $pickQ($bs, 'shortLongTermDebtTotal');
        $cash = $pickA($bs, 'cashAndCashEquivalentsAtCarryingValue') ?: $pickQ($bs, 'cashAndCashEquivalentsAtCarryingValue');
        $assets = $pickA($bs, 'totalAssets') ?: $pickQ($bs, 'totalAssets');
        $equity = $pickA($bs, 'totalShareholderEquity') ?: $pickQ($bs, 'totalShareholderEquity');

        $ni  = $pickA($is, 'netIncome') ?: $pickQ($is, 'netIncome');
        $rev = $pickA($is, 'totalRevenue') ?: $pickQ($is, 'totalRevenue');
        $gp  = $pickA($is, 'grossProfit') ?: $pickQ($is, 'grossProfit');
        $oi  = $pickA($is, 'operatingIncome') ?: $pickQ($is, 'operatingIncome');
        $ibt = $pickA($is, 'incomeBeforeTax') ?: $pickQ($is, 'incomeBeforeTax');
        $ebitdaIS = $pickA($is, 'ebitda') ?: $pickQ($is, 'ebitda');
        $ebit = $pickA($is, 'ebit') ?: $pickQ($is, 'ebit');
        $tax = $pickA($is, 'incomeTaxExpense') ?: $pickQ($is, 'incomeTaxExpense');

        $ocf = $pickA($cf, 'operatingCashflow') ?: $pickQ($cf, 'operatingCashflow');
        $capex = $pickA($cf, 'capitalExpenditures') ?: $pickQ($cf, 'capitalExpenditures');
        $fcf = $ocf - $capex;

        $shares = $this->repo->sharesOutstanding($symbol);
        $fcfPerShare = ($shares && $shares > 0) ? $fcf / $shares : null;

        $latestClose = $this->latestClose($px);

        $mcap = isset($ov['MarketCapitalization']) ? (float)$ov['MarketCapitalization'] : null;
        $eps  = isset($ov['EPS']) ? (float)$ov['EPS'] : null;
        $evToE = isset($ov['EVToEBITDA']) ? (float)$ov['EVToEBITDA'] : null;
        $ebitdaOV = isset($ov['EBITDA']) ? (float)$ov['EBITDA'] : null;

        $div = fn($a, $b) => ($b && (float)$b != 0.0) ? ((float)$a / (float)$b) : null;

        return [
            'symbol' => $symbol,
            'total_valuation' => [
                'market_cap' => $mcap,
                'enterprise_value' => ($evToE !== null && $ebitdaOV !== null) ? $evToE * $ebitdaOV : null,
            ],
            'share_statistics' => [
                'shares_outstanding'   => $shares ?? (isset($ov['SharesOutstanding']) ? (float)$ov['SharesOutstanding'] : null),
                'owned_by_insiders'    => isset($ov['PercentInsiders']) ? (float)$ov['PercentInsiders'] : null,
                'owned_by_institutions' => isset($ov['PercentInstitutions']) ? (float)$ov['PercentInstitutions'] : null,
            ],
            'important_dates' => [
                'last_earnings_date' => Arr::get($er, 'quarterlyEarnings.0.reportedDate'),
                'ex_dividend_date'   => $ov['ExDividendDate'] ?? null,
            ],
            'financial_position' => [
                'current_ratio'      => $div($tca, $tcl),
                'quick_ratio'        => $div(($tca - $inv), $tcl),
                'debt_to_market_cap' => $div($debt, $mcap),
                'net_debt_to_ebitda' => $div(($debt - $cash), ($ebitdaOV ?: $ebitdaIS ?: null)),
            ],
            'financial_efficiency' => [
                'roe' => $div($ni, $equity),
                'roa' => $div($ni, $assets),
            ],
            'taxes' => [
                'income_tax' => $tax ?: null,
                'effective_tax_rate' => $div($tax, $ibt),
            ],
            'valuation_ratios' => [
                'pe'            => ($latestClose && $eps) ? $div($latestClose, $eps) : null,
                'ps'            => ($mcap && $rev) ? $div($mcap, $rev) : null,
                'price_to_fcf'  => ($latestClose && $fcfPerShare) ? $div($latestClose, $fcfPerShare) : null,
                'fcf_per_share' => $fcfPerShare,
            ],
            'margins' => [
                'gross'     => ($div($gp, $rev) ?? 0) * 100 ?: null,
                'operating' => ($div($oi, $rev) ?? 0) * 100 ?: null,
                'pretax'    => ($div($ibt, $rev) ?? 0) * 100 ?: null,
                'net'       => ($div($ni, $rev) ?? 0) * 100 ?: null,
                'ebitda'    => ($div(($ebitdaOV ?: $ebitdaIS), $rev) ?? 0) * 100 ?: null,
                'ebit'      => ($div($ebit, $rev) ?? 0) * 100 ?: null,
            ],
        ];
    }

    /* ===== Tab 2: Market Cap ===== */
    public function marketCap(string $symbol): array
    {
        $symbol = strtoupper($symbol);
        $ov  = $this->repo->overview($symbol);
        $px  = $this->repo->dailyPrices($symbol);
        $shares = $this->repo->sharesOutstanding($symbol);

        $mcapNow = isset($ov['MarketCapitalization']) ? (float)$ov['MarketCapitalization'] : null;
        $evToE   = isset($ov['EVToEBITDA']) ? (float)$ov['EVToEBITDA'] : null;
        $ebitda  = isset($ov['EBITDA']) ? (float)$ov['EBITDA'] : null;
        $enterprise = ($evToE !== null && $ebitda !== null) ? $evToE * $ebitda : null;

        $close = $this->closeSeries($px);
        // market cap series (pakai shares latest)
        $mcSeries = [];
        if ($shares && $shares > 0) {
            foreach ($close as $d => $c) {
                $mcSeries[$d] = $c * $shares;
            }
        }

        // 1Y change
        $dates = array_keys($mcSeries);
        $latestDate = end($dates) ?: null;
        $latestVal  = $latestDate ? $mcSeries[$latestDate] : ($mcapNow ?? null);

        $oneYearAgo = $latestDate ? Carbon::parse($latestDate)->subYear() : null;
        $d1y = null;
        if ($oneYearAgo) {
            // cari tanggal terdekat <= oneYearAgo + 5d toleransi
            $target = null;
            foreach (array_reverse($dates) as $d) {
                if (Carbon::parse($d)->lte($oneYearAgo->copy()->addDays(5))) {
                    $target = $d;
                    break;
                }
            }
            $d1y = $target ? ($mcSeries[$target] ?? null) : null;
        }
        $oneYearChange = $this->pctChange($latestVal, $d1y);

        // Stock price
        $stock = $this->latestClose($px);

        return [
            'symbol' => $symbol,
            'summary' => [
                'market_cap' => $mcapNow ?? $latestVal,
                'enterprise_value' => $enterprise,
                'one_year_change_pct' => $oneYearChange,
                'category' => $this->category($mcapNow ?? $latestVal),
                'stock_price' => $stock,
            ],
            'series' => [
                // untuk Chart.js: labels & data (full), filter di front-end dengan tombol 6m/YTD/1y/5y
                'labels' => array_keys($mcSeries),
                'values' => array_values($mcSeries),
            ],
            'history_rows' => $this->historyRows($mcSeries), // untuk tabel bawah
        ];
    }

    private function historyRows(array $mcSeries): array
    {
        // ambil beberapa titik terakhir (mis. 10 baris)
        ksort($mcSeries);
        $rows = [];
        $prev = null;
        foreach ($mcSeries as $d => $v) {
            $chg = $this->pctChange($v, $prev);
            $rows[] = ['date' => $d, 'value' => $v, 'pct' => $chg];
            $prev = $v;
        }
        return array_slice(array_reverse($rows), 0, 12); // 12 baris terakhir
    }

    /* ===== Tab 3: Revenue ===== */
    public function revenue(string $symbol): array
    {
        $symbol = strtoupper($symbol);
        $ov = $this->repo->overview($symbol);
        $is = $this->repo->incomeStatement($symbol);

        $annual = Arr::get($is, 'annualReports', []);
        $quarter = Arr::get($is, 'quarterlyReports', []);

        // Annual series
        $annualSeries = [];
        foreach ($annual as $row) {
            $d = $row['fiscalDateEnding'] ?? null;
            $v = isset($row['totalRevenue']) ? (float)$row['totalRevenue'] : null;
            if ($d && $v !== null) $annualSeries[$d] = $v;
        }
        ksort($annualSeries);

        // Growth YoY (annual)
        $annualRows = [];
        $prev = null;
        foreach ($annualSeries as $d => $v) {
            $chgAbs = $prev !== null ? ($v - $prev) : null;
            $chgPct = $prev !== null ? $this->pctChange($v, $prev) : null;
            $annualRows[] = [
                'date' => $d,
                'revenue' => $v,
                'change' => $chgAbs,
                'growth' => $chgPct,
            ];
            $prev = $v;
        }
        $annualRows = array_reverse($annualRows); // terbaru di atas

        // TTM revenue: sum 4 kuartal terakhir
        $ttm = null;
        if (count($quarter) >= 4) {
            $ttm = 0.0;
            for ($i = 0; $i < 4; $i++) {
                $ttm += (float)($quarter[$i]['totalRevenue'] ?? 0);
            }
        }

        // TTM Growth YoY: bandingkan 4 kuartal terakhir vs 4 kuartal sebelumnya
        $ttmPrev = null;
        if (count($quarter) >= 8) {
            $ttmPrev = 0.0;
            for ($i = 4; $i < 8; $i++) {
                $ttmPrev += (float)($quarter[$i]['totalRevenue'] ?? 0);
            }
        }
        $ttmGrowth = ($ttm && $ttmPrev) ? $this->pctChange($ttm, $ttmPrev) : null;

        // P/S ratio
        $mcap = isset($ov['MarketCapitalization']) ? (float)$ov['MarketCapitalization'] : null;
        $ps = ($mcap && $ttm) ? $mcap / $ttm : null;

        // Employees & revenue per employee (jika ada)
        $employees = null;
        // kalau kamu simpan di DB (raw full), tinggal ambil di repository lain; sementara null
        $revPerEmp = ($employees && $ttm) ? ($ttm / $employees) : null;

        return [
            'symbol' => $symbol,
            'summary' => [
                'revenue_ttm' => $ttm,
                'revenue_growth_pct' => $ttmGrowth, // TTM YoY
                'ps_ratio' => $ps,
                'revenue_per_employee' => $revPerEmp,
                'employees' => $employees,
                'market_cap' => $mcap,
            ],
            'annual_chart' => [
                'labels' => array_keys($annualSeries),
                'values' => array_values($annualSeries),
            ],
            'annual_rows' => $annualRows,
        ];
    }
}
