@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Technical Analysis Screener') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Technical Analysis Screener') }}</li>
@endsection

@section('page-title', 'Technical Analysis Screener')

@section('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.6.1/css/responsive.bootstrap5.min.css">
<style>
    #tasTable tbody tr:nth-child(even) { background-color: #f9f9f9; }
    #tasTable th { background-color: #007bff; color: white; text-align: center; }
</style>
@endsection

@section('content')
<div class="container-fluid py-4">
    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table id="tasTable" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                <thead>
                    <tr>
                        <th>Symbol</th>
                        <th>Price</th>
                        <th>MA Score</th>
                        <th>Technical Score</th>
                        <th>Oscillators</th>
                        <th>Analyst Price Target</th>
                        <th>Analyst Consensus</th>
                        <th>Market Cap</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.6.1/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.6.1/js/responsive.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {
    $('#tasTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: { details: true },
        pageLength: 25,
        ajax: {
            url: "{{ route('tas.technical-analysis-screener.datatables') }}",
            type: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            error: function(xhr, error, thrown) {
                console.error('DataTables AJAX error', xhr.responseText || error || thrown);
            }
        },
        columns: [
            { 
               data: 'symbol_text',
                name: 'ticker',
                render: function(data, type, row) {
                    // Cek row.symbol_link, bukan row.hasLink
                    if (row.symbol_link) {
                        return `<a href="${row.symbol_link}" target="_blank">${data}</a>`;
                    }
                    return data;
                }
            },
            { data: 'price', name: 'price' },
            { data: 'moving_average_score', name: 'moving_average_score' },
            { data: 'technical_analysis_score', name: 'technical_analysis_score' },
            { data: 'oscillators_score', name: 'oscillators_score' },
            { data: 'analyst_price_target', name: 'analyst_price_target' },
            { data: 'analyst_consensus', name: 'analyst_consensus' },
            { data: 'formatted_market_cap', name: 'market_cap' }
        ]
    });
});
</script>
@endsection
