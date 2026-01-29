@extends('layouts.app')

@section('page-title')
    @php
        $sym = strtoupper($symbol ?? (request()->route('symbol') ?? ''));
    @endphp
    {{ $sym ? $sym . ' • ' : '' }} {{ __('Company Earnings') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Company earnings') }}</li>
@endsection

@section('content')
    @php
        $fmtDate = function ($d) {
            if (empty($d)) {
                return '—';
            }
            try {
                return \Carbon\Carbon::parse($d)->format('M d, Y');
            } catch (\Throwable $e) {
                return '—';
            }
        };
        $fmtPct = function ($v) {
            if ($v === null || $v === '') {
                return '—';
            }
            if (!is_numeric($v)) {
                return e($v);
            }
            $v = (float) $v;
            $p = $v <= 1.2 ? $v * 100 : $v;
            return number_format($p, 2) . '%';
        };
        $get = fn($o, ...$ks) => collect($ks)
            ->map(fn($k) => data_get($o, $k))
            ->first(fn($x) => $x !== null && $x !== '');
        $company = $overview ?? [];
        $symbol = $symbol ?? $get($company, 'symbol', 'Symbol');
        $name = $get($company, 'name', 'Name', 'company_name') ?? $symbol;
        $sector = $get($company, 'sector', 'Sector');
        $industry = $get($company, 'industry', 'Industry');
    @endphp

    <div class="row">
        <div class="col-sm-12">
            {{-- Nav perusahaan (pakai komponen milikmu) --}}

            <div class="col-lg-12 mt-3 company-sticky" id="companySticky">
                <div class="co-compact">
                    <x-company.nav :symbol="$symbol" active="advance-tool-earnings" />
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-12">
                    @if (!$company && empty($quarterly))
                        <div class="card">
                            <div class="card-body text-danger">
                                <strong>Couldn’t load earnings for “{{ $symbol }}”.</strong>
                            </div>
                        </div>
                    @else
                        <div class="card mb-4">
                            <div class="card-body">
                                {{-- Tiles ala TipRanks --}}
                                <div class="row g-2 g-md-3 mb-3">
                                    <div class="col-6 col-md-2">
                                        <div class="border rounded-3 p-2 h-100">
                                            <div class="text-muted small">Last Reported</div>
                                            <div class="fw-semibold small">{{ $fmtDate($last_reported_date) }}</div>
                                            <div class="text-muted small mt-1">EPS (Reported)</div>
                                            <div class="small">
                                                {{ is_numeric($last_reported_eps ?? null) ? number_format($last_reported_eps, 2) : '—' }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <div class="border rounded-3 p-2 h-100">
                                            <div class="text-muted small">TTM EPS</div>
                                            <div class="fw-semibold small">{{ $ttm_eps ?? '—' }}</div>
                                            <div class="text-muted small mt-1">Report Time</div>
                                            <div class="small">{{ $last_report_time ?? '—' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <div class="border rounded-3 p-2 h-100">
                                            <div class="text-muted small">YoY EPS (Annual)</div>
                                            <div class="fw-semibold small">
                                                {{ $yoy_eps_annual !== null ? $yoy_eps_annual . '%' : '—' }}</div>
                                            <div class="text-muted small mt-1">YoY EPS (Quarter)</div>
                                            <div class="small">
                                                {{ $yoy_eps_quarter !== null ? $yoy_eps_quarter . '%' : '—' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <div class="border rounded-3 p-2 h-100">
                                            <div class="text-muted small">Avg Surprise (8Q)</div>
                                            <div class="fw-semibold small">
                                                {{ $avg_surprise_8 !== null ? $avg_surprise_8 . '%' : '—' }}</div>
                                            <div class="text-muted small mt-1">Beat Streak</div>
                                            <div class="small">{{ $beat_streak ?? 0 }} {{ __('quarters') }}</div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="border rounded-3 p-2 h-100">
                                            <div class="text-muted small">Company</div>
                                            <div class="fw-semibold small">{{ $name }} <span
                                                    class="text-muted">({{ $symbol }})</span></div>
                                            <div class="small text-muted">{{ $sector ?? '—' }} • {{ $industry ?? '—' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <h2 class="h6 mb-2">Quarterly EPS: Reported vs Estimate</h2>
                                <div class="position-relative" style="height:260px">
                                    <canvas id="earningsChart"></canvas>
                                </div>

                                <h2 class="h6 mb-3 mt-4">{{ $symbol }} Earnings History</h2>
                                <div class="card-body pt-0">
                                    <div class="dt-responsive table-responsive bg-white">
                                        <table class="table table-hover advance-datatable align-middle mb-0" id="earnTable">
                                            <thead>
                                                <tr>
                                                    <th>Reported Date</th>
                                                    <th>Fiscal Date</th>

                                                    <th class="text-end">EPS</th>
                                                    <th class="text-end">Estimate</th>
                                                    <th class="text-end">Surprise</th>
                                                    <th class="text-end">Surprise %</th>
                                                    <th>Time</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($quarterly as $q)
                                                    @php
                                                        $rep = is_numeric($q['reportedEPS'] ?? null)
                                                            ? (float) $q['reportedEPS']
                                                            : null;
                                                        $est = is_numeric($q['estimatedEPS'] ?? null)
                                                            ? (float) $q['estimatedEPS']
                                                            : null;
                                                        $spr = is_numeric($q['surprise'] ?? null)
                                                            ? (float) $q['surprise']
                                                            : null;
                                                        $sprp = is_numeric($q['surprisePercentage'] ?? null)
                                                            ? (float) $q['surprisePercentage']
                                                            : null;
                                                    @endphp
                                                    <tr>
                                                        <td>{{ $q['reportedDate'] ?? '—' }}</td>
                                                        <td
                                                            data-order="{{ \Illuminate\Support\Str::limit($q['fiscalDateEnding'] ?? '', 10, '') }}">
                                                            {{ $q['fiscalDateEnding'] ?? '—' }}
                                                        </td>

                                                        <td class="text-end">
                                                            {{ $rep !== null ? number_format($rep, 2) : '—' }}</td>
                                                        <td class="text-end">
                                                            {{ $est !== null ? number_format($est, 2) : '—' }}</td>
                                                        <td class="text-end">
                                                            {{ $spr !== null ? number_format($spr, 2) : '—' }}</td>
                                                        <td class="text-end">
                                                            {{ $sprp !== null ? number_format($sprp, 2) . '%' : '—' }}</td>
                                                        <td>{{ $q['reportTime'] ?? '—' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Chart.js harus sudah di-load di layout kamu
            const labels = @json($chartLabels ?? []);
            const reported = @json($chartReported ?? []);
            const estimate = @json($chartEstimate ?? []);
            const cv = document.getElementById('earningsChart');
            if (cv && typeof window.Chart !== 'undefined') {
                const ctx = cv.getContext('2d');
                requestAnimationFrame(() => {
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [{
                                    label: 'Reported EPS',
                                    data: reported
                                },
                                {
                                    label: 'Estimate EPS',
                                    data: estimate
                                },
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true
                                }
                            },
                            plugins: {
                                legend: {
                                    position: 'top'
                                }
                            }
                        }
                    });
                });
            }
        });
    </script>
@endpush
