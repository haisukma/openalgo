@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Daily Analyst Ratings') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Daily Analyst Ratings') }}</li>
@endsection

@section('content')
<div class="container" style="padding-top:30px;">
    
    @if(isset($error) && $error)
        <div class="alert alert-danger">
            {{ $error }}
        </div>
    @endif
    
    @if(empty($stocks))
        <div class="alert alert-warning">
            No stocks data available.
        </div>
    @else
        <div class="alert alert-info">
            Showing {{ $total_stocks ?? count($stocks) }} stocks
        </div>

        <div class="table-responsive">
            <table id="secform4-table" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Ticker</th>
                        <th>Company</th>
                        <th>Price</th>
                        <th>Rating</th>
                        <th>Target Price</th>
                        <th>Upside</th>
                        <th>ROE (%)</th>
                        <th>ROA (%)</th>
                        <th>Net Margin (%)</th>
                        <th>Report Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($stocks as $stock)
                        @php
                            // Tentukan class berdasarkan rating
                            $ratingClass = '';
                            $ratingText = strtoupper($stock['rating'] ?? '');
                            
                            if (strpos($ratingText, 'BUY') !== false) {
                                $ratingClass = 'rating-buy';
                            } elseif (strpos($ratingText, 'HOLD') !== false) {
                                $ratingClass = 'rating-hold';
                            } elseif (strpos($ratingText, 'SELL') !== false) {
                                $ratingClass = 'rating-sell';
                            }
                        @endphp
                        <tr>
                            <td>
                                @if ($stock['hasLink'])
                                    <a href="{{ route('companyoverview.show', $stock['ticker']) }}" target="_self">
                                        {{ $stock['ticker'] }}
                                    </a>
                                @else
                                    {{ $stock['ticker'] }}
                                @endif
                            </td>
                            <td>{{ $stock['company'] }}</td>
                            <td>{{ $stock['price_formatted'] ?? '-' }}</td>
                            <td class="{{ $ratingClass }}">{{ $stock['rating'] }}</td>
                            <td>{{ $stock['target_price_formatted'] ?? '-' }}</td>
                            <td>{{ $stock['upside_formatted'] ?? '-' }}</td>
                            <td>{{ $stock['ROE_formatted'] ?? '-' }}</td>
                            <td>{{ $stock['ROA_formatted'] ?? '-' }}</td>
                            <td>{{ $stock['NetMargin_formatted'] ?? '-' }}</td>
                            <td>{{ $stock['date'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

@section('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<style>
    .rating-buy {
        background-color: #d4edda;
        font-weight: bold;
        color: #155724;
    }
    .rating-hold {
        background-color: #fff3cd;
        font-weight: bold;
        color: #856404;
    }
    .rating-sell {
        background-color: #f8d7da;
        font-weight: bold;
        color: #721c24;
    }
    #secform4-table th {
        background-color: #f8f9fa;
        font-weight: 600;
    }
</style>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
    $(document).ready(function() {
        $('#secform4-table').DataTable({
            "pageLength": 25,
            "order": [],
            "language": {
                "search": "Search:",
                "lengthMenu": "_MENU_ entries per page",
                "info": "Showing _START_ to _END_ of _TOTAL_ entries",
                "paginate": {
                    "first": "First",
                    "last": "Last",
                    "next": "Next",
                    "previous": "Previous"
                }
            }
        });
    });
</script>
@endsection