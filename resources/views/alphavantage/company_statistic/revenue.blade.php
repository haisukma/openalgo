@extends('layouts.app', ['title' => "{$symbol} • Revenue"])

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

@php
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
        return $s ?: '0';
    };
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
    $fmtNum = function ($v, $d = 2) use ($numParse, $trimZeros) {
        $n = $numParse($v);
        if ($n === null) {
            return '—';
        }
        return $trimZeros(number_format($n, $d, '.', ','));
    };
    $fmtPct = function ($v, $d = 2) use ($fmtNum) {
        $s = $fmtNum($v, $d);
        return $s === '—' ? '—' : $s . '%';
    };
@endphp


@section('content')
    <div class="row">
        <div class="col-sm-12">



            <div class="col-lg-12 mt-3 company-sticky" id="companySticky">
                <div class="co-compact">
                    <x-company.nav :symbol="$symbol" active="advance-tool-statistic" />
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">


                    @include('alphavantage.company_statistic.tab._tabs', [
                        'symbol' => $symbol,
                        'active_tab' => $active_tab,
                    ])

                    <div class="card mb-3">
                        <div class="card-header fw-semibold">{{ $symbol }} Revenue</div>
                        <div class="card-body">
                            <div class="row g-3 text-center">
                                <div class="col-6 col-md">
                                    <div class="p-2 border rounded">Revenue (TTM)<br><span
                                            class="h3">{{ $fmtMoney($summary['revenue_ttm']) }}</span></div>
                                </div>
                                <div class="col-6 col-md">
                                    <div class="p-2 border rounded">Revenue Growth<br><span
                                            class="h3">{{ $fmtPct($summary['revenue_growth_pct']) }}</span></div>
                                </div>
                                <div class="col-6 col-md">
                                    <div class="p-2 border rounded">P/S Ratio<br><span
                                            class="h3">{{ $fmtNum($summary['ps_ratio'], 2) }}</span></div>
                                </div>
                                <div class="col-6 col-md">
                                    <div class="p-2 border rounded">Revenue/Employee<br><span
                                            class="h4">{{ $summary['revenue_per_employee'] ? $fmtMoney($summary['revenue_per_employee']) : '—' }}</span>
                                    </div>
                                </div>
                                <div class="col-6 col-md">
                                    <div class="p-2 border rounded">Employees<br><span
                                            class="h3">{{ $summary['employees'] ? number_format($summary['employees']) : '—' }}</span>
                                    </div>
                                </div>
                                <div class="col-6 col-md">
                                    <div class="p-2 border rounded">Market Cap<br><span
                                            class="h3">{{ $fmtMoney($summary['market_cap']) }}</span></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header fw-semibold">Revenue Chart</div>
                        <div class="card-body">
                            <canvas id="revChart" height="120"></canvas>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header fw-semibold">Revenue History</div>
                        <div class="card-body p-0">
                            <div class="dt-responsive table-responsive bg-white rounded-3 border">
                                <table class="table table-hover advance-datatable align-middle mb-0" id="divTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Fiscal End Date</th>
                                            <th>Revenue</th>
                                            <th>Change</th>
                                            <th>Growth</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($annual_rows as $r)
                                            <tr>
                                                <td>{{ \Carbon\Carbon::parse($r['date'])->format('M d, Y') }}</td>
                                                <td>{{ $fmtMoney($r['revenue']) }}</td>
                                                <td>{{ $r['change'] === null ? '—' : $fmtMoney($r['change']) }}</td>
                                                <td>
                                                    @if ($r['growth'] === null)
                                                        —
                                                    @else
                                                        <span
                                                            class="{{ $r['growth'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $fmtPct($r['growth']) }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            const labels = @json($annual_chart['labels']);
            const values = @json($annual_chart['values']);
            const ctx = document.getElementById('revChart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Revenue',
                        data: values
                    }]
                },
                options: {
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        })();
    </script>
@endpush
