@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Compare ETFs') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Compare ETFs') }}</li>
@endsection
@section('content')
<div class="container-fluid" style="padding-top:30px;">
    <!-- <h1>Compare ETFs (Performance)</h1> -->

    <div class="card">
        <div class="card-body">
            @if(count($records) > 0)
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover table-sm w-100" id="etfCompareTable">
                        <thead class="table-light">
                            <tr>
                                <th>Ticker</th>
                                <th>Current Price</th>
                                <th>Dividend Yield (%)</th>
                                <th>1M</th>
                                <th>3M</th>
                                <th>6M</th>
                                <th>1Y</th>
                                <th>YTD</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($records as $row)
                            <tr>
                                                                                
                                <td>
                                @if ($row['hasLink'] ?? false)
                                <a href="{{ route(config('paths.company_overview_route'), $row['Ticker']) }}">
                                    {{ $row['Ticker'] }}
                                </a>
                                @else
                                    {{ $row['Ticker'] }}
                                @endif
                                </td>
                                <td>
                                    {{ isset($row['Current Price']) && is_numeric($row['Current Price']) 
                                        ? number_format((float)$row['Current Price'], 2) 
                                        : 'N/A' }}
                                </td>
                                <td>
                                    {{ isset($row['Dividend Yield (%)']) && is_numeric($row['Dividend Yield (%)']) 
                                        ? number_format((float)$row['Dividend Yield (%)'], 2) . '%' 
                                        : 'N/A' }}
                                </td>
                                @foreach (['1M', '3M', '6M', '1Y', 'YTD'] as $period)
                                    <td>
                                        {{ isset($row[$period]) && is_numeric($row[$period])
                                            ? number_format((float)$row[$period], 2) . '%'
                                            : 'N/A' }}
                                    </td>
                                @endforeach
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="alert alert-warning">
                    No ETF comparison data found.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@section('scripts')
<!-- DataTables CSS & JS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

<script>
    $(document).ready(function () {
        $('#etfCompareTable').DataTable({
            responsive: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            order: [[1, 'desc']], // Sort by current price
            language: {
                search: "Search Tickers:",
                lengthMenu: "Show _MENU_ rows",
                info: "Showing _START_ to _END_ of _TOTAL_ ETFs",
                paginate: {
                    next: "Next",
                    previous: "Previous"
                }
            }
        });
    });
</script>
@endsection
