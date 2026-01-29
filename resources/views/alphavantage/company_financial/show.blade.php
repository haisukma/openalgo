@extends('layouts.app')

@section('title', $symbol . ' • Financials')

@section('page-title')

    @php
        $sym = strtoupper($symbol ?? (request()->route('symbol') ?? ''));
    @endphp
    {{ $sym ? $sym . ' • ' : '' }} {{ __('Company Financials') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Company Financials') }}</li>
@endsection

@section('content')



    @php

        // use Carbon\Carbon;

        // ambil data (urut tahun ASC) — ubah filterRange jika hanya ingin >=2020
        $filterRange = function ($row) {
            $y = $row['fiscalDateEnding'] ?? null;
            $y = $y ? (int) \Carbon\Carbon::parse($y)->format('Y') : null;
            return $y && $y >= 2016; // ganti jika ingin rentang lain
        };

        $isRows = collect($income)->filter($filterRange)->reverse()->values(); // ASC

        $labels = $isRows->map(fn($r) => \Carbon\Carbon::parse($r['fiscalDateEnding'])->format('Y'))->all();
        $revenueB = $isRows->map(fn($r) => (float) ($r['totalRevenue'] ?? 0) / 1e9)->all(); // Billions
        $earnB = $isRows->map(fn($r) => (float) ($r['netIncome'] ?? 0) / 1e9)->all(); // Billions
        // Profit margin = netIncome / totalRevenue * 100
        $margin = $isRows
            ->map(function ($r) {
                $rev = (float) ($r['totalRevenue'] ?? 0);
                $ni = (float) ($r['netIncome'] ?? 0);
                return $rev ? round(($ni / $rev) * 100, 2) : null;
            })
            ->all();
    @endphp


    @php
        // filter data dari 2016+
        $balRows = collect($balance)
            ->filter(function ($r) {
                $y = $r['fiscalDateEnding'] ?? null;
                $y = $y ? (int) \Carbon\Carbon::parse($y)->format('Y') : null;
                return $y && $y >= 2016;
            })
            ->reverse() // supaya ASC by year (2016..now)
            ->values();

        $labels = $balRows->map(fn($r) => \Carbon\Carbon::parse($r['fiscalDateEnding'])->format('Y'))->all();

        // bars: Assets & Liabilities -> Billions
        $assetsB = $balRows->map(fn($r) => (float) ($r['totalAssets'] ?? 0) / 1e9)->all();
        $liabsB = $balRows->map(fn($r) => (float) ($r['totalLiabilities'] ?? 0) / 1e9)->all();

        // line: Debt-to-Assets (%) -> gunakan totalDebt (fallback: shortLongTermDebtTotal)
        // line: Debt-to-Assets (%) = totalLiabilities / totalAssets
        $debtToAssets = $balRows
            ->map(function ($r) {
                $assets = (float) ($r['totalAssets'] ?? 0);
                // fallback kalau key berbeda
                $liab = (float) ($r['totalLiabilities'] ?? ($r['totalLiabilitiesNetMinorityInterest'] ?? 0));
                return $assets > 0 ? round(($liab / $assets) * 100, 2) : 0;
            })
            ->all();
    @endphp


    @php
        // Filter 2016+
        $cfRows = collect($cashflow)
            ->filter(function ($r) {
                $d = $r['fiscalDateEnding'] ?? null;
                $y = $d ? (int) \Carbon\Carbon::parse($d)->format('Y') : null;
                return $y && $y >= 2016;
            })
            ->reverse() // ASC (2016..latest)
            ->values();

        $cf_labels = $cfRows->map(fn($r) => \Carbon\Carbon::parse($r['fiscalDateEnding'])->format('Y'))->all();

        // gunakan nama kolom yang benar + fallback variasi kapitalisasi
        $cf_operB = $cfRows
            ->map(function ($r) {
                $v = (float) ($r['operatingCashflow'] ?? ($r['operatingCashFlow'] ?? 0));
                return $v / 1e9;
            })
            ->all();

        $cf_investB = $cfRows
            ->map(function ($r) {
                $v =
                    (float) ($r['cashflowFromInvestment'] ??
                        ($r['cashFlowFromInvestment'] ??
                            ($r['investingCashflow'] ?? // kalau ada
                                ($r['investingCashFlow'] ?? 0))));
                return $v / 1e9; // tanda minus dipertahankan (biasanya negatif)
            })
            ->all();

        $cf_financeB = $cfRows
            ->map(function ($r) {
                $v =
                    (float) ($r['cashflowFromFinancing'] ??
                        ($r['cashFlowFromFinancing'] ??
                            ($r['financingCashflow'] ?? // kalau ada
                                ($r['financingCashFlow'] ?? 0))));
                return $v / 1e9; // biasanya negatif untuk buyback/dividen besar
            })
            ->all();
    @endphp




    @php
        use Carbon\Carbon;

        // ===== Helpers =====
        $year = fn($d) => $d ? (int) Carbon::parse($d)->format('Y') : null;

        $fmtMoney = function ($v) {
            if ($v === null || $v === '') {
                return '—';
            }
            if (!is_numeric($v)) {
                return (string) $v;
            }
            $v = (float) $v;
            $abs = abs($v);
            if ($abs >= 1_000_000_000) {
                return '$' . number_format($v / 1_000_000_000, 2) . 'B';
            }
            if ($abs >= 1_000_000) {
                return '$' . number_format($v / 1_000_000, 2) . 'M';
            }
            if ($abs >= 1_000) {
                return '$' . number_format($v / 1_000, 2) . 'K';
            }
            return '$' . number_format($v, 2);
        };
        $fmtInt = fn($v) => is_numeric($v) ? number_format($v, 0) : ($v === null || $v === '' ? '—' : $v);
        $fmtPct = fn($v) => is_numeric($v) ? number_format($v, 2) . '%' : '—';

        // label dari key
        $labelize = function (string $k) {
            $k = preg_replace('/([a-z])([A-Z])/', '$1 $2', $k);
            $k = str_replace(['_', '  '], [' ', ' '], $k);
            $k = ucfirst(trim($k));
            return str_replace(['Ebitda', 'Eps'], ['EBITDA', 'EPS'], $k);
        };

        // filter rows: tahun >= 2020
        $from2020 = function (array $rows) use ($year) {
            return array_values(array_filter($rows, fn($r) => $year($r['fiscalDateEnding'] ?? null) >= 2020));
        };

        $income = $from2020($income);
        $balance = $from2020($balance);
        $cashflow = $from2020($cashflow);
        $ratios = $from2020($ratios);

        // kumpulkan key per section (union semua baris), buang meta
        $collectKeys = function (array $rows) {
            $all = collect($rows)->flatMap(fn($r) => array_keys((array) $r))->unique()->values();
            return $all->reject(fn($k) => in_array($k, ['fiscalDateEnding', 'reportedCurrency']));
        };

        $keysIS = $collectKeys($income);
        $keysBS = $collectKeys($balance);
        $keysCF = $collectKeys($cashflow);

        // urutkan: pin baris penting di atas, sisanya alfabetis
        $prioritize = function ($keys, array $pinTop) {
            $keys = collect($keys);
            $top = collect($pinTop)->filter(fn($k) => $keys->contains($k));
            $rest = $keys->reject(fn($k) => in_array($k, $pinTop, true))->sort()->values();
            return $top->concat($rest)->values();
        };

        $keysIS = $prioritize($keysIS, [
            'totalRevenue',
            'grossProfit',
            'operatingExpenses',
            'depreciationAndAmortization',
            'ebitda',
            'operatingIncome',
            'incomeBeforeTax',
            'netIncome',
            'weightedAverageSharesOutstanding',
            'weightedAverageSharesOutstandingDiluted',
        ]);

        $keysBS = $prioritize($keysBS, [
            'totalAssets',
            'totalLiabilities',
            'totalShareholderEquity',
            'totalShareholdersEquity',
            'cashAndShortTermInvestments',
            'cashAndCashEquivalentsAtCarryingValue',
            'shortLongTermDebtTotal',
            'totalDebt',
            'netDebt',
        ]);

        $keysCF = $prioritize($keysCF, [
            'operatingCashflow',
            'capitalExpenditures',
            'freeCashFlow',
            'cashflowFromInvestment',
            'cashflowFromFinancing',
            'dividendPayout',
        ]);

        $fmtShares = function ($v, $dec = 2) {
            if ($v === null || $v === '') {
                return '—';
            }
            $s = str_replace(',', '', (string) $v);
            if (!is_numeric($s)) {
                return '—';
            }
            $n = (float) $s;
            $abs = abs($n);
            if ($abs >= 1_000_000_000) {
                return number_format($n / 1_000_000_000, $dec) . 'B';
            }
            if ($abs >= 1_000_000) {
                return number_format($n / 1_000_000, $dec) . 'M';
            }
            if ($abs >= 1_000) {
                return number_format($n / 1_000, $dec) . 'K';
            }
            return number_format($n, 0);
        };

        // pilih formatter (default uang; angka saham → int)
        $fmtForKey = function (string $k) use ($fmtMoney, $fmtShares) {
            $shareKeys = [
                'commonStockSharesOutstanding',
                'weightedAverageSharesOutstanding',
                'weightedAverageSharesOutstandingDiluted',
            ];
            return in_array($k, $shareKeys, true) ? $fmtShares : $fmtMoney;
        };

        // kolom tahun untuk header
        $years = fn($rows) => collect($rows)
            ->map(fn($r) => (string) Carbon::parse($r['fiscalDateEnding'] ?? null)->format('Y'))
            ->all();
    @endphp








    <div class="row">
        <div class="col-sm-12">

            <div class="col-lg-12 mt-3 company-sticky" id="companySticky">
                <div class="co-compact">
                    <x-company.nav :symbol="$symbol" active="advance-tool-financials" />
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-12">



                    <div class="tab-content card">
                        <hr>


                        {{-- Tabs --}}
                        <ul class="nav nav-tabs mb-3" role="tablist">
                            <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-is">Income
                                    Statement</a></li>
                            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-bs">Balance Sheet</a>
                            </li>
                            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-cf">Cash Flow</a></li>
                            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-rt">Ratios</a></li>
                        </ul>

                        {{-- ============ Income Statement ============ --}}
                        <div class="tab-pane fade show active" id="tab-is">

                            {{-- Earnings & Revenue History --}}
                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white border-0">
                                    <h2 class="h6 fw-bold mb-0">{{ $symbol }} Earnings and Revenue History</h2>
                                </div>
                                <div class="card-body">
                                    <div class="position-relative" style="height:320px">
                                        <canvas id="earningsRevenueChart"></canvas>
                                    </div>
                                </div>
                            </div>





                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white border-0">
                                    <h2 class="h6 fw-bold mb-0">{{ $symbol }} Income Statement</h2>
                                    <small class="text-muted">({{ strtoupper($period) }}, ≥ 2020)</small>
                                </div>
                                <div class="card-body pt-3">
                                    <div class="table-responsive bg-white rounded-3 border">
                                        <table class="table table-sm align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Metric</th>
                                                    @foreach ($years($income) as $y)
                                                        <th class="text-end">{{ $y }}</th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($keysIS as $k)
                                                    @php
                                                        $rowCls = in_array($k, [
                                                            'totalRevenue',
                                                            'operatingIncome',
                                                            'netIncome',
                                                        ])
                                                            ? 'table-primary fw-semibold'
                                                            : '';
                                                        $label = $labelize($k);
                                                        $fmt = $fmtForKey($k);
                                                    @endphp
                                                    <tr class="{{ $rowCls }}">
                                                        <td>{{ $label }}</td>
                                                        @foreach ($income as $r)
                                                            <td class="text-end">{{ $fmt($r[$k] ?? null) }}</td>
                                                        @endforeach
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ============ Balance Sheet ============ --}}
                        <div class="tab-pane fade" id="tab-bs">

                            {{-- Debt to Assets --}}
                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white border-0">
                                    <h2 class="h6 fw-bold mb-0">{{ $symbol }} Debt to Assets</h2>
                                </div>
                                <div class="card-body">
                                    <div class="position-relative" style="height:320px">
                                        <canvas id="debtAssetsChart"></canvas>
                                    </div>
                                </div>
                            </div>


                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white border-0">
                                    <h2 class="h6 fw-bold mb-0">{{ $symbol }} Balance Sheet</h2>
                                    <small class="text-muted">({{ strtoupper($period) }}, ≥ 2020)</small>
                                </div>
                                <div class="card-body pt-3">
                                    <div class="table-responsive bg-white rounded-3 border">
                                        <table class="table table-sm align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Metric</th>
                                                    @foreach ($years($balance) as $y)
                                                        <th class="text-end">{{ $y }}</th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($keysBS as $k)
                                                    @php
                                                        $rowCls = in_array($k, ['totalDebt', 'netDebt'])
                                                            ? 'table-warning fw-semibold'
                                                            : '';
                                                        $label = $labelize($k);
                                                        $fmt = $fmtForKey($k);
                                                    @endphp
                                                    <tr class="{{ $rowCls }}">
                                                        <td>{{ $label }}</td>
                                                        @foreach ($balance as $r)
                                                            <td class="text-end">{{ $fmt($r[$k] ?? null) }}</td>
                                                        @endforeach
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ============ Cash Flow ============ --}}
                        <div class="tab-pane fade" id="tab-cf">

                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white border-0">
                                    <h2 class="h6 fw-bold mb-0">{{ $symbol }} Cash Flow</h2>
                                </div>
                                <div class="card-body">
                                    <div class="position-relative" style="height:320px">
                                        <canvas id="cashFlowChart"></canvas>
                                    </div>
                                </div>
                            </div>


                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white border-0">
                                    <h2 class="h6 fw-bold mb-0">{{ $symbol }} Cash Flow</h2>
                                    <small class="text-muted">({{ strtoupper($period) }}, ≥ 2020)</small>
                                </div>
                                <div class="card-body pt-3">
                                    <div class="table-responsive bg-white rounded-3 border">
                                        <table class="table table-sm align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Metric</th>
                                                    @foreach ($years($cashflow) as $y)
                                                        <th class="text-end">{{ $y }}</th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($keysCF as $k)
                                                    @php
                                                        $rowCls =
                                                            $k === 'freeCashFlow' ? 'table-success fw-semibold' : '';
                                                        $label = $labelize($k);
                                                        $fmt = $fmtForKey($k);
                                                    @endphp
                                                    <tr class="{{ $rowCls }}">
                                                        <td>{{ $label }}</td>
                                                        @foreach ($cashflow as $r)
                                                            <td class="text-end">{{ $fmt($r[$k] ?? null) }}</td>
                                                        @endforeach
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ============ Ratios ============ --}}
                        <div class="tab-pane fade" id="tab-rt">
                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white border-0">
                                    <h2 class="h6 fw-bold mb-0">{{ $symbol }} Ratios</h2>
                                    <small class="text-muted">({{ strtoupper($period) }}, ≥ 2020)</small>
                                </div>
                                <div class="card-body pt-3">
                                    <div class="table-responsive bg-white rounded-3 border">
                                        <table class="table table-sm align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Ratio</th>
                                                    @foreach ($ratios as $r)
                                                        <th class="text-end">
                                                            {{ (string) Carbon::parse($r['fiscalDateEnding'] ?? null)->format('Y') }}
                                                        </th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td>Gross Profit Ratio</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtPct($r['grossProfitRatio'] ?? null) }}
                                                        </td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td>EBITDA Ratio</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtPct($r['ebitdaRatio'] ?? null) }}</td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td>Operating Income Ratio</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtPct($r['opIncomeRatio'] ?? null) }}
                                                        </td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td>Pretax Income Ratio</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtPct($r['pretaxRatio'] ?? null) }}</td>
                                                    @endforeach
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>


                                {{-- <div class="card-body pt-3">

                                    <div class="table-responsive bg-white rounded-3 border">
                                        <table class="table table-sm align-middle mb-0">

                                            <thead class="table-light">
                                                <tr>
                                                    <th>Ratio</th>
                                                    @foreach ($ratios as $r)
                                                        <th class="text-end">
                                                            {{ \Carbon\Carbon::parse($r['fiscalDateEnding'])->format('Y') }}
                                                        </th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td>Gross Profit Ratio</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtPct($r['grossProfitRatio'] ?? null) }}
                                                        </td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td>EBITDA Ratio</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtPct($r['ebitdaRatio'] ?? null) }}</td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td>Operating Income Ratio</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtPct($r['opIncomeRatio'] ?? null) }}
                                                        </td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td>Pretax Income Ratio</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtPct($r['pretaxRatio'] ?? null) }}</td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td>Net Profit Margin</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtPct($r['netProfitMargin'] ?? null) }}
                                                        </td>
                                                    @endforeach
                                                </tr>

                                                <tr class="table-secondary">
                                                    <td colspan="{{ 1 + count($ratios) }}">Liquidity</td>
                                                </tr>
                                                <tr>
                                                    <td>Current Ratio</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtNum($r['currentRatio'] ?? null, 2) }}
                                                        </td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td>Quick Ratio</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtNum($r['quickRatio'] ?? null, 2) }}
                                                        </td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td>Cash Ratio</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtNum($r['cashRatio'] ?? null, 2) }}
                                                        </td>
                                                    @endforeach
                                                </tr>

                                                <tr class="table-secondary">
                                                    <td colspan="{{ 1 + count($ratios) }}">Leverage</td>
                                                </tr>
                                                <tr>
                                                    <td>Debt to Assets</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtPct($r['debtToAssetsPct'] ?? null) }}
                                                        </td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td>Debt to Equity</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtNum($r['debtToEquity'] ?? null, 2) }}
                                                        </td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td>Debt to Capital</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtNum($r['debtToCapital'] ?? null, 2) }}
                                                        </td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td>Net Debt</td>
                                                    @foreach ($ratios as $r)
                                                        <td class="text-end">{{ $fmtMoney($r['netDebt'] ?? null) }}</td>
                                                    @endforeach
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div> --}}





                            </div>











                        </div>
                    </div>

                </div>{{-- /tab-content --}}

            </div>
        </div>
    </div>
    </div>
@endsection






@push('scripts')
    <script>
        (function() {
            const labels = @json($labels);
            const revenueB = @json($revenueB);
            const earnB = @json($earnB);
            const margin = @json($margin);

            const ctx = document.getElementById('earningsRevenueChart').getContext('2d');

            // custom tick formatter: 0 → "0", 123 → "123B"
            const billFmt = (value) => {
                if (value === null || value === undefined) return '';
                const abs = Math.abs(value);
                return '$' + (Math.round(value * 100) / 100).toLocaleString() + 'B';
            };

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                            type: 'bar',
                            label: 'Revenue',
                            data: revenueB,
                            yAxisID: 'yMoney',
                            borderWidth: 0,
                        },
                        {
                            type: 'bar',
                            label: 'Earnings',
                            data: earnB,
                            yAxisID: 'yMoney',
                            borderWidth: 0,
                        },
                        {
                            type: 'line',
                            label: 'Profit Margin',
                            data: margin,
                            yAxisID: 'yPct',
                            tension: 0.3,
                            pointRadius: 3,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => {
                                    if (ctx.dataset.yAxisID === 'yPct') {
                                        return `${ctx.dataset.label}: ${ctx.parsed.y?.toFixed(2)}%`;
                                    }
                                    return `${ctx.dataset.label}: ${billFmt(ctx.parsed.y)}`;
                                }
                            }
                        }
                    },
                    scales: {
                        yMoney: {
                            position: 'left',
                            grid: {
                                drawOnChartArea: true
                            },
                            ticks: {
                                callback: (v) => billFmt(v)
                            },
                            title: {
                                display: true,
                                text: 'Earnings (Billions USD)'
                            }
                        },
                        yPct: {
                            position: 'right',
                            grid: {
                                drawOnChartArea: false
                            },
                            min: 0,
                            suggestedMax: 35, // sesuaikan jika perlu
                            ticks: {
                                callback: (v) => v + '%'
                            },
                            title: {
                                display: true,
                                text: 'Profit Margin'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        })();
    </script>


    <script>
        (function() {
            const labels = @json($labels);
            const assetsB = @json($assetsB);
            const liabsB = @json($liabsB);
            const dta = @json($debtToAssets); // %

            const ctx = document.getElementById('debtAssetsChart').getContext('2d');

            const billFmt = (v) => '$' + (Math.round(v * 100) / 100).toLocaleString() + 'B';

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                            type: 'bar',
                            label: 'Assets',
                            data: assetsB,
                            yAxisID: 'yMoney',
                            borderWidth: 0
                        },
                        {
                            type: 'bar',
                            label: 'Liabilities',
                            data: liabsB,
                            yAxisID: 'yMoney',
                            borderWidth: 0
                        },
                        {
                            type: 'line',
                            label: 'Debt to Assets',
                            data: dta,
                            yAxisID: 'yPct',
                            tension: 0.3,
                            pointRadius: 3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => {
                                    if (ctx.dataset.yAxisID === 'yPct')
                                        return `${ctx.dataset.label}: ${ctx.parsed.y?.toFixed(2)}%`;
                                    return `${ctx.dataset.label}: ${billFmt(ctx.parsed.y)}`;
                                }
                            }
                        }
                    },
                    scales: {
                        yMoney: {
                            position: 'left',
                            grid: {
                                drawOnChartArea: true
                            },
                            ticks: {
                                callback: (v) => billFmt(v)
                            },
                            title: {
                                display: true,
                                text: 'Liabilities (Billions USD)'
                            }
                        },
                        yPct: {
                            position: 'right',
                            grid: {
                                drawOnChartArea: false
                            },
                            min: 40, // sesuaikan range persentase jika perlu
                            suggestedMax: 95,
                            ticks: {
                                callback: (v) => v + '%'
                            },
                            title: {
                                display: true,
                                text: 'Debt to Assets'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        })();
    </script>


    <script>
        (function() {
            const labels = @json($cf_labels);
            const operB = @json($cf_operB);
            const investB = @json($cf_investB);
            const financeB = @json($cf_financeB);

            const ctx = document.getElementById('cashFlowChart').getContext('2d');

            const billFmt = (v) => '$' + (Math.round(v * 100) / 100).toLocaleString() + 'B';

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels,
                    datasets: [{
                            label: 'Operating',
                            data: operB,
                            tension: 0.3,
                            pointRadius: 3,
                            borderWidth: 2,
                            borderColor: '#7f8c8d',
                            backgroundColor: '#7f8c8d'
                        },
                        {
                            label: 'Investing',
                            data: investB,
                            tension: 0.3,
                            pointRadius: 3,
                            borderWidth: 2,
                            borderColor: '#9b59b6',
                            backgroundColor: '#9b59b6'
                        },
                        {
                            label: 'Financing',
                            data: financeB,
                            tension: 0.3,
                            pointRadius: 3,
                            borderWidth: 2,
                            borderColor: '#7dc6d3',
                            backgroundColor: '#7dc6d3'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `${ctx.dataset.label}: ${billFmt(ctx.parsed.y)}`
                            }
                        }
                    },
                    scales: {
                        y: {
                            grid: {
                                drawOnChartArea: true
                            },
                            suggestedMin: -150, // sesuaikan range
                            suggestedMax: 150,
                            ticks: {
                                callback: (v) => billFmt(v)
                            },
                            title: {
                                display: true,
                                text: 'Cash Flow (Billions USD)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        })();
    </script>
@endpush
