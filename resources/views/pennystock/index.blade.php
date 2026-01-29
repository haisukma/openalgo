@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Penny Stocks') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Penny Stocks') }}</li>
@endsection

@section('title', 'Penny Stocks')

@section('content')
<div class="container py-4" style="padding-top:30px;">
    <!-- <h1 class="h4 mb-4">Penny Stocks Screener</h1> -->

    {{-- Error Handling --}}
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tabel Saham --}}
    <div class="table-responsive">
        <table id="stocksTable" class="table table-striped table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>Symbol</th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Analyst Consensus</th>
                    <th>Target Price</th>
                    <th>Price Change</th>
                    <th>Market Cap</th>
                    <th>Dollar Volume</th>
                    <th>1 Month %</th>
                    <th>Article</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($stockData as $s)
                    <tr>
                        <td>
                            <a href="https://dev.openalgo.ai/companyoverview/{{ data_get($s, 'Symbol', '-') }}" target="_self">
                                {{ data_get($s, 'Symbol', '-') }}
                            </a>
                        </td>
                        <td>{{ $s['Name'] ?? '-' }}</td>
                        <td>{{ isset($s['Price']) ? number_format($s['Price'], 2) : '-' }}</td>
                        <td>{{ $s['Analyst Consensus'] ?? '-' }}</td>
                        <td>{{ $s['Analyst Price Target'] ?? '-' }}</td>
                        <td>
                            @php
                                $change = $s['Price Change'] ?? '';
                                $color = 'black';
                                if (str_contains($change, '▲')) $color = 'green';
                                if (str_contains($change, '▼')) $color = 'red';
                            @endphp
                            <span style="color: {{ $color }};">{{ $change }}</span>
                        </td>

                        <td>{{ $s['Market Cap'] ?? '-' }}</td>
                        <td>{{ $s['Dollar Volume'] ?? '-' }}</td>
                        <td>{{ $s['1 Month %'] ?? '-' }}</td>
                        <td>
                            @if(!empty($s['Article']) && $s['Article'] != "No Article")
                                <p>{{ $s['Article'] }}</p>
                            @else
                                <p>No Article</p>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center">Tidak ada data saham ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
    {{-- jQuery & DataTables --}}
    <script src="{{ asset('js/jquery-3.6.0.min.js') }}"></script>
<script src="{{ asset('js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('js/dataTables.bootstrap5.min.js') }}"></script>



    <script>
        $(function () {
            $('#stocksTable').DataTable({
                pageLength: 10,
                order: [[2, "desc"]],
            });
        });
    </script>
@endsection
