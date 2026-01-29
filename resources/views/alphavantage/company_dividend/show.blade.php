@extends('layouts.app')

@section('page-title')
    @php
        $sym = strtoupper($symbol ?? (request()->route('symbol') ?? ''));
    @endphp
    {{ $sym ? $sym . ' • ' : '' }} {{ __('Company Dividend') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('Company Dividend') }}</li>
@endsection
@section('content')
    @php
        // ===== Helpers umum dari template =====
        $fmtShort = function ($n) {
            if ($n === null || $n === '' || !is_numeric($n)) {
                return '—';
            }
            $n = (float) $n;
            $a = abs($n);
            if ($a >= 1e12) {
                return number_format($n / 1e12, 2) . 'T';
            }
            if ($a >= 1e9) {
                return number_format($n / 1e9, 2) . 'B';
            }
            if ($a >= 1e6) {
                return number_format($n / 1e6, 2) . 'M';
            }
            if ($a >= 1e3) {
                return number_format($n, 0);
            }
            return (string) $n;
        };
        $fmtNum = function ($n) {
            if ($n === null || $n === '' || !is_numeric($n)) {
                return '—';
            }
            return number_format((float) $n, 0);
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

        // ===== Normalisasi company dari $overview agar konsisten dengan template =====
        $company = $overview ?? [];
        $symbol = $symbol ?? $get($company, 'symbol', 'Symbol');
        $name = $get($company, 'name', 'Name', 'company_name') ?? $symbol;
        $sector = $get($company, 'sector', 'Sector');
        $industry = $get($company, 'industry', 'Industry');
        $desc = $get($company, 'description', 'Description');

        $divYield = $get($company, 'dividend_yield', 'DividendYield'); // proporsi atau %
        $activeTab = 'advance-tool-dividends';
    @endphp

    <div class="row">
        <div class="col-sm-12">
            {{-- Nav perusahaan --}}

            <div class="col-lg-12 mt-3 company-sticky" id="companySticky">
                <div class="co-compact">
                    <x-company.nav :symbol="$symbol" :active="$activeTab" />
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-12">
                    @if (!$company)
                        <div class="card">
                            <div class="card-body text-danger">
                                <strong>Couldn’t load overview for “{{ $symbol }}”.</strong><br>
                                No data returned. Try another symbol or wait a moment.
                            </div>
                        </div>
                    @else
                        {{-- Header --}}


                        {{-- Tiles ringkas --}}

                        {{-- Chart --}}
                        <div class="card mb-4">
                            <div class="card-body">
                                <div class="row g-2 g-md-3 mb-3">
                                    {{-- 1 --}}
                                    <div class="col-6 col-md-2">
                                        <div class="border rounded-3 p-2 h-100">
                                            <div class="text-muted small">Last Ex-Dividend Date</div>
                                            @php
                                                $fmtDate = function ($d) {
                                                    if (!$d) {
                                                        return '—';
                                                    }
                                                    try {
                                                        return \Carbon\Carbon::parse($d)->format('M d, Y');
                                                    } catch (\Throwable $e) {
                                                        return '—';
                                                    }
                                                };
                                            @endphp
                                            <div class="fw-semibold small mt-3">{{ $fmtDate($lastExDate) }}</div>
                                            <div class="text-muted small mt-3">Payment date</div>
                                            <div class="small">{{ $fmtDate($lastPayDate) }}</div>
                                        </div>
                                    </div>

                                    {{-- 2 --}}
                                    <div class="col-6 col-md-2">
                                        <div class="border rounded-3 p-2 h-100">
                                            <div class="text-muted small">Dividend/Share</div>
                                            <div class="fw-semibold small mt-3">
                                                {{ $lastAmount !== null ? '$' . number_format($lastAmount, 2) : '—' }}
                                            </div>
                                            {{-- <div class="text-muted small mt-3">Frequency</div> --}}
                                            <div class="small">{{ data_get($history, '0.frequency', '—') }}</div>
                                        </div>
                                    </div>

                                    {{-- 3 --}}
                                    <div class="col-6 col-md-2">
                                        <div class="border rounded-3 p-2 h-100">
                                            <div class="text-muted small">Dividend Yield</div>
                                            <div class="fw-semibold small mt-3">{{ $fmtPct($divYield) }}</div>
                                            <div class="text-muted small mt-3">Sector : {{ $sector }}</div>

                                            <div class="text-muted small mt-1">Sector Avg</div>
                                            <div class="small">—</div>
                                        </div>
                                    </div>






                                    {{-- 4 --}}
                                    <div class="col-6 col-md-2">
                                        <div class="border rounded-3 p-2 h-100">
                                            <div class="text-muted small">Payout Ratio</div>
                                            <div class="fw-semibold small">—</div>

                                        </div>
                                    </div>

                                    {{-- 5 --}}

                                    <?php $dg = $dividendGrowth ?? null; ?>
                                    <div class="col-6 col-md-2">
                                        <div class="border rounded-3 p-2 h-100">
                                            <div class="text-muted small">Dividend Growth</div>
                                            @if ($dg && isset($dg['consecutive_years']) && $dg['consecutive_years'] !== null)
                                                <div class="h5 mb-0 mt-3">
                                                    {{ $dg['label'] ?? 'Over ' . $dg['consecutive_years'] . ' years' }}
                                                </div>
                                                @if (!empty($dg['since_year']))
                                                    <div class="text-muted small mt-3">Since {{ $dg['since_year'] }}</div>
                                                @endif
                                            @else
                                                <div class="text-muted">—</div>
                                            @endif

                                        </div>
                                    </div>


                                    {{-- 6 --}}
                                    <div class="col-6 col-md-2">
                                        <div class="border rounded-3 p-2 h-100">
                                            <div class="text-muted small">Analyst Consensus</div>

                                            @php
                                                $raw = $analystConsensus ?? null;
                                                $isArr = is_array($raw);
                                                $label = $isArr
                                                    ? $raw['label'] ?? null
                                                    : ($raw ?? null
                                                        ? (string) $raw
                                                        : null);
                                                $score10 = $isArr
                                                    ? $raw['smart_score'] ?? null
                                                    : $analystScore10 ?? null;
                                                $period = $isArr ? $raw['period'] ?? 'Last 3 Months' : 'Last 3 Months';
                                                $fromDate = $isArr
                                                    ? $raw['period_from'] ?? null
                                                    : \Carbon\Carbon::now()->subMonths(3)->toDateString();
                                                $toDate = $isArr
                                                    ? $raw['period_to'] ?? null
                                                    : \Carbon\Carbon::now()->toDateString();

                                                $consLower = strtolower((string) ($label ?? ''));
                                                $badge = 'bg-secondary';
                                                if (str_contains($consLower, 'strong buy')) {
                                                    $badge = 'bg-success';
                                                } elseif (str_contains($consLower, 'buy')) {
                                                    $badge = 'bg-info'; // ganti 'bg-teal' kalau tidak ada di Bootstrap
                                                } elseif (str_contains($consLower, 'hold')) {
                                                    $badge = 'bg-warning text-dark';
                                                } elseif (str_contains($consLower, 'sell')) {
                                                    $badge = 'bg-danger';
                                                }
                                            @endphp

                                            <div class="fw-semibold small">
                                                @if ($label)
                                                    <span
                                                        class="badge mt-3 {{ $badge }}">{{ $label }}</span>
                                                @else
                                                    —
                                                @endif
                                                {{-- 
                                                @if (!is_null($score10))
                                                    <span
                                                        class="badge bg-primary ms-1">{{ number_format($score10, 1) }}/10</span>
                                                @endif --}}
                                            </div>

                                            <div class="text-muted small mt-3">{{ $period }}</div>
                                            {{-- <div class="small">
                                                {{ $fromDate && $toDate ? $fromDate . ' – ' . $toDate : '—' }}
                                            </div> --}}
                                        </div>
                                    </div>


                                </div>

                                <h2 class="h6 mb-2">Dividend Amount Per Share</h2>
                                <div class="position-relative" style="height:260px">
                                    <canvas id="divChart"></canvas>
                                </div>



                                {{-- Tabel riwayat --}}
                                @php
                                    $fmt = function ($d) use ($fmtDate) {
                                        return $fmtDate($d);
                                    };
                                    $iso = function ($d) {
                                        if (empty($d)) {
                                            return '';
                                        }
                                        try {
                                            return \Carbon\Carbon::parse($d)->format('Y-m-d');
                                        } catch (\Throwable $e) {
                                            return '';
                                        }
                                    };
                                @endphp


                                <h2 class="h6 mb-3">{{ $symbol }} Dividend History</h2>
                                <div class="card-body pt-0">
                                    <div class="dt-responsive table-responsive bg-white">
                                        <table class="table table-hover advance-datatable align-middle mb-0" id="divTable">

                                            <thead>
                                                <tr>
                                                    <th>Ex-Date</th>
                                                    <th>Record Date</th>
                                                    <th>Payment Date</th>
                                                    <th>Frequency</th>
                                                    <th>Declaration Date</th>
                                                    <th class="text-end">Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($history as $row)
                                                    @php
                                                        $ex = $row['ex_dividend_date'] ?? null;
                                                        $rec = $row['record_date'] ?? null;
                                                        $pay = $row['payment_date'] ?? null;
                                                        $dec = $row['declaration_date'] ?? null;
                                                        $freq = $row['frequency'] ?? '—';
                                                        $amt = $row['amount'] ?? null;
                                                        if (is_string($amt)) {
                                                            $amt = str_replace(',', '.', $amt);
                                                        }
                                                        $amt = is_numeric($amt) ? (float) $amt : 0.0;
                                                    @endphp
                                                    <tr>
                                                        <td data-order="{{ $iso($ex) }}">{{ $fmt($ex) }}</td>
                                                        <td data-order="{{ $iso($rec) }}">{{ $fmt($rec) }}</td>
                                                        <td data-order="{{ $iso($pay) }}">{{ $fmt($pay) }}</td>
                                                        <td>{{ $freq }}</td>
                                                        <td data-order="{{ $iso($dec) }}">{{ $fmt($dec) }}</td>
                                                        <td class="text-end">${{ number_format($amt, 2) }}</td>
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
            // pastikan Chart.js sudah ada
            if (typeof window.Chart === 'undefined') {
                console.error('Chart.js gagal dimuat');
                return;
            }

            const labels = @json($chartLabels ?? []);
            const values = @json($chartData ?? []);
            const cv = document.getElementById('divChart');
            if (!cv) return;

            // kalau data kosong, tampilkan placeholder
            if (!Array.isArray(labels) || !Array.isArray(values) || labels.length === 0) {
                const holder = document.createElement('div');
                holder.className = 'text-muted small';
                holder.style.padding = '8px 0';
                holder.textContent = 'No dividend data to display.';
                cv.replaceWith(holder);
                return;
            }

            const ctx = cv.getContext('2d');
            // render setelah layout settle (menghindari width 0 jika parent baru terlihat)
            requestAnimationFrame(() => {
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Dividend/Share (USD)',
                            data: values,
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false, // penting untuk container fixed height
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            }
                        }
                    }
                });
            });
        });
    </script>
@endpush
