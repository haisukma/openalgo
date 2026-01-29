@extends('layouts.app')

{{-- ✅ Bagian Judul Halaman --}}
@section('page-title')
    <h2 class="fw-bold">{{ __('Economic Indicators') }}</h2>
@endsection

{{-- ✅ Breadcrumb --}}
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Economic Indicators') }}</li>
@endsection


@section('content')
<div class="container" style="padding-top:30px;">
    <!-- <h1>Economic Indicators Dashboard</h1> -->

    {{-- Row 1: Key economic indicators --}}
    <div class="row mb-4">
        <div class="col-md-3 card p-3 m-2">
            <h5>Federal Funds Rate</h5>
            <p class="display-6">
                {{ $federalFunds !== null ? number_format((float)$federalFunds, 2) : '-' }}%
            </p>
        </div>
        <div class="col-md-3 card p-3 m-2">
            <h5>Discount Rate</h5>
            <p class="display-6">
                {{ $discountRate !== null ? number_format((float)$discountRate, 2) : '-' }}%
            </p>
        </div>
        <div class="col-md-3 card p-3 m-2">
            <h5>Bank Prime Rate</h5>
            <p class="display-6">
                {{ $bankPrimeRate !== null ? number_format((float)$bankPrimeRate, 2) : '-' }}%
            </p>
        </div>
        <div class="col-md-3 card p-3 m-2">
            <h5>Inflation (CPI)</h5>
            <p class="display-6">
                {{ $cpi !== null ? number_format((float)$cpi, 2) : '-' }}%
            </p>
        </div>
        <div class="col-md-3 card p-3 m-2">
            <h5>Unemployment Rate</h5>
            <p class="display-6">
                {{ $unrate !== null ? number_format((float)$unrate, 2) : '-' }}%
            </p>
        </div>
        <div class="col-md-3 card p-3 m-2">
            <h5>Real GDP Growth (QoQ)</h5>
            <p class="display-6">
                @if($realGdpGrowth !== null)
                    {{ number_format($realGdpGrowth, 2) }}%
                @else
                    -
                @endif
            </p>
        </div>
        <div class="col-md-3 card p-3 m-2">
            <h5>Retail Sales</h5>
            <p class="display-6">
                {{ $retailSales !== null ? '$'.number_format((float)$retailSales, 2) : '-' }}
            </p>
        </div>
    </div>

    {{-- Row 2: Treasury yields --}}
    <div class="row mt-4">
        <div class="col-md-6">
            <h3>Current Treasury Yield Rates</h3>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Tenor</th>
                        <th>Yield (%)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($treasury as $label => $yieldValue)
                        <tr>
                            <td>{{ $label }}</td>
                            <td>{{ $yieldValue !== null ? number_format((float)$yieldValue, 2) : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="col-md-6">
            <h3>Yield Curve Chart</h3>
            <canvas id="yieldChart"></canvas>
            <p class="mt-3 text-muted">
                The chart shows the U.S. Treasury yield curve. The Federal Funds Rate is at 
                <strong>{{ $federalFunds !== null ? number_format((float)$federalFunds, 2) : '-' }}%</strong>.
            </p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('yieldChart').getContext('2d');
    const tenorNames = {!! json_encode(array_keys($treasury)) !!};
    const yieldVals = {!! json_encode(array_values($treasury)) !!}.map(v => v === null ? 0 : parseFloat(v));

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: tenorNames,
            datasets: [{
                label: 'Treasury Yield Curve (%)',
                data: yieldVals,
                borderColor: 'rgb(75, 192, 192)',
                backgroundColor: 'rgb(75, 192, 192)',
                tension: 0.3,
                fill: false,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                datalabels: {
                    align: 'top',
                    anchor: 'end',
                    formatter: (value) => value.toFixed(2) + '%',
                    color: '#333',
                    font: {weight: 'bold'}
                }
            },
            scales: {
                y: {
                    beginAtZero: false,
                    title: {
                        display: true,
                        text: 'Yield (%)'
                    }
                }
            }
        },
        plugins: [ChartDataLabels]
    });
});
</script>

<script src="{{ asset('js/chart2.js') }}"></script>
<script src="{{ asset('js/chartjs-plugin-datalabels.js') }}"></script>
@endsection
