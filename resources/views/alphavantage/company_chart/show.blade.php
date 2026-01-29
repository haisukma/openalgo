{{-- resources/views/alphavantage/company_chart/show.blade.php --}}

@php
    $symbol = strtoupper($symbol ?? request()->route('symbol') ?? 'UNKNOWN');
    $activeTab = 'advance-tool-chart';
@endphp

@extends('layouts.app', ['title' => "{$symbol} • Company Chart"])

@section('page-title')
    {{ $symbol }} • {{ __('Company Chart') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('companyoverview.show', ['symbol' => $symbol]) }}">{{ $symbol }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Chart') }}</li>
@endsection

@section('content')
<div class="row">
    <div class="col-sm-12">
        {{-- ✅ Tambahkan nav perusahaan agar sama dengan Overview --}}
        <div class="col-lg-12 mt-3 company-sticky" id="companySticky">
            <div class="co-compact">
                <x-company.nav :symbol="$symbol" :active="$activeTab" />
            </div>
        </div>

        {{-- ======= Chart Section ======= --}}
        <div class="row g-4 mt-2">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-body">
                        <h4 class="mb-3">{{ $symbol }} — Price Chart</h4>

                        @if(isset($error))
                            <div class="alert alert-danger mb-0">
                                {{ $error }}
                            </div>
                        @else
                            <div style="position: relative; height: 70vh;">
                                <canvas id="stockChart"></canvas>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection


@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            @if(!isset($error))
                const ctx = document.getElementById('stockChart').getContext('2d');

                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: @json($dates ?? []),
                        datasets: [{
                            label: '{{ $symbol }} Close Price',
                            data: @json($closePrices ?? []),
                            borderColor: 'rgb(54, 162, 235)',
                            backgroundColor: 'rgba(54, 162, 235, 0.15)',
                            tension: 0.25,
                            fill: true,
                            pointRadius: 0,
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: {
                                ticks: { color: '#555' },
                                title: { display: true, text: 'Date' },
                                grid: { display: false }
                            },
                            y: {
                                ticks: { color: '#555' },
                                title: { display: true, text: 'Price (USD)' },
                                grid: { color: 'rgba(200, 200, 200, 0.2)' }
                            }
                        },
                        plugins: {
                            legend: {
                                display: true,
                                labels: { color: '#333', boxWidth: 20 }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return 'Close: $' + context.formattedValue;
                                    }
                                }
                            }
                        }
                    }
                });
            @endif
        });
    </script>
@endpush
