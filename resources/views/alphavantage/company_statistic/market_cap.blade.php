@extends('layouts.app', ['title' => "{$symbol} • Market Cap"])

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
                        <div class="card-header fw-semibold">{{ $symbol }} Market Cap</div>
                        <div class="card-body">
                            <div class="row g-3 text-center">
                                <div class="col-6 col-md">
                                    <div class="p-2 border rounded">Market Cap<br><span
                                            class="h4">{{ $fmtMoney($summary['market_cap']) }}</span></div>
                                </div>
                                <div class="col-6 col-md">
                                    <div class="p-2 border rounded">Enterprise Value<br><span
                                            class="h4">{{ $fmtMoney($summary['enterprise_value']) }}</span></div>
                                </div>
                                <div class="col-6 col-md">
                                    <div class="p-2 border rounded">1-Year Change<br><span
                                            class="h4">{{ $fmtPct($summary['one_year_change_pct']) }}</span></div>
                                </div>
                                <div class="col-6 col-md">
                                    <div class="p-2 border rounded">Category<br><span
                                            class="h5">{{ $summary['category'] ?? '—' }}</span></div>
                                </div>
                                <div class="col-6 col-md">
                                    <div class="p-2 border rounded">Stock Price<br><span
                                            class="h4">${{ $fmtNum($summary['stock_price'], 2) }}</span></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="fw-semibold">Market Cap Chart</span>
                            {{-- <div>
                                <button class="btn btn-sm btn-outline-secondary me-1" data-range="6m">6m</button>
                                <button class="btn btn-sm btn-outline-secondary me-1" data-range="ytd">YTD</button>
                                <button class="btn btn-sm btn-outline-secondary me-1" data-range="1y">1y</button>
                                <button class="btn btn-sm btn-outline-secondary" data-range="5y">5y</button>
                            </div> --}}
                        </div>
                        <div class="card-body">
                            <canvas id="mcChart" height="120"></canvas>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header fw-semibold">Market Cap History</div>
                        <div class="card-body p-0 mt-3">
                            <div class="dt-responsive table-responsive bg-white rounded-3 border">
                                <table class="table table-hover advance-datatable align-middle mb-0" id="divTable">

                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Market Cap</th>
                                            <th class="text-end">% Change</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($history_rows as $r)
                                            <tr>
                                                <td>{{ \Carbon\Carbon::parse($r['date'])->format('M d, Y') }}</td>
                                                <td>{{ $fmtMoney($r['value']) }}</td>
                                                <td class="text-end">
                                                    @php $p=$r['pct']; @endphp
                                                    @if ($p === null)
                                                        —
                                                    @else
                                                        <span
                                                            class="{{ $p >= 0 ? 'text-success' : 'text-danger' }}">{{ $fmtPct($p) }}</span>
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


{{-- Chart.js --}}
@push('scripts')
    <script>
        (function() {
            const labels = @json($series['labels']);
            const values = @json($series['values']);

            function filterRange(range) {
                const L = labels.length;
                const today = new Date(labels[L - 1]);
                let startIdx = 0;

                function since(days) {
                    const startDate = new Date(today);
                    startDate.setDate(startDate.getDate() - days);
                    for (let i = L - 1; i >= 0; i--) {
                        if (new Date(labels[i]) >= startDate) startIdx = i;
                    }
                }

                if (range === '6m') since(183);
                else if (range === '1y') since(366);
                else if (range === '5y') since(366 * 5);
                else if (range === 'ytd') {
                    const y0 = new Date(today.getFullYear(), 0, 1);
                    for (let i = L - 1; i >= 0; i--) {
                        if (new Date(labels[i]) >= y0) startIdx = i;
                    }
                }
                return {
                    labels: labels.slice(startIdx),
                    values: values.slice(startIdx)
                };
            }

            const ctx = document.getElementById('mcChart').getContext('2d');
            let data = filterRange('1y');
            let chart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'Market Cap',
                        data: data.values,
                        fill: true
                    }]
                },
                options: {
                    scales: {
                        y: {
                            ticks: {
                                callback: v => v
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });

            document.querySelectorAll('[data-range]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const r = btn.getAttribute('data-range');
                    const d = filterRange(r);
                    chart.data.labels = d.labels;
                    chart.data.datasets[0].data = d.values;
                    chart.update();
                });
            });
        })();
    </script>
@endpush
