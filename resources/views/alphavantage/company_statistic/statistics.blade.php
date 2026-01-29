@extends('layouts.app', ['title' => "{$symbol} • Statistics"])

@section('page-title')
    @php
        $sym = strtoupper($symbol ?? (request()->route('symbol') ?? ''));
    @endphp
    {{ $sym ? $sym . ' • ' : '' }} {{ __('Company Statistic') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Company Statistic') }}</li>
@endsection

@section('content')
    @php
        // parser & trimmer
        $numParse = function ($v) {
            if ($v === null) {
                return null;
            }
            if (is_numeric($v)) {
                return (float) $v;
            }
            $t = str_replace([',', ' '], '', (string) $v);
            return is_numeric($t) ? (float) $t : null;
        };
        $trimZeros = function (string $s) {
            if (strpos($s, '.') === false) {
                return $s;
            }
            $s = rtrim($s, '0');
            $s = rtrim($s, '.');
            return $s === '' ? '0' : $s;
        };

        // $ with auto suffix: T / B / M / K (seperti format_marketcap)
        $fmtMoney = function ($v) use ($numParse, $trimZeros) {
            $n = $numParse($v);
            if ($n === null) {
                return '—';
            }
            if ($n >= 1_000_000_000_000) {
                return '$' . $trimZeros(number_format($n / 1_000_000_000_000, 2, '.', ',')) . 'T';
            }
            if ($n >= 1_000_000_000) {
                return '$' . $trimZeros(number_format($n / 1_000_000_000, 2, '.', ',')) . 'B';
            }
            if ($n >= 1_000_000) {
                return '$' . $trimZeros(number_format($n / 1_000_000, 2, '.', ',')) . 'M';
            }
            if ($n >= 1_000) {
                return '$' . $trimZeros(number_format($n / 1_000, 2, '.', ',')) . 'K';
            }
            return '$' . number_format($n, 0, '.', ',');
        };

        // tetap bernama fmtBill, tapi kini juga auto T/B/M/K
        $fmtBill = function ($v) use ($numParse, $trimZeros) {
            $n = $numParse($v);
            if ($n === null) {
                return '—';
            }
            if ($n >= 1_000_000_000_000) {
                return '$' . $trimZeros(number_format($n / 1_000_000_000_000, 2, '.', ',')) . 'T';
            }
            if ($n >= 1_000_000_000) {
                return '$' . $trimZeros(number_format($n / 1_000_000_000, 2, '.', ',')) . 'B';
            }
            if ($n >= 1_000_000) {
                return '$' . $trimZeros(number_format($n / 1_000_000, 2, '.', ',')) . 'M';
            }
            if ($n >= 1_000) {
                return '$' . $trimZeros(number_format($n / 1_000, 2, '.', ',')) . 'K';
            }
            return '$' . number_format($n, 0, '.', ',');
        };

        // angka biasa
        $fmtNum = function ($v, $d = 2) use ($numParse, $trimZeros) {
            $n = $numParse($v);
            if ($n === null) {
                return '—';
            }
            return $trimZeros(number_format($n, $d, '.', ','));
        };

        // persen
        $fmtPct = function ($v, $d = 2) use ($fmtNum) {
            $s = $fmtNum($v, $d);
            return $s === '—' ? '—' : $s . '%';
        };
    @endphp

    <div class="row">
        <div class="col-sm-12">
            {{-- Header --}}


            <div class="col-lg-12 mt-3 company-sticky" id="companySticky">
                <div class="co-compact">
                    <x-company.nav :symbol="$symbol" active="advance-tool-statistic" />
                </div>
            </div>

            <div class="card mb-3 bg-light">
                <div class="card-body">



                    @include('alphavantage.company_statistic.tab._tabs', [
                        'symbol' => $symbol,
                        'active_tab' => $active_tab,
                    ])

                    <div class="row g-4">
                        {{-- TOTAL VALUATION --}}
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header fw-semibold">Total Valuation</div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between py-1">
                                        <span>Market Cap</span>
                                        <span class="fw-semibold">${{ $fmtMoney($total_valuation['market_cap']) }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between py-1">
                                        <span>Enterprise Value</span>
                                        <span
                                            class="fw-semibold">${{ $fmtMoney($total_valuation['enterprise_value']) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- IMPORTANT DATES --}}
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header fw-semibold">Important Dates</div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between py-1">
                                        <span>Last Earnings Date</span>
                                        <span class="fw-semibold">{{ $important_dates['last_earnings_date'] ?? '—' }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between py-1">
                                        <span>Ex-Dividend Date</span>
                                        <span class="fw-semibold">{{ $important_dates['ex_dividend_date'] ?? '—' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- SHARE STATISTICS --}}
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header fw-semibold">Share Statistics</div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between py-1">
                                        <span>Shares Outstanding</span>
                                        <span
                                            class="fw-semibold">{{ $fmtMoney($share_statistics['shares_outstanding']) }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between py-1">
                                        <span>Owned by Insiders</span>
                                        <span
                                            class="fw-semibold">{{ $fmtPct($share_statistics['owned_by_insiders']) }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between py-1">
                                        <span>Owned by Institutions</span>
                                        <span
                                            class="fw-semibold">{{ $fmtPct($share_statistics['owned_by_institutions']) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- FINANCIAL POSITION --}}
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header fw-semibold">Financial Position</div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between py-1"><span>Current Ratio</span><span
                                            class="fw-semibold">{{ $fmtNum($financial_position['current_ratio'], 2) }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between py-1"><span>Quick Ratio</span><span
                                            class="fw-semibold">{{ $fmtNum($financial_position['quick_ratio'], 2) }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between py-1"><span>Debt / Market Cap</span><span
                                            class="fw-semibold">{{ $fmtNum($financial_position['debt_to_market_cap'], 2) }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between py-1"><span>Net Debt / EBITDA</span><span
                                            class="fw-semibold">{{ $fmtNum($financial_position['net_debt_to_ebitda'], 2) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- FINANCIAL EFFICIENCY --}}
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header fw-semibold">Financial Efficiency</div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between py-1"><span>Return on Equity
                                            (ROE)</span><span
                                            class="fw-semibold">{{ isset($financial_efficiency['roe']) ? $fmtPct($financial_efficiency['roe'] * 100) : '—' }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between py-1"><span>Return on Assets
                                            (ROA)</span><span
                                            class="fw-semibold">{{ isset($financial_efficiency['roa']) ? $fmtPct($financial_efficiency['roa'] * 100) : '—' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- TAXES --}}
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header fw-semibold">Taxes</div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between py-1"><span>Income Tax
                                            (TTM/Annual)</span><span
                                            class="fw-semibold">${{ $fmtBill($taxes['income_tax']) }}</span></div>
                                    <div class="d-flex justify-content-between py-1"><span>Effective Tax Rate</span><span
                                            class="fw-semibold">{{ isset($taxes['effective_tax_rate']) ? $fmtPct($taxes['effective_tax_rate'] * 100) : '—' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- VALUATION RATIOS --}}
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header fw-semibold">Valuation Ratios</div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between py-1"><span>P/E</span><span
                                            class="fw-semibold">{{ $fmtNum($valuation_ratios['pe'], 2) }}</span></div>
                                    <div class="d-flex justify-content-between py-1"><span>P/S</span><span
                                            class="fw-semibold">{{ $fmtNum($valuation_ratios['ps'], 2) }}</span></div>
                                    <div class="d-flex justify-content-between py-1"><span>Price / FCF</span><span
                                            class="fw-semibold">{{ $fmtNum($valuation_ratios['price_to_fcf'], 2) }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between py-1"><span>FCF per Share</span><span
                                            class="fw-semibold">${{ $fmtNum($valuation_ratios['fcf_per_share'], 2) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- MARGINS --}}
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header fw-semibold">Margins</div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between py-1"><span>Gross Margin</span><span
                                            class="fw-semibold">{{ $fmtPct($margins['gross']) }}</span></div>
                                    <div class="d-flex justify-content-between py-1"><span>Operating Margin</span><span
                                            class="fw-semibold">{{ $fmtPct($margins['operating']) }}</span></div>
                                    <div class="d-flex justify-content-between py-1"><span>Pretax Margin</span><span
                                            class="fw-semibold">{{ $fmtPct($margins['pretax']) }}</span></div>
                                    <div class="d-flex justify-content-between py-1"><span>Net Profit Margin</span><span
                                            class="fw-semibold">{{ $fmtPct($margins['net']) }}</span></div>
                                    <div class="d-flex justify-content-between py-1"><span>EBITDA Margin</span><span
                                            class="fw-semibold">{{ $fmtPct($margins['ebitda']) }}</span></div>
                                    <div class="d-flex justify-content-between py-1"><span>EBIT Margin</span><span
                                            class="fw-semibold">{{ $fmtPct($margins['ebit']) }}</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
