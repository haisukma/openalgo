@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Stock Buyback') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Stock Buyback') }}</li>
@endsection

@section('content')
<div class="container" style="padding-top:30px;">
    <!-- <h1 class="mb-4">Stock Buyback Announcements</h1> -->
    <!-- Tabel untuk menampilkan data Buybacks -->
    <table id="buybackTable" class="table table-bordered table-striped table-responsive">
        <thead>
            <tr>
                <th>Ticker</th>
                <th>Company</th>
                <th>Filing Date</th>
                <th>Amount (USD)</th>
                <th>Market Cap</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data as $row)
                <tr>
                    <td>
                        @php
                            $tickers = explode(',', $row['ticker'] ?? '');
                            $linked = $row['linked_tickers'] ?? [];
                        @endphp

                        @foreach ($tickers as $ticker)
                            @php $ticker = trim($ticker); @endphp

                            @if (in_array($ticker, $linked))
                                <a href="https://dev.openalgo.ai/companyoverview/{{ $ticker }}" target="_self">
                                    {{ $ticker }}
                                </a>
                            @else
                                {{ $ticker }}
                            @endif

                            {{ !$loop->last ? ', ' : '' }}
                        @endforeach
                    </td>

                    <td>{{ $row['company'] ?? 'N/A' }}</td>

                    <td>
                        {{ !empty($row['filing_date']) ? \Carbon\Carbon::parse($row['filing_date'])->format('M d, Y') : '-' }}
                    </td>

                    <td>{{ $row['amount_usd'] ?? '-' }}</td>
                    <td>{{ $row['market_cap'] ?? 'N/A' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection

@section('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        let table;

        // Inisialisasi DataTable jika belum ada
        function initDataTable() {
            if (!$.fn.DataTable.isDataTable('#buybackTable')) {
                table = $('#buybackTable').DataTable({
                    paging: true,
                    searching: true,
                    ordering: true,
                    info: true,
                    pageLength: 10,
                    responsive: true
                });
            }
        }

        initDataTable(); // Inisialisasi pertama kali

        // 🚀 Optimasi saat user tekan tombol Back/Forward
        window.addEventListener("pageshow", (event) => {
            const restored = event.persisted || (performance.getEntriesByType("navigation")[0]?.type === "back_forward");
            if (restored) {
                console.log("✅ Page restored from BFCache — skipping reload");
                // Pastikan DataTable tetap aktif
                if (!$.fn.DataTable.isDataTable('#buybackTable')) {
                    initDataTable();
                }
                // Sembunyikan modal loading jika layout punya
                const loadingEl = document.getElementById("loadingModal");
                if (loadingEl) {
                    const modal = bootstrap.Modal.getInstance(loadingEl) || new bootstrap.Modal(loadingEl);
                    modal.hide();
                }
            }
        });
    });
</script>
@endsection
