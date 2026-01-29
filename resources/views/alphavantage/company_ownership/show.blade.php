@extends('layouts.app', ['title' => "{$symbol} • Ownership"])

@section('page-title')
    @php
        $sym = strtoupper($symbol ?? (request()->route('symbol') ?? ''));
    @endphp
    {{ $sym ? $sym . ' • ' : '' }} {{ __('Company Ownership') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Ownership') }}</li>
@endsection



@section('content')
    <div class="row">
        <div class="col-sm-12">


            <div class="col-lg-12 mt-3 company-sticky" id="companySticky">
                <div class="co-compact">
                    <x-company.nav :symbol="$symbol" :active="'advance-tool-ownership'" />
                </div>
            </div>


            <div class="row g-4">
                <div class="col-lg-12">

                    <div class="card mb-3">
                        <div class="card-body bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="mb-0">{{ $symbol }} • {{ __('Ownership Overview') }}</h4>
                                @if ($last_synced_at)
                                    <span class="text-muted small">Last synced: {{ $last_synced_at }}</span>
                                @endif
                            </div>

                            <div class="row g-3">
                                {{-- kartu ringkas --}}
                                @foreach ($cards as $c)
                                    <div class="col-6 col-md-3">
                                        <div class="card h-100">
                                            <div class="card-body">
                                                <div class="text-muted small mb-1">{{ $c['label'] }}</div>
                                                <div class="fs-5 fw-semibold">{{ $c['value'] }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="row mt-3">
                                <div class="col-12 col-lg-6">
                                    <div class="card">
                                        <div class="card-header py-2">
                                            <strong>Ownership Breakdown</strong>
                                        </div>
                                        <div class="card-body">
                                            <div id="ownershipDonut"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 col-lg-6">
                                    <div class="card h-100">
                                        <div class="card-header py-2"><strong>Details</strong></div>
                                        <div class="card-body">
                                            <ul class="list-group">
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span>Insiders</span>
                                                    <strong>{{ number_format($chart['insiders'], 2) }}%</strong>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span>Institutions</span>
                                                    <strong>{{ number_format($chart['institutions'], 2) }}%</strong>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span>Retail / Public</span>
                                                    <strong>{{ number_format($chart['retail'], 2) }}%</strong>
                                                </li>
                                            </ul>
                                            <div class="small text-muted mt-2">
                                                * Retail/Public dihitung: 100 − (Insiders + Institutions).
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        {{-- Placeholder seksi berikut untuk future (kalau nanti integrasi SEC/FMP) --}}
        {{-- <div class="row mt-3">
        <div class="col-12">
            <div class="card"><div class="card-body">Top Shareholders (Coming soon)</div></div>
        </div>
    </div> --}}
    </div>
@endsection




<script>
    document.addEventListener('DOMContentLoaded', function() {
        const el = document.querySelector('#ownershipDonut');
        if (!el) return;

        const chart = new ApexCharts(el, {
            chart: {
                type: 'donut',
                height: 300,
                toolbar: {
                    show: false
                }
            },
            series: [
                {{ $chart['insiders'] }},
                {{ $chart['institutions'] }},
                {{ $chart['retail'] }}
            ],
            labels: ['Insiders', 'Institutions', 'Retail/Public'],
            legend: {
                position: 'bottom'
            },
            dataLabels: {
                enabled: true,
                formatter: (v) => v.toFixed(1) + '%'
            },
            stroke: {
                width: 0
            },
        });
        chart.render();
    });
</script>
