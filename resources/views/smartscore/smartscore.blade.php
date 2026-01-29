@php
use Illuminate\Support\Str;
@endphp

@extends('layouts.app')

@section('page-title')
    <h2>{{ __('Top Smart Score Stocks') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Top Smart Score') }}</li>
@endsection

@section('content')
<div class="card" style="--bs-card-bg: none;">
    <div class="card-body">

        {{-- FILTER FORM --}}
        <form method="GET" class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label">Symbol</label>
                <input type="text" 
                       name="symbol" 
                       class="form-control" 
                       value="{{ request('symbol') }}"
                       placeholder="e.g., BBCA, BBRI"
                       autocomplete="off">
            </div>

            <div class="col-md-4">
                <label class="form-label">Min Score</label>
                <select name="min_score" class="form-select">
                    <option value="">All Scores</option>
                    @for ($i = 1; $i <= 10; $i++)
                        <option value="{{ $i }}" {{ request('min_score') == $i ? 'selected' : '' }}>
                            {{ $i }}+
                        </option>
                    @endfor
                </select>
            </div>

            <div class="col-md-4 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search me-1"></i>Search
                </button>
                <a href="{{ url()->current() }}" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle me-1"></i>Clear
                </a>
            </div>
        </form>

        {{-- Active Filters --}}
        @if(request()->hasAny(['symbol', 'min_score']))
        <div class="alert alert-light border mb-3 py-2">
            <small class="text-muted">Active filters:</small>
            @if(request('symbol'))
                <span class="badge bg-primary me-2">
                    <i class="bi bi-tag me-1"></i>Symbol: {{ request('symbol') }}
                </span>
            @endif
            @if(request('min_score'))
                <span class="badge bg-success me-2">
                    <i class="bi bi-bar-chart me-1"></i>Min Score: {{ request('min_score') }}+
                </span>
            @endif
            <a href="{{ url()->current() }}" class="badge bg-secondary text-decoration-none">
                <i class="bi bi-x-lg me-1"></i>Clear all
            </a>
        </div>
        @endif

        {{-- Result Summary --}}
        @if($scores->total() > 0)
        <div class="alert alert-info py-2 mb-3">
            <small>
                <i class="bi bi-info-circle me-1"></i>
                Showing {{ $scores->firstItem() }} to {{ $scores->lastItem() }} of {{ $scores->total() }} results
            </small>
        </div>
        @endif

        {{-- TABLE RESULT --}}
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="50">#</th>
                        <th>Ticker</th>
                        <th class="text-center">Score</th>
                        <th class="text-center">Analyst</th>
                        <th class="text-center">Insider</th>
                        <th class="text-center">News</th>
                        <th class="text-center">ROE</th>
                        <th class="text-center">Avg PT</th>
                    </tr>
                </thead>

                <tbody>
                @forelse($scores as $index => $record)
                    <tr>
                        <td class="text-muted">
                            {{ ($scores->currentPage() - 1) * $scores->perPage() + $index + 1 }}
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div>
                                    <a href="{{ url('companyoverview/' . $record->symbol) }}" 
                                       target="_blank"
                                       class="fw-bold text-decoration-none">
                                        {{ $record->symbol }}
                                    </a>
                                    @if(!empty($record->name))
                                    <div class="text-muted small mt-1">
                                        {{ Str::limit($record->name, 30) }}
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="badge 
                                @if($record->score >= 8) bg-success
                                @elseif($record->score >= 6) bg-warning
                                @else bg-danger
                                @endif fs-6">
                                {{ $record->score }}
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="badge 
                                @if($record->analyst_consensus == 'Bullish') bg-success
                                @elseif($record->analyst_consensus == 'Bearish') bg-danger
                                @else bg-secondary
                                @endif">
                                {{ $record->analyst_consensus ?? '-' }}
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="badge 
                                @if($record->insider_action == 'Buying') bg-success
                                @elseif($record->insider_action == 'Selling') bg-danger
                                @else bg-secondary
                                @endif">
                                {{ $record->insider_action ?? '-' }}
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="badge 
                                @if($record->news_sentiment == 'Positive') bg-success
                                @elseif($record->news_sentiment == 'Negative') bg-danger
                                @else bg-secondary
                                @endif">
                                {{ $record->news_sentiment ?? '-' }}
                            </span>
                        </td>
                        <td class="text-center">
                            @if($record->roe)
                                <span class="{{ $record->roe > 0 ? 'text-success' : 'text-danger' }}">
                                    {{ number_format((float)$record->roe, 2) }}%
                                </span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            {{ $record->average_price_target ?? '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5">
                            <div class="text-muted">
                                <i class="bi bi-search display-6 mb-3"></i>
                                <h5>No data found</h5>
                                @if(request()->hasAny(['symbol', 'min_score']))
                                <p class="small">Try adjusting your search criteria</p>
                                @else
                                <p class="small">No smart score data available</p>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        @if($scores->hasPages())
        <div class="mt-3">
            {{ $scores->withQueryString()->links('pagination::bootstrap-5') }}
        </div>
        @endif
    </div>
</div>

<style>
.table td {
    vertical-align: middle;
}
.badge {
    min-width: 70px;
    padding: 5px 10px;
}
</style>
@endsection