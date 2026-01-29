@extends('layouts.app')

@section('page-title')
<div class="d-flex align-items-center gap-2">
    <h2 class="fw-bold mb-0">
        {{ __('ETF Screener') }}
    </h2>
    <p class="text-muted small mb-0">(ETF Market Data Analysis)</p>
</div>
@endsection

@section('content')
<div class="container-fluid">
    <!-- Dashboard Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow border-0">
                <div class="card-header bg-primary text-white py-3">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-chart-line fa-lg me-3"></i>
                        <h4 class="mb-0" style="color:white">ETF Screener Dashboard</h4>
                    </div>
                </div>
                <div class="card-body py-4">
                    <div class="row">
                        <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded-circle p-3 me-3">
                                    <i class="fas fa-database text-primary fa-lg"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1">Total Records</h6>
                                    <h3 class="fw-bold mb-0">{{ $etfData->total() }}</h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded-circle p-3 me-3">
                                    <i class="fas fa-calendar-alt text-primary fa-lg"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1">Latest Data</h6>
                                    <h5 class="fw-bold mb-0">
                                        @if(isset($dateRange['latest']))
                                            {{ \Carbon\Carbon::parse($dateRange['latest'])->format('M d, Y') }}
                                        @else
                                            N/A
                                        @endif
                                    </h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="alert alert-light border mb-0">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-info-circle text-info me-2"></i>
                                    <small class="mb-0">
                                        Use filters below to screen ETFs by symbol, date, analyst consensus, and other criteria.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow border-0">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="mb-0 fw-semibold">
                        <i class="fas fa-filter text-primary me-2"></i>Filters
                    </h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('etfscreen.index') }}" id="filterForm" class="row g-3">
                        <!-- Basic Filters -->
                        <div class="col-lg-4 col-md-6">
                            <label for="search" class="form-label fw-medium">Search Symbol/Name</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" class="form-control" id="search" name="search" 
                                       value="{{ $filters['search'] ?? '' }}" 
                                       placeholder="Enter symbol or company name...">
                            </div>
                        </div>
                        
                        <div class="col-lg-3 col-md-6">
                            <label for="date" class="form-label fw-medium">Specific Date</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-calendar"></i>
                                </span>
                                <input type="date" class="form-control" id="date" name="date" 
                                       value="{{ $filters['snapshot_date'] ?? '' }}">
                            </div>
                            @if(isset($dateRange['latest']))
                            <small class="text-muted mt-1 d-block">
                                Latest: {{ \Carbon\Carbon::parse($dateRange['latest'])->format('M d, Y') }}
                            </small>
                            @endif
                        </div>
                        
                        <div class="col-lg-3 col-md-6">
                            <label for="analyst_consensus" class="form-label fw-medium">Analyst Consensus</label>
                            <select class="form-select" id="analyst_consensus" name="analyst_consensus">
                                <option value="">All Consensus</option>
                                @foreach($consensusOptions ?? ['Strong Buy', 'Buy', 'Hold', 'Sell', 'Strong Sell', 'Underperform'] as $option)
                                <option value="{{ $option }}" 
                                    {{ ($filters['analyst_consensus'] ?? '') == $option ? 'selected' : '' }}>
                                    {{ $option }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-lg-2 col-md-6 d-flex align-items-end">
                            <div class="d-flex gap-2 w-100" style="padding-bottom:10px">
                                <button type="submit" class="btn btn-primary flex-grow-1">
                                    <i class="fas fa-search me-2"></i>Search
                                </button>
                                <button type="button" id="btnResetFilters" class="btn btn-outline-secondary">
                                    <i class="fas fa-redo"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Advanced Filters Toggle -->
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center">
                                <button class="btn btn-link p-0 text-decoration-none" type="button" 
                                        data-bs-toggle="collapse" data-bs-target="#advancedFiltersCollapse">
                                    <i class="fas fa-sliders-h me-1"></i>
                                    <small class="fw-medium">Advanced Filters</small>
                                </button>
                                @if(request()->anyFilled(['search', 'snapshot_date', 'analyst_consensus', 'date_from', 'date_to', 'min_price', 'max_price', 'min_volume']))
                                <a href="{{ route('etfscreen.index') }}" class="text-decoration-none">
                                    <small class="text-primary">
                                        <i class="fas fa-times me-1"></i>Clear all filters
                                    </small>
                                </a>
                                @endif
                            </div>
                        </div>

                        <!-- Advanced Filters Content -->
                        <div class="collapse {{ request()->anyFilled(['date_from', 'date_to', 'min_price', 'max_price', 'min_volume']) ? 'show' : '' }}" 
                             id="advancedFiltersCollapse">
                            <div class="card card-body border-0 bg-light mt-3">
                                <div class="row g-3">
                                    <div class="col-lg-3 col-md-6">
                                        <label for="date_from" class="form-label fw-medium">From Date</label>
                                        <input type="date" class="form-control" id="date_from" name="date_from" 
                                               value="{{ $filters['date_from'] ?? '' }}">
                                    </div>
                                    <div class="col-lg-3 col-md-6">
                                        <label for="date_to" class="form-label fw-medium">To Date</label>
                                        <input type="date" class="form-control" id="date_to" name="date_to" 
                                               value="{{ $filters['date_to'] ?? '' }}">
                                    </div>
                                    <div class="col-lg-2 col-md-4 d-flex align-items-end">
                                        <button type="button" id="btnLast7Days" class="btn btn-outline-primary btn-sm w-100">
                                            <i class="fas fa-clock me-1"></i>Last 7 Days
                                        </button>
                                    </div>
                                    <div class="col-lg-2 col-md-4">
                                        <label for="min_price" class="form-label fw-medium">Min Price ($)</label>
                                        <input type="number" step="0.01" class="form-control" id="min_price" name="min_price" 
                                               value="{{ $filters['min_price'] ?? '' }}" placeholder="0.00">
                                    </div>
                                    <div class="col-lg-2 col-md-4">
                                        <label for="max_price" class="form-label fw-medium">Max Price ($)</label>
                                        <input type="number" step="0.01" class="form-control" id="max_price" name="max_price" 
                                               value="{{ $filters['max_price'] ?? '' }}" placeholder="1000.00">
                                    </div>
                                    <div class="col-lg-3 col-md-6">
                                        <label for="min_volume" class="form-label fw-medium">Min Volume</label>
                                        <input type="number" class="form-control" id="min_volume" name="min_volume" 
                                               value="{{ $filters['min_volume'] ?? '' }}" placeholder="1000">
                                    </div>
                                    <div class="col-lg-3 col-md-6">
                                        <label for="per_page" class="form-label fw-medium">Results per page</label>
                                        <select class="form-select" id="per_page" name="per_page">
                                            <option value="20" {{ ($filters['per_page'] ?? 20) == 20 ? 'selected' : '' }}>20</option>
                                            <option value="50" {{ ($filters['per_page'] ?? 20) == 50 ? 'selected' : '' }}>50</option>
                                            <option value="100" {{ ($filters['per_page'] ?? 20) == 100 ? 'selected' : '' }}>100</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Data Table -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow border-0">
                <div class="card-header bg-white border-bottom py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0 fw-semibold">
                                <i class="fas fa-table text-primary me-2"></i>ETF Data
                            </h5>
                            <small class="text-muted">
                                Showing {{ $etfData->firstItem() ?? 0 }}-{{ $etfData->lastItem() ?? 0 }} of {{ $etfData->total() }} records
                            </small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            @if($etfData->hasPages())
                            <div class="me-3">
                                <small class="text-muted">
                                    Page {{ $etfData->currentPage() }} of {{ $etfData->lastPage() }}
                                </small>
                            </div>
                            @endif
                            
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Symbol</th>
                                    <th>Company</th>
                                    <th class="text-end">Price</th>
                                    <th class="text-end">52W High</th>
                                    <th class="text-end">52W Low</th>
                                    <th class="text-center">Change %</th>
                                    <th class="text-end">Volume</th>
                                    <th class="text-center">Consensus</th>
                                    <th class="text-end">Target</th>
                                    <th class="text-center">Expense Ratio</th>
                                    <th class="text-end">Holdings</th>
                                    <th class="text-end">AUM</th>
                                    <th class="text-center">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($etfData as $etf)
                                @php
                                    $symbolText = 'N/A';
                                    $companyName = '-';
                                    
                                    if ($etf->symbol) {
                                        $symbolText = $etf->symbol->symbol ?? 'N/A';
                                        $companyName = $etf->symbol->name ?? '-';
                                    } else {
                                        try {
                                            $symbolModel = \App\Models\MdSymbol::find($etf->symbol_id);
                                            if ($symbolModel) {
                                                $symbolText = $symbolModel->symbol;
                                                $companyName = $symbolModel->name;
                                            } else {
                                                $symbolText = 'ID:' . $etf->symbol_id;
                                            }
                                        } catch (Exception $e) {
                                            $symbolText = 'ID:' . $etf->symbol_id;
                                        }
                                    }

                                    $volumeFormatted = '';
                                    if ($etf->volume) {
                                        if ($etf->volume >= 1000000) {
                                            $volumeFormatted = number_format($etf->volume / 1000000, 2) . 'M';
                                        } elseif ($etf->volume >= 1000) {
                                            $volumeFormatted = number_format($etf->volume / 1000, 2) . 'K';
                                        } else {
                                            $volumeFormatted = number_format($etf->volume);
                                        }
                                    }

                                    $aumFormatted = '-';
                                    if ($etf->aum) {
                                        if ($etf->aum >= 1000000000) {
                                            $aumFormatted = '$' . number_format($etf->aum / 1000000000, 2) . 'B';
                                        } elseif ($etf->aum >= 1000000) {
                                            $aumFormatted = '$' . number_format($etf->aum / 1000000, 2) . 'M';
                                        } else {
                                            $aumFormatted = '$' . number_format($etf->aum);
                                        }
                                    }

                                    $consensusClass = 'bg-secondary';
                                    if ($etf->analyst_consensus) {
                                        $consensusClass = match($etf->analyst_consensus) {
                                            'Strong Buy', 'Buy' => 'bg-success',
                                            'Sell', 'Underperform' => 'bg-danger',
                                            'Hold' => 'bg-warning',
                                            default => 'bg-secondary'
                                        };
                                    }
                                    
                                    $changeClass = $etf->change_pct >= 0 ? 'text-success' : 'text-danger';
                                @endphp
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-light rounded p-2 me-2">
                                                <i class="fas fa-chart-bar text-primary"></i>
                                            </div>
                                            <div>
                                                <strong class="text-primary d-block">{{ $symbolText }}</strong>
                                                <small class="text-muted">ETF</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="d-inline-block text-truncate" style="max-width: 200px;" 
                                              title="{{ $companyName }}" data-bs-toggle="tooltip">
                                            {{ $companyName }}
                                        </span>
                                    </td>
                                    <td class="text-end fw-semibold">
                                        ${{ number_format($etf->price, 2) }}
                                    </td>
                                    <td class="text-end">
                                        @if($etf->high_52w)
                                            ${{ number_format($etf->high_52w, 2) }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>

                                    <td class="text-end">
                                        @if($etf->low_52w)
                                            ${{ number_format($etf->low_52w, 2) }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill {{ $etf->change_pct >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                            <i class="fas fa-{{ $etf->change_pct >= 0 ? 'arrow-up' : 'arrow-down' }} me-1"></i>
                                            {{ number_format(abs($etf->change_pct), 2) }}%
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <span class="fw-medium" data-bs-toggle="tooltip" 
                                              title="{{ number_format($etf->volume) }}">
                                            {{ $volumeFormatted }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @if($etf->analyst_consensus)
                                            <span class="badge {{ $consensusClass }} px-3 py-2">
                                                {{ $etf->analyst_consensus }}
                                            </span>
                                        @else
                                            <span class="badge bg-secondary px-3 py-2">N/A</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold">
                                        @if($etf->analyst_price_target)
                                            ${{ number_format(floatval(str_replace(['$', ','], '', $etf->analyst_price_target)), 2) }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($etf->expense_ratio)
                                            <span class="badge bg-info px-3 py-2">{{ $etf->expense_ratio }}%</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-medium">
                                        @if($etf->total_holdings)
                                            {{ number_format($etf->total_holdings) }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold">
                                        {{ $aumFormatted }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border">
                                            {{ \Carbon\Carbon::parse($etf->snapshot_date)->format('m/d/Y') }}
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="11" class="text-center py-5">
                                        <div class="text-muted py-5">
                                            <i class="fas fa-database fa-3x mb-3 opacity-25"></i>
                                            <h4 class="fw-semibold mb-3">No ETF data found</h4>
                                            <p class="mb-4">Try adjusting your search filters or clear all filters to see all records.</p>
                                            <a href="{{ route('etfscreen.index') }}" class="btn btn-primary">
                                                <i class="fas fa-redo me-2"></i>Clear All Filters
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination Section -->
                    @if($etfData->hasPages())
                    <div class="card-footer bg-white border-top py-3">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            {{-- Results Info --}}
                            <div class="mb-2 mb-md-0">
                                <p class="mb-0 text-muted small">
                                    Showing 
                                    <span class="fw-semibold">{{ $etfData->firstItem() ?? 0 }}</span> 
                                    to 
                                    <span class="fw-semibold">{{ $etfData->lastItem() ?? 0 }}</span> 
                                    of 
                                    <span class="fw-semibold">{{ $etfData->total() }}</span> 
                                    records
                                    @if(request()->hasAny(['search', 'snapshot_date', 'analyst_consensus', 'date_from', 'date_to', 'min_price', 'max_price', 'min_volume']))
                                    <span class="text-primary ms-2">
                                        <i class="fas fa-filter me-1"></i>Filtered
                                    </span>
                                    @endif
                                </p>
                            </div>
                            
                            {{-- Pagination Links --}}
                            <nav aria-label="ETF Data Pagination">
                                <ul class="pagination pagination-sm mb-0">
                                    {{-- First Page Link --}}
                                    <li class="page-item {{ $etfData->onFirstPage() ? 'disabled' : '' }}">
                                        <a class="page-link" href="{{ $etfData->onFirstPage() ? '#' : $etfData->url(1) }}" 
                                           aria-label="First" {{ $etfData->onFirstPage() ? 'tabindex="-1" aria-disabled="true"' : '' }}>
                                            <i class="fas fa-angle-double-left"></i>
                                        </a>
                                    </li>
                                    
                                    {{-- Previous Page Link --}}
                                    <li class="page-item {{ $etfData->onFirstPage() ? 'disabled' : '' }}">
                                        <a class="page-link" href="{{ $etfData->previousPageUrl() }}" 
                                           aria-label="Previous" {{ $etfData->onFirstPage() ? 'tabindex="-1" aria-disabled="true"' : '' }}>
                                            <i class="fas fa-angle-left"></i>
                                        </a>
                                    </li>
                                    
                                    {{-- Pagination Elements --}}
                                    @php
                                        $current = $etfData->currentPage();
                                        $last = $etfData->lastPage();
                                        $start = max(1, $current - 2);
                                        $end = min($last, $current + 2);
                                        
                                        if ($end - $start < 4) {
                                            if ($start == 1) {
                                                $end = min(5, $last);
                                            } elseif ($end == $last) {
                                                $start = max(1, $last - 4);
                                            }
                                        }
                                    @endphp
                                    
                                    {{-- Show "..." at the beginning if needed --}}
                                    @if($start > 1)
                                    <li class="page-item disabled">
                                        <span class="page-link">...</span>
                                    </li>
                                    @endif
                                    
                                    {{-- Page Numbers --}}
                                    @for ($i = $start; $i <= $end; $i++)
                                    <li class="page-item {{ $i == $current ? 'active' : '' }}">
                                        <a class="page-link" href="{{ $etfData->url($i) }}">
                                            {{ $i }}
                                            @if($i == $current)
                                            <span class="visually-hidden">(current)</span>
                                            @endif
                                        </a>
                                    </li>
                                    @endfor
                                    
                                    {{-- Show "..." at the end if needed --}}
                                    @if($end < $last)
                                    <li class="page-item disabled">
                                        <span class="page-link">...</span>
                                    </li>
                                    @endif
                                    
                                    {{-- Next Page Link --}}
                                    <li class="page-item {{ !$etfData->hasMorePages() ? 'disabled' : '' }}">
                                        <a class="page-link" href="{{ $etfData->nextPageUrl() }}" 
                                           aria-label="Next" {{ !$etfData->hasMorePages() ? 'tabindex="-1" aria-disabled="true"' : '' }}>
                                            <i class="fas fa-angle-right"></i>
                                        </a>
                                    </li>
                                    
                                    {{-- Last Page Link --}}
                                    <li class="page-item {{ !$etfData->hasMorePages() ? 'disabled' : '' }}">
                                        <a class="page-link" href="{{ $etfData->url($last) }}" 
                                           aria-label="Last" {{ !$etfData->hasMorePages() ? 'tabindex="-1" aria-disabled="true"' : '' }}>
                                            <i class="fas fa-angle-double-right"></i>
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                            
                            {{-- Page Selector --}}
                            <div class="mt-2 mt-md-0">
                                <div class="input-group input-group-sm" style="width: 120px;">
                                    <span class="input-group-text bg-transparent border-end-0">
                                        <small>Page</small>
                                    </span>
                                    <input type="number" 
                                           class="form-control border-start-0 text-center" 
                                           id="pageInput" 
                                           min="1" 
                                           max="{{ $etfData->lastPage() }}" 
                                           value="{{ $etfData->currentPage() }}"
                                           style="appearance: textfield;">
                                    <span class="input-group-text bg-transparent border-start-0">
                                        <small>of {{ $etfData->lastPage() }}</small>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Last 7 days button
    const btnLast7Days = document.getElementById('btnLast7Days');
    if (btnLast7Days) {
        btnLast7Days.addEventListener('click', function() {
            const today = new Date();
            const lastWeek = new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000);
            
            document.getElementById('date_from').value = lastWeek.toISOString().split('T')[0];
            document.getElementById('date_to').value = today.toISOString().split('T')[0];
        });
    }
    
    // Reset filters button
    const resetBtn = document.getElementById('btnResetFilters');
    if (resetBtn) {
        resetBtn.addEventListener('click', function() {
            window.location.href = "{{ route('etfscreen.index') }}";
        });
    }
    
    // Auto-focus search input
    const searchInput = document.getElementById('search');
    if (searchInput && !searchInput.value) {
        searchInput.focus();
    }
    
    // Auto-submit on per_page change
    const perPageSelect = document.getElementById('per_page');
    if (perPageSelect) {
        perPageSelect.addEventListener('change', function() {
            document.getElementById('filterForm').submit();
        });
    }
    
    // Toggle advanced filters based on filled fields
    const dateInputs = ['date_from', 'date_to', 'min_price', 'max_price', 'min_volume'];
    let hasAdvancedFilters = false;
    
    dateInputs.forEach(function(fieldId) {
        const field = document.getElementById(fieldId);
        if (field && field.value) {
            hasAdvancedFilters = true;
        }
    });
    
    if (hasAdvancedFilters && !document.querySelector('#advancedFiltersCollapse.show')) {
        const collapse = new bootstrap.Collapse(document.getElementById('advancedFiltersCollapse'));
        collapse.show();
    }
    
    // FIX: Mencegah collapse menutup saat mengklik di dalamnya
    const advancedFiltersCollapse = document.getElementById('advancedFiltersCollapse');
    if (advancedFiltersCollapse) {
        // Mencegah event click di dalam collapse menyebar ke parent
        advancedFiltersCollapse.addEventListener('click', function(e) {
            // Hanya stop propagation jika target adalah input, select, atau button di dalam collapse
            if (e.target.closest('input') || 
                e.target.closest('select') || 
                e.target.closest('button') ||
                e.target.closest('label') ||
                e.target.closest('.form-control') ||
                e.target.closest('.form-select') ||
                e.target.closest('.btn')) {
                e.stopPropagation();
            }
        });
        
        // Mencegah collapse menutup saat focus pada input di dalamnya
        const inputsInsideCollapse = advancedFiltersCollapse.querySelectorAll('input, select');
        inputsInsideCollapse.forEach(input => {
            input.addEventListener('focus', function(e) {
                // Pastikan collapse tetap terbuka saat input difocus
                if (!advancedFiltersCollapse.classList.contains('show')) {
                    const bsCollapse = new bootstrap.Collapse(advancedFiltersCollapse);
                    bsCollapse.show();
                }
            });
            
            input.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        });
    }
    
    // FIX: Mencegah toggle button menutup collapse saat diklik
    const toggleButton = document.querySelector('[data-bs-target="#advancedFiltersCollapse"]');
    if (toggleButton) {
        toggleButton.addEventListener('click', function(e) {
            // Hanya toggle jika benar-benar ingin toggle, bukan karena event lain
            e.stopPropagation();
        });
    }
    
    // Pagination functionality
    const pageInput = document.getElementById('pageInput');
    if (pageInput) {
        pageInput.addEventListener('change', function() {
            const page = parseInt(this.value);
            const lastPage = parseInt(this.max);
            
            if (page >= 1 && page <= lastPage && page !== {{ $etfData->currentPage() }}) {
                const url = new URL(window.location.href);
                url.searchParams.set('page', page);
                window.location.href = url.toString();
            } else {
                this.value = {{ $etfData->currentPage() }};
            }
        });
        
        pageInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                this.blur();
            }
        });
    }

    // Preserve filters in pagination links
    const paginationLinks = document.querySelectorAll('.pagination a');
    paginationLinks.forEach(link => {
        const href = new URL(link.href);
        const currentUrl = new URL(window.location.href);
        
        // Preserve all query parameters
        currentUrl.searchParams.forEach((value, key) => {
            if (key !== 'page' && !href.searchParams.has(key)) {
                href.searchParams.set(key, value);
            }
        });
        
        link.href = href.toString();
    });
    
    // FIX: Tambahkan event listener untuk mencegah klik di luar menutup collapse
    // saat sedang berinteraksi dengan input di dalam collapse
    let isInteractingWithCollapse = false;
    let interactionTimeout;
    
    if (advancedFiltersCollapse) {
        // Saat user mulai berinteraksi dengan elemen di dalam collapse
        advancedFiltersCollapse.addEventListener('mousedown', function(e) {
            if (e.target.closest('input') || 
                e.target.closest('select') || 
                e.target.closest('button') ||
                e.target.closest('.form-control')) {
                isInteractingWithCollapse = true;
                
                // Reset timeout
                if (interactionTimeout) {
                    clearTimeout(interactionTimeout);
                }
                
                // Set timeout untuk reset flag setelah 500ms
                interactionTimeout = setTimeout(() => {
                    isInteractingWithCollapse = false;
                }, 500);
            }
        });
        
        // Saat user melepaskan mouse
        advancedFiltersCollapse.addEventListener('mouseup', function(e) {
            if (isInteractingWithCollapse) {
                // Reset setelah 1 detik
                setTimeout(() => {
                    isInteractingWithCollapse = false;
                }, 1000);
            }
        });
    }
    
    // FIX: Custom handler untuk mencegah collapse Bootstrap default behavior
    document.addEventListener('click', function(e) {
        const collapseElement = document.getElementById('advancedFiltersCollapse');
        const toggleBtn = document.querySelector('[data-bs-target="#advancedFiltersCollapse"]');
        
        if (collapseElement && collapseElement.classList.contains('show')) {
            // Jika klik di luar collapse dan toggle button
            if (!collapseElement.contains(e.target) && 
                !toggleBtn.contains(e.target) &&
                !isInteractingWithCollapse) {
                // Biarkan behavior default (menutup collapse)
                // Tidak melakukan apa-apa
            } else if (isInteractingWithCollapse) {
                // Jika sedang berinteraksi dengan collapse, cegah penutupan
                e.stopPropagation();
                e.preventDefault();
            }
        }
    }, true); // Gunakan capture phase
});
</script>
@endpush

@push('styles')
<style>
.card {
    border-radius: 12px;
    overflow: hidden;
    transition: transform 0.2s ease;
}

.card:hover {
    transform: translateY(-2px);
}

.table th {
    font-weight: 600;
    color: #495057;
    background-color: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
    text-transform: uppercase;
    font-size: 0.85rem;
    letter-spacing: 0.5px;
    white-space: nowrap;
}

.table td {
    vertical-align: middle;
    padding: 1rem;
    border-color: #eff2f7;
}

.table-hover tbody tr {
    transition: background-color 0.15s ease;
}

.table-hover tbody tr:hover {
    background-color: rgba(13, 110, 253, 0.04);
    transform: scale(1.001);
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.badge {
    font-weight: 500;
    padding: 0.5em 1em;
    font-size: 0.85em;
    border-radius: 8px;
    min-width: 80px;
}

.bg-success-subtle {
    background-color: rgba(25, 135, 84, 0.1) !important;
    color: #198754 !important;
}

.bg-danger-subtle {
    background-color: rgba(220, 53, 69, 0.1) !important;
    color: #dc3545 !important;
}

.bg-warning {
    background-color: #ffc107 !important;
    color: #000 !important;
}

.bg-info {
    background-color: #0dcaf0 !important;
    color: #000 !important;
}

.form-control:focus, .form-select:focus {
    border-color: #86b7fe;
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15);
}

.input-group-text {
    background-color: #f8f9fa;
    border-color: #dee2e6;
}

/* Pagination Styles */
.pagination {
    --bs-pagination-color: #495057;
    --bs-pagination-bg: #fff;
    --bs-pagination-border-color: #dee2e6;
    --bs-pagination-hover-color: #0d6efd;
    --bs-pagination-hover-bg: #e9ecef;
    --bs-pagination-hover-border-color: #dee2e6;
    --bs-pagination-focus-color: #0d6efd;
    --bs-pagination-focus-bg: #e9ecef;
    --bs-pagination-focus-box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15);
    --bs-pagination-active-color: #fff;
    --bs-pagination-active-bg: #0d6efd;
    --bs-pagination-active-border-color: #0d6efd;
    --bs-pagination-disabled-color: #6c757d;
    --bs-pagination-disabled-bg: #fff;
    --bs-pagination-disabled-border-color: #dee2e6;
}

.page-link {
    border-radius: 6px;
    margin: 0 2px;
    min-width: 38px;
    text-align: center;
    font-weight: 500;
    border: 1px solid #e9ecef;
    transition: all 0.2s ease;
}

.page-link:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.page-item.active .page-link {
    font-weight: 600;
    box-shadow: 0 2px 8px rgba(13, 110, 253, 0.3);
}

.page-item:not(.active) .page-link:focus {
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15);
}

/* Page input styling */
#pageInput {
    -moz-appearance: textfield;
}

#pageInput::-webkit-outer-spin-button,
#pageInput::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .table-responsive {
        font-size: 0.85rem;
    }
    
    .badge {
        font-size: 0.75em;
        padding: 0.4em 0.8em;
        min-width: 70px;
    }
    
    .table td, .table th {
        padding: 0.75rem 0.5rem;
    }
    
    .card-header h5 {
        font-size: 1rem;
    }
    
    /* Responsive pagination */
    .pagination {
        font-size: 0.875rem;
    }
    
    .page-link {
        min-width: 32px;
        padding: 0.375rem 0.5rem;
        margin: 0 1px;
    }
    
    .card-footer .d-flex {
        flex-direction: column;
        align-items: stretch;
        gap: 1rem;
    }
    
    .card-footer .d-flex > * {
        width: 100%;
        text-align: center;
    }
    
    .card-footer nav {
        order: 2;
    }
    
    .card-footer .input-group {
        order: 3;
        justify-content: center;
    }
    
    .card-footer .mb-2 {
        order: 1;
    }
}

@media (max-width: 576px) {
    .d-flex.gap-2 {
        flex-direction: column;
    }
    
    .d-flex.gap-2 .btn {
        width: 100%;
        margin-bottom: 0.5rem;
    }
}
</style>
@endpush