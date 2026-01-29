@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Stocks Screener') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Stocks Screener') }}</li>
@endsection
@section('content')
<div class="container" style="padding-top:30px;">
    <!-- <h2 class="mb-4">📊 Stocks Screener</h2> -->

    <div class="table-responsive">
        <table id="stocksTable" class="table table-striped table-bordered">
            <thead>
                <tr>
                    <th>Symbol</th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>% Change</th>
                    <th>Volume</th>
                    <th>Avg. Volume (3M)</th>
                    <th>Analyst Consensus</th>
                    <th>Analyst Price Target</th>
                    <th>Smart Score</th>
                    <th>Market Cap</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($stocks as $stock)
                <tr>
                    <td>
                        @if (!empty($stock['Symbol']))
                            <a href="{{ url('companyoverview/' . $stock['Symbol']) }}">
                                {{ $stock['Symbol'] }}
                            </a>
                        @else
                            {{ $stock['Symbol'] ?? '' }}
                        @endif
                    </td>
                    <td>{{ $stock['Name'] }}</td>
                    <td>{{ $stock['Price'] }}</td>
                    <td>{{ $stock['% Change'] }}</td>
                    <td>{{ $stock['Volume'] }}</td>
                    <td>{{ $stock['Avg. Volume (3M)'] }}</td>
                    <td>{{ $stock['Analyst Consensus'] }}</td>
                    <td>{{ $stock['Analyst Price Target'] }}</td>
                    <td><strong>{{ $stock['Smart Score'] }}</strong></td>
                    <td>{{ $stock['Market Cap'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
    $(document).ready(function() {
        $('#stocksTable').DataTable({
            "pageLength": 10,
            "lengthMenu": [ [10, 25, 50, 100], [10, 25, 50, 100] ],
            "order": [[ 2, "desc" ]], // default sort by Price
            "columnDefs": [
                { "orderable": false, "targets": 0 } // disable sorting for Symbol if needed
            ]
        });
    });
</script>
@endsection
