@extends('layouts.app')
@section('page-title')
    <h2>{{ __('IPO Calendar') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('IPO Calendar') }}</li>
@endsection

@section('content')
<div class="container" style="padding-top:30px;">
    <!-- <h1>IPO Calendar</h1> -->

    <!-- Button tabs -->
    <div class="btn-group mb-3" role="group" aria-label="IPO Tabs">
        @foreach($data as $key => $table)
            <button type="button" 
                    class="btn @if($loop->first) btn-danger @else btn-outline-primary @endif ipo-tab-btn" 
                    data-target="{{ $key }}">
                {{ ucfirst($key) }}
            </button>
        @endforeach
    </div>

    <!-- Tab panes -->
    <div class="tab-content">
        @foreach($data as $key => $table)
            <div class="tab-pane @if($loop->first) show active @endif" id="{{ $key }}">
                <table class="table table-hover align-middle nowrap ipo-table" style="width:100%" id="table-{{ $key }}">
                    <thead>
                        <tr>
                            @if(strtolower($key) !== 'withdrawn')
                                <th>Ticker</th>
                            @endif
                            <th>Company Name</th>
                            @foreach($table['header'] as $h)
                                @if(strtolower($key) === 'withdrawn')
                                    @if($h !== 'Company Name')
                                        <th>{{ $h }}</th>
                                    @endif
                                @else
                                    @if($h !== 'Ticker' && $h !== 'Company Name')
                                        <th>{{ $h }}</th>
                                    @endif
                                @endif
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($table['rows'] as $row)
                            <tr>
                                {{-- Paling kiri: Ticker --}}
                                @if(strtolower($key) !== 'withdrawn')
                                    <td>
                                    @if (!empty($row['Ticker']) && !empty($row['has_overview']))
                                        <a href="{{ route('companyoverview.show', ['symbol' => $row['Ticker']]) }}">
                                            {{ $row['Ticker'] }}
                                        </a>
                                    @else
                                        <span class="text-muted">
                                            {{ $row['Ticker'] ?? 'N/A' }}
                                        </span>
                                    @endif
                                    </td>
                                @endif

                                {{-- Kedua: Company Name --}}
                                <td>{{ $row['Company Name'] ?? 'N/A' }}</td>

                                {{-- Kolom lainnya sesuai header --}}
                                @foreach($table['header'] as $h)
                                    @if(strtolower($key) === 'withdrawn')
                                        @if($h !== 'Company Name')
                                            <td>{{ $row[$h] ?? 'N/A' }}</td>
                                        @endif
                                    @else
                                        @if($h !== 'Ticker' && $h !== 'Company Name')
                                            <td>{{ $row[$h] ?? 'N/A' }}</td>
                                        @endif
                                    @endif
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </div>
</div>
@endsection

@section('scripts')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.6.1/css/responsive.dataTables.min.css">

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.6.1/js/dataTables.responsive.min.js"></script>

<script>
$(document).ready(function() {
    // Inisialisasi DataTables tab pertama
    $('.tab-pane.show.active .ipo-table').DataTable({
        responsive: true,
        scrollX: true,
    });

    // Klik tombol tab
    $('.ipo-tab-btn').click(function() {
        var target = $(this).data('target');

        // Toggle warna tombol
        $('.ipo-tab-btn').removeClass('btn-danger').addClass('btn-outline-primary');
        $(this).removeClass('btn-outline-primary').addClass('btn-danger');

        // Tampilkan tab yang dipilih
        $('.tab-pane').removeClass('show active');
        var $tab = $('#' + target).addClass('show active');

        // Inisialisasi DataTable jika belum ada
        if (!$.fn.DataTable.isDataTable('#table-' + target)) {
            $('#table-' + target).DataTable({
                responsive: true,
                scrollX: true,
            });
        } else {
            // Sesuaikan lebar kolom
            $('#table-' + target).DataTable().columns.adjust().responsive.recalc();
        }
    });
});
</script>
@endsection
