{{-- resources/views/alphavantage/optionchart/show.blade.php --}}
@php
    $symbol = strtoupper($symbol ?? request()->route('symbol') ?? 'UNKNOWN');
    $source = strtoupper($source ?? 'API');
@endphp

@extends('layouts.app', ['title' => "{$symbol} • Option Chart"])

@section('page-title')
    {{ $symbol }} • {{ __('option_volume') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
    </li>
    <li class="breadcrumb-item active" aria-current="page">{{ $symbol }} Option Volume Chart</li>
@endsection

@section('content')
<div class="col-sm-12">

    {{-- ✅ Sticky Company Navigation (same as Overview tab) --}}
    <div class="col-lg-12 mt-3 company-sticky" id="companySticky">
        <div class="co-compact">
            <x-company.nav :symbol="$symbol" :active="$activeTab ?? 'option_volume'" />
        </div>
    </div>

    <div class="container mt-4">

        <h2 class="mb-4">
            Option Volume Stats for <strong>{{ $symbol }}</strong>
            <small class="text-muted">(Source: {{ $source }})</small>
        </h2>

        {{-- ================= SUMMARY SECTION ================= --}}
        @if(!empty($data['overview']['volume']))
        <div class="card p-3 mb-4 shadow-sm border-0 rounded-3">
            <h4 class="mb-3 fw-semibold">Option Volume Stats</h4>
            <div class="table-responsive">
                <table class="table table-borderless mb-0 align-middle">
                    <tbody>
                        <tr>
                            <th class="text-muted">Call Volume</th>
                            <td>{{ number_format($data['overview']['volume']['call'] ?? 0) }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Put Volume</th>
                            <td>{{ number_format($data['overview']['volume']['put'] ?? 0) }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Total Volume</th>
                            <td>{{ number_format($data['overview']['volume']['total'] ?? 0) }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Put-Call Volume Ratio</th>
                            <td>{{ number_format($data['overview']['volume']['put_call_ratio'] ?? 0, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        @else
            <div class="alert alert-warning">No summary data available.</div>
        @endif

        {{-- ================= HIGHEST VOLUME OPTIONS ================= --}}
        @if(!empty($highestVolume))
        <div class="card p-4 shadow-sm border-0 rounded-3">
            <h4 class="mb-3 fw-semibold">Highest Volume Options</h4>
            <p class="text-muted mb-4">
                Showing results for <strong>{{ $symbol }}</strong>,
                {{ $data['overview']['expiration'] ?? now()->format('Y-m-d') }} (Calls & Puts)
            </p>

            <div class="chart-container" style="height: 700px;">
                <canvas id="volumeBarChart"></canvas>
            </div>
        </div>
        @else
            <div class="alert alert-warning mt-3">No highest volume data available.</div>
        @endif

    </div>
</div>
@endsection

@section('scripts')
@if(!empty($highestVolume))
    <script src="{{ asset('js/vendor/chart.js') }}"></script>
    <script src="{{ asset('js/vendor/chartjs-plugin-datalabels.js') }}"></script>

    <script>
    document.addEventListener("DOMContentLoaded", function () {
        const rawData = @json($highestVolume);

        // Format labels: strike + type indicator (C / P)
        const labels = rawData.map(o => `${o.strike}${o.type === 'call' ? 'C' : 'P'}`);
        const callData = rawData.map(o => o.type === 'call' ? o.volume : 0);
        const putData  = rawData.map(o => o.type === 'put' ? o.volume : 0);

        const ctx = document.getElementById('volumeBarChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Call Volume',
                        data: callData,
                        backgroundColor: '#2ecc71',
                        borderRadius: 8,
                        barThickness: 14,
                    },
                    {
                        label: 'Put Volume',
                        data: putData,
                        backgroundColor: '#e74c3c',
                        borderRadius: 8,
                        barThickness: 14,
                    }
                ]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: true, position: 'top' },
                    title: {
                        display: true,
                        text: 'Top 20 Options by Volume',
                        font: { size: 18, weight: 'bold' }
                    },
                    datalabels: {
                        anchor: 'end',
                        align: 'right',
                        formatter: value => value ? value.toLocaleString() : '',
                        color: '#333',
                        font: { weight: 'bold' }
                    },
                    tooltip: {
                        callbacks: {
                            label: ctx => `${ctx.dataset.label}: ${ctx.formattedValue.toLocaleString()}`
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        title: { display: true, text: 'Volume' },
                        ticks: { callback: val => val.toLocaleString() }
                    },
                    y: {
                        ticks: { autoSkip: false }
                    }
                }
            },
            plugins: [ChartDataLabels],
        });
    });
    </script>
@endif
@endsection
