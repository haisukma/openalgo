@php
    $symbol = strtoupper($symbol ?? request()->route('symbol') ?? 'UNKNOWN');
    $source = strtoupper($source ?? 'API');
    
    // Default values untuk menghindari error
    $option_open_interest_stats = $option_open_interest_stats ?? [];
    $open_interest_by_strike = $open_interest_by_strike ?? ['labels' => [], 'call' => [], 'put' => []];
    $option_oi_total_by_expiry = $option_oi_total_by_expiry ?? [];
    $highest_open_interest_options = $highest_open_interest_options ?? [];
    $expiration = $expiration ?? 'N/A';
@endphp

@extends('layouts.app', ['title' => "{$symbol} • Option Open Interest"])

@section('page-title')
    {{ $symbol }} • {{ __('Option Open Interest') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
    </li>
    <li class="breadcrumb-item active" aria-current="page">{{ $symbol }} Open Interest</li>
@endsection

@section('content')
<div class="col-sm-12">

    {{-- ✅ Sticky Company Navigation --}}
    <div class="col-lg-12 mt-3 company-sticky" id="companySticky">
        <div class="co-compact">
            <x-company.nav :symbol="$symbol" :active="$activeTab ?? 'option_openinterest'" />
        </div>
    </div>

    <div class="container mt-4 max-w-7xl mx-auto">

        {{-- HEADER --}}
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-semibold">{{ $symbol }} Open Interest</h1>
                <p class="text-gray-500">
                    Open interest data for {{ $symbol }} options (Source: {{ $source }})
                </p>
            </div>
            <div class="text-right">
                <div class="text-2xl font-bold text-gray-800">
                    Total Open Interest: {{ number_format($option_open_interest_stats['total'] ?? 0) }}
                </div>
            </div>
        </div>

        {{-- CHART 1: Open Interest by Strike --}}
        @if(!empty($open_interest_by_strike['labels']))
        <div class="bg-white rounded-2xl shadow p-6" style="padding-top:20px">
            <h2 class="text-lg font-semibold mb-3 text-center">
                Open Interest by Strike ({{ $expiration }})
            </h2>
            <canvas id="oiByStrikeChart" height="100"></canvas>
        </div>
        <br>
        @else
        <div class="alert alert-warning">No open interest by strike data available.</div>
        @endif

        {{-- STATS --}}
        <div class="bg-white rounded-2xl shadow p-6 grid grid-cols-1 md:grid-cols-4 gap-4 mt-6">
            <div class="text-center">
                <div class="text-gray-500 text-sm">Call Open Interest</div>
                <div class="text-xl font-semibold text-blue-600">
                    {{ number_format($option_open_interest_stats['call'] ?? 0) }}
                </div>
            </div>
            <div class="text-center">
                <div class="text-gray-500 text-sm">Put Open Interest</div>
                <div class="text-xl font-semibold text-red-600">
                    {{ number_format($option_open_interest_stats['put'] ?? 0) }}
                </div>
            </div>
            <div class="text-center">
                <div class="text-gray-500 text-sm">Put/Call Ratio</div>
                <div class="text-xl font-semibold">
                    {{ $option_open_interest_stats['put_call_ratio'] ?? 'N/A' }}
                </div>
            </div>
            <div class="text-center">
                <div class="text-gray-500 text-sm">Sentiment</div>
                @php
                    $ratio = $option_open_interest_stats['put_call_ratio'] ?? 0;
                    $sentiment = 'Neutral';
                    if ($ratio < 0.9) $sentiment = 'Bullish';
                    elseif ($ratio > 1.1) $sentiment = 'Bearish';
                @endphp
                <div class="text-xl font-semibold 
                    {{ $sentiment === 'Bullish' ? 'text-green-600' : ($sentiment === 'Bearish' ? 'text-red-600' : 'text-gray-700') }}">
                    {{ $sentiment }}
                </div>
            </div>
        </div>
        <br>

        {{-- ✅ CHART 2: Highest Open Interest --}}
        @if(!empty($highest_open_interest_options))
        <div class="bg-white rounded-2xl shadow p-6 mt-6" style="padding-top:20px">
            <h2 class="text-lg font-semibold mb-3 text-center">
                Highest Open Interest Options ({{ $expiration }})
            </h2>
            <div style="position: relative; height: 480px; max-height: 480px;">
                <canvas id="highestOIChart"></canvas>
            </div>
        </div>
        <br>
        @else
        <div class="alert alert-warning">No highest open interest data available.</div>
        @endif

        {{-- CHART 3: Open Interest by Expiry --}}
        @if(!empty($option_oi_total_by_expiry))
        <div class="bg-white rounded-2xl shadow p-6 mt-6 mb-10" style="top:20px">
            <h2 class="text-lg font-semibold mb-3 text-center">Open Interest Total by Expiry</h2>
            <canvas id="oiByExpiryChart" height="100"></canvas>
        </div>
        @else
        <div class="alert alert-warning">No expiry data available.</div>
        @endif
    </div>
</div>
@endsection

@section('scripts')
    <script src="{{ asset('js/vendor/chart.js') }}"></script>
    <script src="{{ asset('js/vendor/chartjs-plugin-datalabels.js') }}"></script>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        @if(!empty($open_interest_by_strike['labels']))
        const oiByStrike = {
            labels: {!! json_encode($open_interest_by_strike['labels'] ?? []) !!},
            call: {!! json_encode($open_interest_by_strike['call'] ?? []) !!},
            put: {!! json_encode($open_interest_by_strike['put'] ?? []) !!}
        };

        // Chart 1: OI by Strike
        new Chart(document.getElementById('oiByStrikeChart'), {
            type: 'bar',
            data: {
                labels: oiByStrike.labels,
                datasets: [
                    { 
                        label: 'Call OI', 
                        data: oiByStrike.call, 
                        backgroundColor: '#2ecc71',
                        barPercentage: 0.6
                    },
                    { 
                        label: 'Put OI', 
                        data: oiByStrike.put, 
                        backgroundColor: '#ef4444',
                        barPercentage: 0.6
                    },
                ]
            },
            options: {
                responsive: true,
                plugins: { 
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `${context.dataset.label}: ${context.parsed.y.toLocaleString()}`;
                            }
                        }
                    }
                },
                scales: {
                    x: { 
                        title: { display: true, text: 'Strike Price' },
                        ticks: {
                            maxTicksLimit: 20
                        }
                    },
                    y: { 
                        title: { display: true, text: 'Open Interest' }, 
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
        @endif

        @if(!empty($highest_open_interest_options))
        const topOI = {!! json_encode($highest_open_interest_options) !!};

        // Chart 2: Highest Open Interest
        const ctx2 = document.getElementById('highestOIChart').getContext('2d');
        const barCount = topOI.length;
        const dynamicHeight = Math.min(barCount * 24, 600);
        document.getElementById('highestOIChart').parentNode.style.height = `${dynamicHeight}px`;

        new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: topOI.map(o => `${o.strike}${o.type === 'call' ? 'C' : 'P'}`),
                datasets: [
                    {
                        label: 'Call OI',
                        data: topOI.map(o => o.type === 'call' ? o.open_interest : 0),
                        backgroundColor: '#2ecc71',
                        borderRadius: 10,
                        barThickness: 8,
                        categoryPercentage: 0.75,
                        barPercentage: 0.85,
                    },
                    {
                        label: 'Put OI',
                        data: topOI.map(o => o.type === 'put' ? o.open_interest : 0),
                        backgroundColor: '#ef4444',
                        borderRadius: 10,
                        barThickness: 8,
                        categoryPercentage: 0.75,
                        barPercentage: 0.85,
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
                        text: 'Highest Open Interest Options',
                        font: { size: 18, weight: 'bold' }
                    },
                    datalabels: {
                        anchor: 'end',
                        align: 'right',
                        formatter: value => value ? value.toLocaleString() : '',
                        color: '#333',
                        font: { weight: 'bold', size: 11 }
                    },
                    tooltip: {
                        callbacks: {
                            label: ctx => `${ctx.dataset.label}: ${ctx.formattedValue.toLocaleString()}`
                        }
                    }
                },
                layout: { padding: { right: 30 } },
                scales: {
                    x: {
                        beginAtZero: true,
                        title: { display: true, text: 'Open Interest' },
                        ticks: { callback: val => val.toLocaleString() }
                    },
                    y: {
                        ticks: { autoSkip: false },
                        grid: { drawBorder: false }
                    }
                }
            },
            plugins: [ChartDataLabels],
        });
        @endif

        @if(!empty($option_oi_total_by_expiry))
        const oiByExpiry = {
            labels: {!! json_encode(collect($option_oi_total_by_expiry)->pluck('expiration') ?? []) !!},
            call: {!! json_encode(collect($option_oi_total_by_expiry)->pluck('call_oi') ?? []) !!},
            put: {!! json_encode(collect($option_oi_total_by_expiry)->pluck('put_oi') ?? []) !!}
        };

        // Chart 3: OI by Expiry
        new Chart(document.getElementById('oiByExpiryChart'), {
            type: 'bar',
            data: {
                labels: oiByExpiry.labels,
                datasets: [
                    { 
                        label: 'Call OI', 
                        data: oiByExpiry.call, 
                        backgroundColor: '#2ecc71',
                        barPercentage: 0.6
                    },
                    { 
                        label: 'Put OI', 
                        data: oiByExpiry.put, 
                        backgroundColor: '#ef4444',
                        barPercentage: 0.6
                    },
                ]
            },
            options: {
                responsive: true,
                plugins: { 
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `${context.dataset.label}: ${context.parsed.y.toLocaleString()}`;
                            }
                        }
                    }
                },
                scales: {
                    x: { 
                        title: { display: true, text: 'Expiration Date' } 
                    },
                    y: { 
                        title: { display: true, text: 'Open Interest' }, 
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
        @endif
    });
    </script>
@endsection