@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Unemployment Indicator') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Unemployment Indicator') }}</li>
@endsection

@section('content')
<div class="container" style="padding-top:30px;">
    <!-- <h1>Unemployment Rates</h1> -->

    {{-- Row 1: indikator angka terakhir --}}
    <div class="row mb-4">
        <div class="col-md-3 card p-3 m-2">
            <h5>Unemployment Rate</h5>
            <p class="display-6">
                {{ $unrate !== null ? number_format((float)$unrate, 2) : '-' }}%
            </p>
        </div>
    </div>

    {{-- Row 2: tabel + chart --}}
    <div class="row mt-4">
        <div class="col-md-6">
            <h3>Unemployment Rate Table</h3>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Rate (%)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tableData as $row)
                        <tr>
                            <td>{{ $row['observation_date'] }}</td>
                            <td>{{ $row['UNRATE'] !== null ? number_format((float)$row['UNRATE'], 2) : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="col-md-6">
            <h3>Unemployment Rate Trend</h3>
            <canvas id="unemChart"></canvas>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<!-- CSS DataTables -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.6.1/css/responsive.dataTables.min.css">
<script src="https://cdn.datatables.net/responsive/2.6.1/js/dataTables.responsive.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('unemChart').getContext('2d');
    const labels = {!! json_encode($labels) !!};
    const values = {!! json_encode($values) !!}.map(v => v === null ? 0 : parseFloat(v));

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Unemployment Rate (%)',
                data: values,
                borderColor: '#0073e6',
                backgroundColor: 'rgba(0,115,230,0.1)',
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                datalabels: {
                    align: 'top',
                    anchor: 'end',
                    formatter: (value) => value.toFixed(1) + '%',
                    color: '#333',
                    font: {weight: 'bold', size: 10}
                }
            },
            scales: {
                y: {
                    title: {
                        display: true,
                        text: 'Rate (%)'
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
