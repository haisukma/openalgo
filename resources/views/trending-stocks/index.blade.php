@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Trending Stocks') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Trending Stocks') }}</li>
@endsection

@section('content')
<div class="container" style="padding-top: 30px;">
    <!-- <h1 class="mb-4">Trending Stocks</h1> -->

    <!-- Tab Buttons -->
    <div class="btn-group mb-3" role="group" aria-label="Trending Tabs">
        <button type="button" class="btn btn-danger ipo-tab-btn" data-target="analysts">Trending by Analysts</button>
        <button type="button" class="btn btn-outline-primary ipo-tab-btn" data-target="followers">Trending by Followers</button>
        <button type="button" class="btn btn-outline-primary ipo-tab-btn" data-target="volume">Unusual Volume</button>
    </div>

    <!-- Tab Contents -->
    <div class="tab-content">
        <div class="tab-pane fade show active" id="analysts">
            @include('trending-stocks.partials.table-analysts', ['table' => $data['analysts']])
        </div>
        <div class="tab-pane fade" id="followers">
            @include('trending-stocks.partials.table-followers', ['table' => $data['followers']])
        </div>
        <div class="tab-pane fade" id="volume">
            @include('trending-stocks.partials.table-volume', ['table' => $data['volume']])
        </div>
    </div>
</div>
@endsection

@section('scripts')
<!-- jQuery HARUS duluan -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<!-- DataTables core + Bootstrap 5 + Responsive -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.6.1/css/responsive.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.6.1/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.6.1/js/responsive.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {
    const tables = {};

    // Fungsi inisialisasi DataTable untuk tab tertentu
    function initTable(id) {
        const tableEl = $('#' + id + ' .ipo-table');
        if (tableEl.length && !tables[id]) {
            tables[id] = tableEl.DataTable({
                responsive: true,
                scrollX: true,
                pageLength: 10,
                autoWidth: false,
                order: [],
                language: {
                    search: "Search:",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries",
                    infoEmpty: "No entries available",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "›",
                        previous: "‹"
                    },
                },
            });
        } else if (tables[id]) {
            // Perbaiki kolom saat tab diaktifkan lagi
            tables[id].columns.adjust().responsive.recalc();
        }
    }

    // Inisialisasi tabel pertama saat halaman load
    initTable('analysts');

    // Klik tombol tab
    $('.ipo-tab-btn').click(function() {
        const target = $(this).data('target');

        // Toggle warna tombol
        $('.ipo-tab-btn').removeClass('btn-danger').addClass('btn-outline-primary');
        $(this).removeClass('btn-outline-primary').addClass('btn-danger');

        // Tampilkan tab target
        $('.tab-pane').removeClass('show active');
        $('#' + target).addClass('show active');

        // Inisialisasi DataTable jika belum
        initTable(target);
    });
});
</script>

<style>
.dataTables_wrapper .dataTables_filter input {
    border-radius: 0.5rem;
    padding: 0.25rem 0.5rem;
}
.table-responsive {
    overflow-x: visible !important;
}
</style>
@endsection
