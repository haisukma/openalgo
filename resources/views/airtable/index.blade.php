@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Unusual Options Activities') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Unusual Options Activities') }}</li>
@endsection

@section('title', 'Airtable Trades')

@section('content')
<div class="container py-4">
    <!-- <h1 class="h4 mb-4">📊 Unusual Stock Activities</h1> -->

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

    {{-- Tabel Trades --}}
    <div class="table-responsive">
        <table id="airtableTable" class="table table-striped table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Symbol</th>
                    <th>Contract</th>
                    <th>Action</th>
                    <th>Trade Price</th>
                    <th>Trade Size</th>
                    <th>Open Interest</th>
                    <th>IVtrades Rank©</th>
                    <th>Total $ Value</th>
                    <th>Side</th>
                    <th>Comment / Observation</th>
                    <th>Summary</th>
                    <th>Trade Summary</th>
                    
                </tr>
            </thead>
            <tbody>
                @forelse($trades as $trade)
                    <tr>
                        <td>{{ $trade['Name'] ?? '-' }}</td>
                        <td>
                            @php $symbol = $trade['SYMBOL'] ?? '-'; @endphp
                            <a href="{{ route('companyoverview.show', $symbol) }}"
                                target="_self">
                                    {{ $symbol }}
                                </a>
                        </td>
                        <td>{{ $trade['CONTRACT'] ?? '-' }}</td>
                        <td>{{ $trade['ACTION'] ?? '-' }}</td>
                        <td>
                            @if(isset($trade['TRADE PRICE']))
                                ${{ number_format((float) str_replace(['$', ','], '', $trade['TRADE PRICE']), 2) }}
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @if(isset($trade['TRADE SIZE']))
                                {{ number_format((float) $trade['TRADE SIZE']) }}
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $trade['Open Interest'] ?? '-' }}</td>
                        <td>{{ $trade['IVtrades Rank©'] ?? '-' }}</td>
                        <td>
                            @if(isset($trade['Size']))
                                ${{ number_format((float) str_replace(['$', ','], '', $trade['Size']), 2) }}
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @php
                                $side = strtoupper($trade['Side'] ?? '');
                                $badgeClass = $side === 'BULL' ? 'success' : ($side === 'BEAR' ? 'danger' : 'secondary');
                            @endphp
                            <span class="badge bg-{{ $badgeClass }}">{{ $side }}</span>
                        </td>
                        <td>{{ $trade['COMMENT/OBSERVATION'] ?? '-' }}</td>
                        <td>{{ $trade['Summary'] ?? '-' }}</td>
                        <td>{{ $trade['Trade summary'] ?? '-' }}</td>
                        
                    </tr>
                @empty
                    <tr>
                        <td colspan="16" class="text-center">No data found</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
    {{-- jQuery & DataTables --}}
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(function () {
            $('#airtableTable').DataTable({
                pageLength: 10,
                order: [[0, "desc"]],
                language: {
                    search: "🔍 Search:",
                    lengthMenu: "Show _MENU_ entries per page",
                    zeroRecords: "No matching trades found",
                    info: "Showing _START_ to _END_ of _TOTAL_ trades",
                    infoEmpty: "No trades available",
                    infoFiltered: "(filtered from _MAX_ total trades)"
                }
            });
        });
    </script>
@endsection
