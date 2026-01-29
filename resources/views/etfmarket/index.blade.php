@extends('layouts.app')

@section('page-title')
    <h2>{{ __('Top ETF Gainers') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
    </li>
    <li class="breadcrumb-item active">
        {{ __('Top ETF Gainers') }}
    </li>
@endsection

@section('content')
<div class="container">

@php
    $type   = request('type', 'gainers');
    $search = request('search');
    $sort   = request('sort', 'change_pct');
    $dir    = request('dir', 'desc');

    $labels = [
        'gainers'         => 'Top Gainers',
        'losers'          => 'Top Losers',
        'most-active'     => 'Most Active',
        '52w-high'        => '52 Week High',
        '52w-low'         => '52 Week Low',
        'unusual-volume'  => 'Unusual Volume',
    ];

    $sortLink = function ($label, $column) use ($type, $search, $sort, $dir) {
        $newDir = ($sort === $column && $dir === 'asc') ? 'desc' : 'asc';
        $query = http_build_query([
            'type'   => $type,
            'search' => $search,
            'sort'   => $column,
            'dir'    => $newDir,
        ]);
        return '<a href="?' . $query . '" class="text-decoration-none">' . $label . '</a>';
    };

    // Helper format number ke K, M, B, T
    function formatNumberShort($num) {
        if ($num === null) return '-';
        if ($num >= 1_000_000_000_000) return number_format($num / 1_000_000_000_000, 2) . 'T';
        if ($num >= 1_000_000_000)     return number_format($num / 1_000_000_000, 2) . 'B';
        if ($num >= 1_000_000)         return number_format($num / 1_000_000, 2) . 'M';
        if ($num >= 1_000)             return number_format($num / 1_000, 2) . 'K';
        return number_format($num);
    }
@endphp

<br>

{{-- TABS --}}
<div class="mb-3">
    @foreach ($labels as $key => $label)
        <a href="{{ route('etf.index', ['type' => $key]) }}"
           class="me-2 {{ $type === $key ? 'fw-bold text-primary' : 'text-decoration-none' }}">
            {{ $label }}
        </a>
        @if (!$loop->last)|@endif
    @endforeach
</div>

{{-- SEARCH --}}
<form method="GET" class="row g-2 mb-3">
    <input type="hidden" name="type" value="{{ $type }}">
    <div class="col-md-4">
        <input type="text" name="search" value="{{ $search }}"
               class="form-control form-control-sm" placeholder="Search symbol or name…">
    </div>
    <div class="col-md-2">
        <button class="btn btn-sm btn-primary w-100">Search</button>
    </div>
    @if($search)
        <div class="col-md-2">
            <a href="{{ route('etf.index', ['type' => $type]) }}"
               class="btn btn-sm btn-outline-secondary w-100">Reset</a>
        </div>
    @endif
</form>

{{-- TABLE --}}
<div class="table-responsive">
<table class="table table-bordered table-sm align-middle">
    <thead class="table-light">
    <tr>
        <th>{!! $sortLink('ETF', 'symbol') !!}</th>
        <th class="text-end">{!! $sortLink('Price', 'price') !!}</th>
        <th class="text-end">{!! $sortLink('Change', 'change_pct') !!}</th>
        <th class="text-end">{!! $sortLink('% Change', 'change_pct') !!}</th>
        <th class="text-end">{!! $sortLink('Volume', 'volume') !!}</th>
        <th class="text-end">{!! $sortLink('Avg Volume', 'avg_volume') !!}</th>
        <th class="text-end">{!! $sortLink('AUM', 'aum') !!}</th>
        <th class="text-end">SmartScore</th>
    </tr>
    </thead>

    <tbody>
    @forelse ($data as $row)
        @php
            $changeNominal = ($row->price !== null && $row->change_pct !== null)
                ? $row->price * $row->change_pct / 100
                : null;
        @endphp
        <tr>
            <td>
                <div class="fw-semibold">{{ $row->symbol?->symbol ?? '-' }}</div>
                <div class="text-muted small">{{ $row->symbol?->name ?? '-' }}</div>
            </td>

            <td class="text-end">{{ $row->price !== null ? number_format($row->price, 2) : '-' }}</td>

            <td class="text-end {{ $changeNominal >= 0 ? 'text-success' : 'text-danger' }}">
                {{ $changeNominal !== null ? number_format($changeNominal, 2) : '-' }}
            </td>

            <td class="text-end {{ $row->change_pct >= 0 ? 'text-success' : 'text-danger' }}">
                {{ $row->change_pct !== null ? number_format($row->change_pct, 2).'%' : '-' }}
            </td>

            <td class="text-end">{{ formatNumberShort($row->volume) }}</td>
            <td class="text-end">{{ formatNumberShort($row->avg_volume) }}</td>
            <td class="text-end">{{ formatNumberShort($row->aum) }}</td>

            <td class="text-end fw-semibold">{{ $row->smartScore?->score ?? '-' }}</td>
        </tr>
    @empty
        <tr>
            <td colspan="8" class="text-center text-muted">No data available.</td>
        </tr>
    @endforelse
    </tbody>
</table>
</div>

{{-- PAGINATION --}}
@if($data->hasPages())
    <div class="d-flex justify-content-between align-items-center mt-3">
        <div class="text-muted small">
            Menampilkan {{ $data->firstItem() ?? 0 }}–{{ $data->lastItem() ?? 0 }}
            dari {{ $data->total() }}
        </div>
        <div>
            {{ $data->withQueryString()->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endif

</div>
@endsection
