@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Compare Stocks') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Compare Stocks') }}</li>
@endsection

@section('content')
<div class="container-fluid" style="Padding-top:30px;">
    <!-- <h1>Compare Stocks</h1> -->

    <!-- Sector Filter Dropdown -->
    <div class="mb-3">
        <label for="sectorSelect" class="form-label fw-bold">Filter by Sector:</label>
        <select id="sectorSelect" class="form-select w-auto d-inline-block">
            <option value="">-- All Sectors --</option>
            @foreach($sectors as $sector)
                <option value="{{ $sector }}">{{ $sector }}</option>
            @endforeach
        </select>
    </div>

            @php
            function formatCurrencyShort($value) {
                if (!is_numeric($value)) return $value;
                $absVal = abs($value);

                if ($absVal >= 1_000_000_000_000) {
                    return round($value / 1_000_000_000_000, 2) . 'T';
                } elseif ($absVal >= 1_000_000_000) {
                    return round($value / 1_000_000_000, 2) . 'B';
                } elseif ($absVal >= 1_000_000) {
                    return round($value / 1_000_000, 2) . 'M';
                } else {
                    return number_format($value);
                }
            }
        @endphp

    <!-- DataTables table -->
    <table class="table table-hover align-middle nowrap compare-table" style="width:100%">
        <thead>
            <tr>
                <th>Ticker</th>
                <th>Sector</th>
                <th>Open</th>
                <th>Close</th>
                <th>Low</th>
                <th>High</th>
                <th>Dividend Yield</th>
                <th>Revenue Growth</th>
                <th>Net Income</th>
                <th>Profit Margin</th>
            </tr>
        </thead>
        <tbody>
            @foreach($records as $stock)
                @php
                    $open = is_numeric($stock['open'] ?? 0) ? floatval($stock['open']) : 0;
                    $close = is_numeric($stock['close'] ?? 0) ? floatval($stock['close']) : 0;
                    $low = is_numeric($stock['low'] ?? 0) ? floatval($stock['low']) : 0;
                    $high = is_numeric($stock['high'] ?? 0) ? floatval($stock['high']) : 0;
                    $dividendYield = is_numeric($stock['dividendYield'] ?? 0) ? floatval($stock['dividendYield']) : 0;
                    $revenueGrowth = is_numeric($stock['revenueGrowth'] ?? 0) ? floatval($stock['revenueGrowth']) : 0;
                    $netIncome = is_numeric($stock['netIncome'] ?? 0) ? floatval($stock['netIncome']) : 0;
                    $profitMargin = is_numeric($stock['profitMargin'] ?? 0) ? floatval($stock['profitMargin']) : 0;
                @endphp
                <tr>
                    <td class="fw-bold">
                        @if(!empty($stock['ticker']) && ($stock['hasLink'] ?? false))
                        <a href="{{ route('companyoverview.show', $stock['ticker']) }}"
                            target="_self">
                                {{ $stock['ticker'] }}
                            </a>
                        @else
                            {{ $stock['ticker'] ?? 'N/A' }}
                        @endif
                    </td>
                    <td>{{ $stock['sector'] ?? 'N/A' }}</td>
                    <td>{{ number_format($open, 2) }}</td>
                    <td class="{{ $close > $open ? 'text-success' : 'text-danger' }}">{{ number_format($close, 2) }}</td>
                    <td>{{ number_format($low, 2) }}</td>
                    <td>{{ number_format($high, 2) }}</td>
                    <td>{{ number_format($dividendYield, 4) }}</td>
                    <td class="{{ $revenueGrowth >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($revenueGrowth, 2) }}%</td>
                    <td class="{{ $netIncome >= 0 ? 'text-success' : 'text-danger' }}">
                        ${{ formatCurrencyShort($netIncome) }}
                    </td>
                    <td class="{{ $profitMargin >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($profitMargin, 2) }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Chart -->
    <br/>
    
    <h3 class="mt-5">Visual Comparison</h3>
    <canvas id="stockChart" height="100"></canvas>
</div>

<!-- DataTables CSS & JS -->
<!-- <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script> -->
<link rel="stylesheet" href="{{ asset('css/jquery.dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/responsive.dataTables.min.css') }}">

<script src="{{ asset('js/jquery-3.7.0.min.js') }}"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>

<!-- Chart.js -->
<script src="{{ asset('js/chart.min.js') }}"></script>

<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
    table.dataTable {
        width: 100% !important;
    }
</style>

<script>
$(document).ready(function() {
    // Inisialisasi DataTables
    var table = $('.compare-table').DataTable({
        responsive: true,
        scrollX: true,
        autoWidth: false,
        pageLength: 5,
        lengthMenu: [5, 10, 25, 50],
        dom: '<"top"lf>rt<"bottom"ip><"clear">',
        language: {
            search: "Search:",
            lengthMenu: "Display _MENU_ rows",
            info: "Displaying _START_ To _END_ From _TOTAL_ data",
            paginate: {
                first: "First",
                last: "Last",
                next: "Next",
                previous: "Previous"
            }
        }
    });

    // Filter by Sector langsung di DataTables (kolom index 1)
    $('#sectorSelect').on('change', function() {
        var selected = $(this).val();
        table.column(1).search(selected).draw();
    });

    // Chart.js
    const labels = @json(array_map(fn($item) => $item['ticker'] ?? 'N/A', $records));
    const closePrices = @json(array_map(fn($item) => is_numeric($item['close'] ?? 0) ? (float)($item['close']) : 0, $records));
    const profitMargins = @json(array_map(fn($item) => is_numeric($item['profitMargin'] ?? 0) ? (float)($item['profitMargin']) : 0, $records));

    const ctx = document.getElementById('stockChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Close Price',
                    data: closePrices,
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Profit Margin (%)',
                    data: profitMargins,
                    backgroundColor: 'rgba(255, 206, 86, 0.6)',
                    borderColor: 'rgba(255, 206, 86, 1)',
                    borderWidth: 1,
                    type: 'line',
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            scales: {
                y: {
                    type: 'linear',
                    position: 'left',
                    title: { display: true, text: 'Close Price' }
                },
                y1: {
                    type: 'linear',
                    position: 'right',
                    title: { display: true, text: 'Profit Margin (%)' },
                    grid: { drawOnChartArea: false }
                }
            }
        }
    });
});
</script>
@endsection
