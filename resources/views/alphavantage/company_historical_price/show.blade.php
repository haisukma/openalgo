{{-- resources/views/company/historical.blade.php --}}
@extends('layouts.app')

@section('page-title')
    @php
        $sym = strtoupper($symbol ?? (request()->route('symbol') ?? ''));
    @endphp
    {{ $sym ? $sym . ' • ' : '' }} {{ __('Company Historical Prices') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Company Historical Prices') }}</li>
@endsection

@section('content')
    @php
        $fmtNum = fn($n, $d = 2) => is_numeric($n) ? number_format((float) $n, $d) : '—';
        $fmtInt = fn($n) => is_numeric($n) ? number_format((float) $n, 0) : '—';
        $fmtPct = fn($v) => is_numeric($v) ? number_format((float) $v, 2) . '%' : '—';
        $fmtDate = fn($d) => $d ? \Carbon\Carbon::parse($d)->format('M d, Y') : '—';
        $iso = fn($d) => $d ? \Carbon\Carbon::parse($d)->format('Y-m-d') : '';
    @endphp

    <div class="row">
        <div class="col-sm-12">

            <div class="col-lg-12 mt-3 company-sticky" id="companySticky">
                <div class="co-compact">
                    <x-company.nav :symbol="$symbol" active="advance-tool-historical" />
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-12">

                    <div class="card mb-4">
                        <div class="card-body">

                            {{-- filter range saja --}}
                            <div class="d-flex justify-content-end mb-3">
                                <form method="get">
                                    <select name="range" class="form-select form-select-sm" onchange="this.form.submit()">
                                        @foreach (['1M', '3M', '6M', 'YTD', '1Y', 'MAX'] as $opt)
                                            <option value="{{ $opt }}" @selected(($range ?? '1Y') === $opt)>
                                                {{ $opt }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </div>

                            {{-- pager --}}
                            @php
                                $from = $total ? $per * ($page - 1) + 1 : 0;
                                $to = $total ? min($per * $page, $total) : 0;
                            @endphp
                            @if (!empty($showPager))
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <div class="small text-muted">
                                        {{ $total ? $from . ' - ' . $to . ' of ' . $total : '0' }}
                                    </div>
                                    <div class="btn-group">
                                        <a class="btn btn-sm btn-outline-secondary {{ $hasPrev ? '' : 'disabled' }}"
                                            href="{{ request()->fullUrlWithQuery(['page' => max(1, $page - 1)]) }}">‹</a>
                                        <a class="btn btn-sm btn-outline-secondary {{ $hasNext ? '' : 'disabled' }}"
                                            href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}">›</a>
                                    </div>
                                </div>
                            @endif



                            <h2 class="h6 mb-2">{{ $symbol }} Close Price</h2>
                            <div class="position-relative" style="height:260px">
                                <canvas id="priceChart"></canvas>
                            </div>

                            {{-- Tabel riwayat --}}
                            <h2 class="h6 mb-3 mt-4">{{ $symbol }} Historical Prices</h2>
                            <div class="card-body pt-0">

                                <div class="dt-responsive table-responsive bg-white">
                                    <table class="table table-hover advance-datatable align-middle mb-0" id="histTable">

                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th class="text-end">Open</th>
                                                <th class="text-end">High</th>
                                                <th class="text-end">Low</th>
                                                <th class="text-end">Close</th>
                                                <th class="text-end">Adj Close</th>
                                                <th class="text-end">% Change</th>
                                                <th class="text-end">Volume</th>
                                                <th class="text-end">Relative Volume</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($rows as $r)
                                                @php
                                                    $chg = $r['%chg'] ?? null;
                                                    $cls = is_numeric($chg)
                                                        ? ($chg >= 0
                                                            ? 'text-success'
                                                            : 'text-danger')
                                                        : 'text-muted';
                                                @endphp
                                                <tr>
                                                    <td data-order="{{ $iso($r['date'] ?? null) }}">
                                                        {{ $fmtDate($r['date'] ?? null) }}</td>
                                                    <td class="text-end">${{ $fmtNum($r['open'] ?? null) }}</td>
                                                    <td class="text-end">${{ $fmtNum($r['high'] ?? null) }}</td>
                                                    <td class="text-end">${{ $fmtNum($r['low'] ?? null) }}</td>
                                                    <td class="text-end">${{ $fmtNum($r['close'] ?? null) }}</td>
                                                    <td class="text-end">${{ $fmtNum($r['adj'] ?? null) }}</td>
                                                    <td class="text-end {{ $cls }}">
                                                        {{ is_numeric($chg) ? ($chg >= 0 ? '+' : '') . $fmtPct($chg) : '—' }}
                                                    </td>
                                                    <td class="text-end">{{ $fmtInt($r['volume'] ?? null) }}</td>
                                                    <td class="text-end">
                                                        {{ isset($r['rv']) ? number_format($r['rv'], 2) : '—' }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="9" class="text-center text-muted py-4">No data.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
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
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof window.Chart === 'undefined') return;
            const labels = @json(collect($rows ?? [])->pluck('date')->reverse()->values());
            const close = @json(collect($rows ?? [])->pluck('close')->reverse()->values());
            const cv = document.getElementById('priceChart');
            if (!cv) return;
            const ctx = cv.getContext('2d');
            requestAnimationFrame(() => new Chart(ctx, {
                type: 'line',
                data: {
                    labels,
                    datasets: [{
                        label: 'Close (USD)',
                        data: close,
                        borderWidth: 2,
                        fill: false,
                        tension: 0.1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: false
                        }
                    }
                }
            }));
        });
    </script>
@endpush
