@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Daily Insider Trading') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Daily Insider Trading') }}</li>
@endsection

@section('content')
<div class="container" style="padding-top:30px;">
    <!-- <h1 class="mb-4">Daily Insider Trading</h1> -->

    {{-- Bungkus tabel dengan class table-responsive --}}
    <div class="table-responsive">
        <table id="secFormTable" class="table table-striped table-bordered" style="width:100%">
            <thead>
                <tr>
                    <th>Ticker</th>
                    <th>Company</th>
                    <th>Reporting Owner</th>
                    <th>Transaction Date</th>
                    <th>Transaction Type</th>
                    <th>Value (USD)</th>
                    <th>Form4</th>
                </tr>
            </thead>
            <tbody>
                @foreach($records as $record)
                <tr>
                    <td>
                    <a href="{{ route(config('paths.company_overview_route'), $record['ticker']) }}" target="_self">
                        {{ $record['ticker'] }}
                    </a>
                    </td>
                    <td>{{ $record['issuer_name'] }}</td>
                    <td>{{ $record['reporting_owner'] }}</td>
                    <td>{{ \Carbon\Carbon::parse($record['transaction_date'])->format('Y-m-d') }}</td>
                    <td>{{ $record['transaction_type'] }}</td>
                    <td>${{ number_format($record['value'], 2) }}</td>
                    <td>
                        <a href="{{ $record['secForm'] }}" target="_blank" download>
                            <i class="fas fa-file-download"></i>
                        </a>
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

<!-- Tambahkan CSS Responsive Extension -->
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

<!-- Tambahkan JS Responsive Extension -->
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>

<!-- Font Awesome untuk icon -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<script>
    $(document).ready(function() {
        $('#secFormTable').DataTable({
            responsive: true,       // Aktifkan responsif
            order: [[3, "desc"]],    // Urutkan berdasarkan Transaction Date desc (kolom ke-4)
            pageLength: 25
        });
    });
</script>
@endsection
