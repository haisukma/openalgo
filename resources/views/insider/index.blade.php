@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Top Insider Stock') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Top Insider Stock') }}</li>
@endsection

@section('title', 'Top Insider Trading Stocks')

@section('content')
<div class="container-fluid py-4">
    <!-- <h2 class="fw-bold mb-4 text-center">Top Insider Trading Stocks</h2> -->
    <p class="text-muted text-center mb-5">
        Real-time insider trading signals — updated daily using AlphaVantage API data.
    </p>

    <div class="table-responsive shadow-sm p-3 bg-white rounded-3">
        <table id="insiderTable" class="table table-hover align-middle nowrap" style="width:100%">
            <thead class="table">
                <tr>
                    <th>Ticker</th>
                    <th>Trending Since</th>
                    <th>Signal</th>
                    <th>Strategy</th>
                    <th>Reason</th>
                    <th>Transactions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data as $row)
                <tr>
                    <td>
                    <a href="{{ route('companyoverview.show', $row->ticker) }}"
                        class="fw-bold text-primary text-decoration-none">
                        {{ $row->ticker }}
                        </a>
                    </td>
                    <td>{{ $row->trending_since }}</td>
                    <!-- <td>${{ number_format($row->price, 2) }}</td>
                    <td>
                        @if(str_contains($row->price_change, '↑'))
                            <span class="text-success fw-bold">{{ $row->price_change }}</span>
                        @elseif(str_contains($row->price_change, '↓'))
                            <span class="text-danger fw-bold">{{ $row->price_change }}</span>
                        @else
                            <span class="text-muted">{{ $row->price_change }}</span>
                        @endif
                    </td> -->
                    <td>
                        @php
                            $signalClass = match($row->signal_insider) {
                                'Very Positive' => 'badge bg-success',
                                'Positive' => 'badge bg-primary',
                                'Neutral' => 'badge bg-secondary',
                                'Negative' => 'badge bg-danger',
                                default => 'badge bg-light text-dark',
                            };
                        @endphp
                        <span class="{{ $signalClass }}">{{ $row->signal_insider }}</span>
                    </td>
                    <td>{{ $row->strategies }}</td>
                   
                    <td class="text-muted small">{{ $row->signal_reasoning }}</td>
                    <td>
                        <button class="btn btn-outline-dark btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#txModal{{ $row->ticker }}">
                            <i class="fa-solid fa-eye"></i> View
                        </button>

                        <!-- Modal Detail Transactions -->
                        <div class="modal fade" id="txModal{{ $row->ticker }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                                <div class="modal-content shadow-lg rounded-4 border-0">
                                    <div class="modal-header bg-dark text-white">
                                        <h5 class="modal-title" style="color:white">Insider Transactions — {{ $row->ticker }}</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                        
                                    <div class="modal-body p-3">
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered align-middle">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Executive</th>
                                                        <th>Title</th>
                                                        <th>Date</th>
                                                        <th>Shares</th>
                                                        <th>Price</th>
                                                        <th>Type</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($row->activities ?? [] as $tx)
                                                    <tr>
                                                        <td>{{ $tx->executive ?? '-' }}</td>
                                                        <td>{{ $tx->executive_title ?? '-' }}</td>
                                                        <td>{{ $tx->transaction_date ?? '-' }}</td>
                                                        <td>{{ number_format($tx->shares ?? 0, 0) }}</td>
                                                        <td>${{ number_format($tx->share_price ?? 0, 2) }}</td>
                                                        <td>
                                                            @if(($tx->acquisition_or_disposal ?? '') === 'A')
                                                                <span class="badge bg-success">Buy</span>
                                                            @else
                                                                <span class="badge bg-danger">Sell</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                        
                                    <div class="modal-footer">
                                        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- End Modal -->

                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<!-- DataTables CSS & JS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
 

<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<script>
$(document).ready(function() {
    $('#insiderTable').DataTable({
        responsive: true,
        order: [[1, "desc"]],
        pageLength: 25,
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search ticker, strategy..."
        }
    });
});
</script>
@endsection
