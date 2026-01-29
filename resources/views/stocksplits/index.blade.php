@extends('layouts.app')

@section('page-title')
    <h2>{{ __('Stock Splits') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
    </li>
    <li class="breadcrumb-item" aria-current="page">
        {{ __('Stock Splits') }}
    </li>
@endsection

@section('content')
<div class="container" style="padding-top:30px;">

    @if(session('error'))
        <div class="alert alert-warning">{{ session('error') }}</div>
    @endif

    {{-- Tabs --}}
    <ul class="nav nav-tabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link tab-btn active"
                    data-bs-toggle="tab"
                    data-bs-target="#upcoming"
                    type="button">
                Upcoming
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link tab-btn"
                    data-bs-toggle="tab"
                    data-bs-target="#history"
                    type="button">
                History
            </button>
        </li>
    </ul>

    <div class="tab-content mt-3">

        {{-- ================= UPCOMING ================= --}}
        <div class="tab-pane fade show active" id="upcoming">
            <div class="table-responsive">
                <table id="upcomingTable" class="table table-bordered table-sm nowrap w-100">
                    <thead>
                        <tr>
                            <th>Ticker</th>
                            <th>Company</th>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Split Pattern</th>
                            <th>Ratio</th>
                            <th>URL</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($upcoming as $row)
                        @php
                            $ticker = isset($row['ticker'])
                                ? strtoupper(trim($row['ticker']))
                                : null;
                        @endphp
                        <tr>
                            <td>
                                @if ($ticker && !empty($row['has_symbol']))
                                    <a href="{{ route('companyoverview.show', ['symbol' => $ticker]) }}"
                                       class="link-primary text-decoration-none">
                                        {{ $ticker }}
                                    </a>
                                @else
                                    <span class="text-muted">{{ $ticker ?? '—' }}</span>
                                @endif
                            </td>

                            <td>{{ $row['company'] ?? '—' }}</td>
                            <td>{{ optional($row['effective_date'])->format('M d, Y') }}</td>
                            <td>{{ $row['split_type'] ?? '—' }}</td>
                            <td>{{ $row['split_pattern'] ?? '—' }}</td>
                            <td>{{ $row['ratio_new_per_old'] ?? '—' }}</td>
                            <td>
                                @if(!empty($row['url']))
                                    <a href="{{ $row['url'] }}" target="_blank">Filing</a>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted">
                                No upcoming splits.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ================= HISTORY ================= --}}
        <div class="tab-pane fade" id="history">
            <div class="table-responsive">
                <table id="historyTable" class="table table-bordered table-sm nowrap w-100">
                    <thead>
                        <tr>
                            <th>Ticker</th>
                            <th>Company</th>
                            <th>Date</th>
                            <th>Split Pattern</th>
                            <th>Ratio</th>
                            <th>URL</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($history as $row)
                        @php
                            $ticker = isset($row['ticker'])
                                ? strtoupper(trim($row['ticker']))
                                : null;
                        @endphp
                        <tr>
                            <td>
                                @if ($ticker && !empty($row['has_symbol']))
                                    <a href="{{ route('companyoverview.show', ['symbol' => $ticker]) }}"
                                       class="link-primary text-decoration-none">
                                        {{ $ticker }}
                                    </a>
                                @else
                                    <span class="text-muted">{{ $ticker ?? '—' }}</span>
                                @endif
                            </td>

                            <td>{{ $row['company'] ?? '—' }}</td>
                            <td>{{ optional($row['effective_date'])->format('M d, Y') }}</td>
                            <td>{{ $row['split_type'] ?? '—' }}</td>
                            <td>{{ $row['ratio_new_per_old'] ?? '—' }}</td>
                            <td>
                                @if(!empty($row['url']))
                                    <a href="{{ $row['url'] }}" target="_blank">Filing</a>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">
                                No history splits.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
@endsection

@section('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">

<style>
.nav-tabs .tab-btn {
    background-color: #f8f9fa;
    color: #495057;
    border: 1px solid #dee2e6;
}
.nav-tabs .tab-btn.active {
    background-color: #0d6efd;
    color: #fff;
}
.nav-tabs .tab-btn:hover {
    background-color: #0b5ed7;
    color: #fff;
}
</style>
@endsection

@section('scripts')
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>

<script>
$(function () {
    $('#upcomingTable').DataTable({
        responsive: true,
        pageLength: 10
    });
    $('#historyTable').DataTable({
        responsive: true,
        pageLength: 10
    });
});
</script>
@endsection
