@extends('layouts.app')

@section('page-title')
    <h2 class="fw-bold">{{ __('Largest Companies') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Largest Companies') }}</li>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.6.1/css/responsive.dataTables.min.css">
<style>
    table.dataTable td, table.dataTable th {
        vertical-align: middle;
    }
    .text-right { text-align: right; }
    .muted { color: #6c757d; }
    .small { font-size: .9rem;}
    #largest-companies-table_filter {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }
</style>
@endpush

@section('content')
<div class="container-fluid" style="padding-top:30px;">

    <div class="table-responsive">
        <table id="largest-companies-table" class="display responsive nowrap table table-striped" style="width:100%">
            <thead>
                <tr>
                    <th>Symbol</th>
                    <th>Company</th>
                    <th class="text-right">Market Cap</th>
                    <th class="text-right">Price</th>
                    <th class="text-right">1Y %</th>
                    <th class="text-right">Employees</th>
                    <th class="text-right">Dividend</th>
                    <th class="text-right">Yield</th>
                    <th class="text-right">Revenue</th>
                    <th class="text-right">Net Income</th>
                </tr>
            </thead>
            <tbody>

                @foreach($companies as $c)
                <tr>

                    <td>
                        <a href="{{ route('companyoverview.show', $c['symbol']) }}">
                            {{ $c['symbol'] }}
                        </a>
                    </td>

                    <td class="small">{{ $c['company'] ?? '-' }}</td>

                    {{-- MARKET CAP --}}
                    <td class="text-right">
                        @if(!empty($c['market_cap_formatted']))
                            {{ $c['market_cap_formatted'] }}
                        @elseif(!empty($c['market_cap']))
                            {{ number_format($c['market_cap'], 0, '.', ',') }}
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>

                    {{-- PRICE --}}
                    <td class="text-right">
                        @if(!is_null($c['price']))
                            {{ number_format($c['price'], 2) }}
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>

                    {{-- 1Y CHANGE --}}
                    <td class="text-right">
                        @if(!is_null($c['1y_change']))
                            {{ number_format($c['1y_change'], 2) }}%
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>

                    {{-- EMPLOYEES --}}
                    <td class="text-right">{{ $c['employees'] ?? '-' }}</td>

                    {{-- DIVIDEND --}}
                    <td class="text-right">
                        @if(!is_null($c['dividend']['amount']))
                            {{ number_format($c['dividend']['amount'], 4) }}
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>

                    {{-- YIELD --}}
                    <td class="text-right">
                        @if(!is_null($c['dividend']['yield_percent']))
                            {{ number_format($c['dividend']['yield_percent'], 2) }}%
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>

                    {{-- REVENUE --}}
                    <td class="text-right">
                        @if(!empty($c['earnings']['revenue_formatted']))
                            {{ $c['earnings']['revenue_formatted'] }}
                        @elseif(!empty($c['earnings']['revenue']))
                            {{ number_format($c['earnings']['revenue'], 0, '.', ',') }}
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>

                    {{-- NET INCOME --}}
                    <td class="text-right">
                        @if(!empty($c['earnings']['net_income_formatted']))
                            {{ $c['earnings']['net_income_formatted'] }}
                        @elseif(!empty($c['earnings']['net_income']))
                            {{ number_format($c['earnings']['net_income'], 0, '.', ',') }}
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>

                </tr>
                @endforeach

            </tbody>

        </table>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.6.1/js/dataTables.responsive.min.js"></script>

<script>
$(document).ready(function() {

    const table = $('#largest-companies-table').DataTable({
        responsive: true,
        autoWidth: false,
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        order: [[2, 'desc']], // sort Market Cap DESC
        columnDefs: [
            { targets: [2,3,4,5,6,7,8,9], className: 'text-right' },
            { targets: [0], orderable: true, searchable: false, width: '40px' },
            { targets: [2], width: '80px' }
        ],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search companies..."
        },
        initComplete: function() {
            const wrapper = $('#largest-companies-table_filter');
            const resetBtn = $('<button>')
                .text('Reset')
                .addClass('btn btn-outline-secondary btn-sm')
                .on('click', function() {
                    table.search('').draw();
                });

            wrapper.append(resetBtn);
        }
    });

});
</script>
@endsection
