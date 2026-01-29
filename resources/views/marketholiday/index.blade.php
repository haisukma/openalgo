@extends('layouts.app')

{{-- ✅ Bagian Judul Halaman --}}
@section('page-title')
    <div class="text-center mt-3 mb-4">
        <h2 class="fw-bold">{{ __('Market Holidays') }}</h2>
        <!-- <p class="text-muted mb-0">{{ __('Daftar hari libur bursa saham per tahun') }}</p> -->
    </div>
@endsection

{{-- ✅ Breadcrumb --}}
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Market Holidays') }}</li>
@endsection

{{-- ✅ Konten Utama --}}
@section('content')
<div class="container py-4">

    {{-- Tombol Tahun --}}
    <div class="d-flex justify-content-center mb-4 flex-wrap gap-2">
        @foreach($data as $year => $table)
            <button type="button"
                class="btn @if($loop->first) btn-danger @else btn-outline-primary @endif tab-btn fw-semibold px-4"
                data-target="{{ $year }}">
                {{ $year }}
            </button>
        @endforeach
    </div>

    {{-- Tabel Data per Tahun --}}
    <div class="tab-content">
        @foreach($data as $year => $table)
            <div class="tab-pane fade @if($loop->first) show active @endif" id="{{ $year }}">
                <div class="card shadow-sm mb-4 border-0" style="--bs-card-bg: none;">
                    <div class="card-body">
                        <h5 class="card-title mb-3">{{ __('Market Holidays for') }} {{ $year }}</h5>
                        <div class="table-responsive">
                            <table class="table table-striped" 
                                   id="table-{{ $year }}" style="width:100%">
                                <thead class="table-light">
                                    <tr>
                                        @foreach($table['header'] as $h)
                                            <th>{{ $h }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($table['rows'] as $row)
                                        <tr>
                                            @foreach($row as $cell)
                                                <td>{{ $cell }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection

{{-- ✅ Script dan Style --}}
@section('scripts')
{{-- jQuery + DataTables --}}
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.6.1/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.6.1/js/responsive.bootstrap5.min.js"></script>

{{-- DataTables CSS --}}
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.6.1/css/responsive.bootstrap5.min.css">

{{-- Style tambahan --}}
<style>
.dataTables_wrapper { width: 100%; overflow-x: auto; }
table.dataTable { white-space: nowrap; }
.tab-btn { transition: all 0.2s ease-in-out; }
.tab-btn:hover { transform: translateY(-1px); }
</style>

{{-- Script inisialisasi --}}
<script>
$(document).ready(function() {
    // Inisialisasi DataTables
    $('.data-table').DataTable({
        responsive: true,
        scrollX: true,
        autoWidth: false,
        language: {
            search: "{{ __('Cari') }}:",
            lengthMenu: "{{ __('Tampilkan _MENU_ data per halaman') }}",
            info: "{{ __('Menampilkan _START_ hingga _END_ dari _TOTAL_ data') }}",
            paginate: {
                previous: "«",
                next: "»"
            }
        }
    });

    // Event Tab Tahun
    $('.tab-btn').click(function() {
        let target = $(this).data('target');
        $('.tab-btn').removeClass('btn-danger').addClass('btn-outline-primary');
        $(this).removeClass('btn-outline-primary').addClass('btn-danger');
        $('.tab-pane').removeClass('show active');
        $('#' + target).addClass('show active');
    });
});
</script>
@endsection
