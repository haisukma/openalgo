@extends('layouts.app')

@php
    $sym = strtoupper($symbol ?? (request()->route('symbol') ?? ''));
@endphp

@section('page-title')
    {{ $sym ? $sym . ' • ' : '' }}{{ __('Dividend Calendar') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">
        {{ $sym ? $sym . ' • ' : '' }}{{ __('Dividend Calendar') }}
    </li>
@endsection

@section('content')
<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-header">
                <div class="container">
                    <h2 class="fw-semibold mb-1">
                        @if($sym)
                            <span class="text-primary">{{ $sym }}</span> • 
                        @endif
                        Dividend Calendar
                        <span class="text-muted">
    — {{ 
        $selectedDate 
            ? \Carbon\Carbon::parse($selectedDate)->format('M j, Y') 
            : now()->format('M j, Y') 
    }}
</span>
                    </h2>

                    {{-- Controls: Horizons & Window --}}
                    @php
                        $horizon = $horizon ?? request('horizon', '3month');
                        $days = isset($days) ? (int) $days : (int) request('days', 14);

                        $hOptions = ['3month' => '3mo', '6month' => '6mo', '12month' => '12mo'];
                        $wOptions = [7, 14, 30];

                        $q = request()->query();
                        unset($q['page']);
                    @endphp

                    <div class="d-flex flex-wrap align-items-center gap-2 small text-muted mb-2 mt-2">
                        <div>
                            <span class="me-1">Horizons:</span>
                            @foreach ($hOptions as $hVal => $hLabel)
                                @php $active = ($horizon === $hVal); @endphp
                                <a class="text-decoration-none {{ $active ? 'fw-semibold text-primary' : 'link-secondary' }}"
                                   href="{{ route('market.dividend_calendar', array_merge($q, ['horizon' => $hVal])) }}">
                                    {{ $hLabel }}
                                </a>
                                @if (!$loop->last)
                                    <span class="mx-1">·</span>
                                @endif
                            @endforeach
                        </div>

                        <span class="mx-2">|</span>

                        <div>
                            <span class="me-1">Window:</span>
                            @foreach ($wOptions as $w)
                                @php $activeW = ((int)$days === (int)$w); @endphp
                                <a class="text-decoration-none {{ $activeW ? 'fw-semibold text-primary' : 'link-secondary' }}"
                                   href="{{ route('market.dividend_calendar', array_merge($q, ['days' => $w])) }}">
                                    {{ $w }}
                                </a>
                                @if (!$loop->last)
                                    <span class="mx-1">·</span>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    {{-- Chips per tanggal dengan auto-scroll --}}
                    <div class="position-relative mt-3">
                        {{-- Tombol navigasi kiri --}}
                        <button class="btn btn-sm btn-light border scroll-btn scroll-left" 
                                onclick="scrollDateChips('left')" 
                                style="position: absolute; left: 0; top: 50%; transform: translateY(-50%); z-index: 10; display: none;">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        
                        {{-- Container chips dengan scroll horizontal --}}
                        <div class="d-flex align-items-stretch gap-3 pb-2 mb-3 date-chips-scroll" 
                             id="dateChipsContainer" 
                             style="padding: 0 40px; scroll-behavior: smooth;">
                            @php
                                $dateGroupsArray = [];
                                $activeIndex = -1;
                                $index = 0;
                            @endphp
                            
                            @forelse($dateGroups as $date => $items)
                                @php
                                    $isActive = ($selectedDate === $date);
                                    try {
                                        $dt = \Carbon\Carbon::parse($date);
                                    } catch (\Exception $e) {
                                        $dt = null;
                                    }
                                    $tickersPreview = collect($items)->pluck('symbol')->take(2)->implode(', ');
                                    $more = max(0, count($items) - 2);
                                    $itemsWithOverview = collect($items)->where('has_overview', true)->count();
                                    $itemsWithLink = collect($items)->where('has_link', true)->count();
                                    
                                    $dateGroupsArray[] = [
                                        'date' => $date,
                                        'isActive' => $isActive,
                                        'index' => $index
                                    ];
                                    
                                    if ($isActive) {
                                        $activeIndex = $index;
                                    }
                                    $index++;
                                @endphp
                                <a href="{{ route('market.dividend_calendar', array_merge($q, ['date' => $date])) }}"
                                   class="text-decoration-none text-reset date-chip-link {{ $isActive ? 'active' : '' }}" 
                                   id="date-chip-{{ $index }}">
                                    <div class="card shadow-sm date-chip {{ $isActive ? 'border-primary border-2 active-chip' : 'border-0' }}" 
                                         style="min-width: 200px; flex-shrink: 0;">
                                        <div class="card-body py-3">
                                            <div class="fw-bold">{{ $dt ? $dt->format('M j') : $date }}</div>
                                            <div class="text-muted small">{{ $dt ? $dt->format('l') : '' }}</div>
                                            <div class="mt-2">
                                                <span class="text-primary fw-semibold">{{ $tickersPreview }}</span>
                                                @if ($more > 0)
                                                    <span class="text-muted">+{{ $more }}</span>
                                                @endif
                                            </div>
                                            @if($itemsWithOverview > 0 || $itemsWithLink > 0)
                                                <div class="mt-1 d-flex gap-1">
                                                    @if($itemsWithOverview > 0)
                                                        <span class="badge bg-success" style="font-size: 0.7em;">
                                                            <i class="fas fa-chart-line me-1"></i> {{ $itemsWithOverview }}
                                                        </span>
                                                    @endif
                                                    @if($itemsWithLink > 0 && $itemsWithLink > $itemsWithOverview)
                                                        <span class="badge bg-info" style="font-size: 0.7em;">
                                                            <i class="fas fa-database me-1"></i> {{ $itemsWithLink }}
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </a>
                            @empty
                                <div class="text-muted py-4 text-center w-100">No Dividend Events</div>
                            @endforelse
                        </div>
                        
                        {{-- Tombol navigasi kanan --}}
                        <button class="btn btn-sm btn-light border scroll-btn scroll-right" 
                                onclick="scrollDateChips('right')" 
                                style="position: absolute; right: 0; top: 50%; transform: translateY(-50%); z-index: 10; display: none;">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>

                    {{-- Info tanggal terpilih --}}
                    <div class="small text-muted mb-2">
                        Showing dividend events on
                        <span class="fw-semibold">
                            {{ $selectedDate ? \Carbon\Carbon::parse($selectedDate)->format('M d, Y') : '—' }}
                        </span>
                        <span class="ms-2">(<span id="totalRecords">{{ count($rows) }}</span> records)</span>
                        
                        {{-- Info overview dan link --}}
                        @if(isset($overviewCount) && isset($totalSymbols))
                            <span class="ms-2 badge bg-light text-dark" data-bs-toggle="tooltip" 
                                  title="{{ $overviewCount }} out of {{ $totalSymbols }} symbols have company overview">
                                <i class="fas fa-chart-line me-1"></i> {{ $overviewCount }}/{{ $totalSymbols }} with Overview
                            </span>
                        @endif
                        
                        @if(isset($dbSymbolsCount))
                            <span class="ms-1 badge bg-light text-dark" data-bs-toggle="tooltip" 
                                  title="{{ $dbSymbolsCount }} symbols exist in database">
                                <i class="fas fa-database me-1"></i> {{ $dbSymbolsCount }} in DB
                            </span>
                        @endif
                        
                        @if($sym)
                            <span class="badge bg-info ms-2">
                                <i class="fas fa-filter me-1"></i> Filter: {{ $sym }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Table utama DENGAN SEMUA FITUR --}}
            <div class="card-body pt-0">
                {{-- Toolbar: Search dan Filter --}}
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" id="searchInput" class="form-control" 
                                   placeholder="Search symbol, company, dividend yield..." 
                                   onkeyup="searchTable()">
                            <button class="btn btn-outline-secondary" type="button" onclick="clearSearch()">
                                <i class="fas fa-times"></i>
                            </button>
                            @if($sym)
                                <button class="btn btn-outline-info" type="button" onclick="clearSymbolFilter()">
                                    <i class="fas fa-times-circle me-1"></i> Clear {{ $sym }}
                                </button>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex justify-content-end gap-2">
                            <div class="btn-group" role="group">
                                <button class="btn btn-sm btn-outline-secondary" id="overviewFilterBtn" onclick="toggleOverviewFilter()">
                                    <i class="fas fa-chart-line me-1"></i> All
                                </button>
                                <button class="btn btn-sm btn-outline-secondary" id="linkFilterBtn" onclick="toggleLinkFilter()">
                                    <i class="fas fa-link me-1"></i> All
                                </button>
                            </div>
                            <div class="input-group" style="width: 180px;">
                                <span class="input-group-text">Rows</span>
                                <select id="rowsPerPage" class="form-select" onchange="changeRowsPerPage()">
                                    <option value="10">10</option>
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                            </div>
                            <div class="input-group" style="width: 150px;">
                                <span class="input-group-text">Sort</span>
                                <select id="sortColumn" class="form-select" onchange="applySort()">
                                    <option value="">Default</option>
                                    <option value="0">Symbol</option>
                                    <option value="1">Dividend Yield</option>
                                    <option value="4">Dividend Amount</option>
                                    <option value="6">Payout Ratio</option>
                                    <option value="8">Market Cap</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Table Container --}}
                <div class="table-responsive bg-white rounded-3 border" id="tableContainer">
                    <table class="table table-hover align-middle mb-0" id="dividendTable">
                        <thead class="table-light">
                            <tr>
                                <th onclick="sortTable(0)" style="cursor: pointer;">
                                    Name <span id="sortIcon0"></span>
                                </th>
                                <th onclick="sortTable(1)" style="cursor: pointer;">
                                    Dividend Yield <span id="sortIcon1"></span>
                                </th>
                                <th onclick="sortTable(2)" style="cursor: pointer;">
                                    Analyst Consensus <span id="sortIcon2"></span>
                                </th>
                                <th onclick="sortTable(3)" style="cursor: pointer;">
                                    Smart Score <span id="sortIcon3"></span>
                                </th>
                                <th onclick="sortTable(4)" style="cursor: pointer;">
                                    Dividend Amount <span id="sortIcon4"></span>
                                </th>
                                <th onclick="sortTable(5)" style="cursor: pointer;">
                                    Payment Date <span id="sortIcon5"></span>
                                </th>
                                <th onclick="sortTable(6)" style="cursor: pointer;">
                                    Payout Ratio <span id="sortIcon6"></span>
                                </th>
                                <th onclick="sortTable(7)" style="cursor: pointer;">
                                    Company <span id="sortIcon7"></span>
                                </th>
                                <th onclick="sortTable(8)" style="cursor: pointer;">
                                    Market Cap <span id="sortIcon8"></span>
                                </th>
                                <th class="d-none">Ex-Dividend Date</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            @foreach($rows as $r)
                                @if($sym)
                                    @if(strtoupper($r['symbol'] ?? '') === $sym)
                                    <tr>
                                        <td class="fw-semibold">
                                            {{-- LINK KE COMPANY OVERVIEW JIKA ADA --}}
                                            @if($r['has_link'] ?? false)
                                                <a href="{{ $r['link'] }}" class="text-decoration-none" target="_self" 
                                                   data-bs-toggle="tooltip" title="View company overview">
                                                    {{ $r['symbol'] ?? 'N/A' }}
                                                </a>
                                            @else
                                                {{ $r['symbol'] ?? 'N/A' }}
                                            @endif
                                            
                                            {{-- BADGE UNTUK OVERVIEW --}}
                                            @if($r['has_overview'] ?? false)
                                                <span class="ms-1 badge bg-success" data-bs-toggle="tooltip" title="Has detailed company overview">
                                                    <i class="fas fa-chart-line"></i>
                                                </span>
                                            @endif
                                            
                                            {{-- BADGE UNTUK LINK (jika ada link tapi tidak punya overview) --}}
                                            @if(($r['has_link'] ?? false) && !($r['has_overview'] ?? false))
                                                <span class="ms-1 badge bg-info" data-bs-toggle="tooltip" title="Company exists in database">
                                                    <i class="fas fa-database"></i>
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end">{{ formatNumber($r['dividend_yield'] ?? 'N/A', 2) }}</td>
                                        <td>{{ $r['analyst_consensus'] ?? '—' }}</td>
                                        <td>{{ $r['smart_score'] ?? '—' }}</td>
                                        <td class="text-end">{{ formatNumber($r['dividend_amount'] ?? 'N/A', 2) }}</td>
                                        <td>{{ $r['payment_date'] ?? 'N/A' }}</td>
                                        <td>{{ $r['payout_ratio'] ?? 'N/A' }}</td>
                                        <td>{{ $r['company'] ?? 'N/A' }}</td>
                                        <td>{{ $r['market_cap'] ?? 'N/A' }}</td>
                                        <td class="d-none">{{ $r['ex_dividend_date'] ?? '—' }}</td>
                                    </tr>
                                    @endif
                                @else
                                    <tr>
                                        <td class="fw-semibold">
                                            {{-- LINK KE COMPANY OVERVIEW JIKA ADA --}}
                                            @if($r['has_link'] ?? false)
                                                <a href="{{ $r['link'] }}" class="text-decoration-none" target="_self" 
                                                   data-bs-toggle="tooltip" title="View company overview">
                                                    {{ $r['symbol'] ?? 'N/A' }}
                                                </a>
                                            @else
                                                {{ $r['symbol'] ?? 'N/A' }}
                                            @endif
                                            
                                            {{-- BADGE UNTUK OVERVIEW --}}
                                            @if($r['has_overview'] ?? false)
                                                <span class="ms-1 badge bg-success" data-bs-toggle="tooltip" title="Has detailed company overview">
                                                    <i class="fas fa-chart-line"></i>
                                                </span>
                                            @endif
                                            
                                            {{-- BADGE UNTUK LINK (jika ada link tapi tidak punya overview) --}}
                                            @if(($r['has_link'] ?? false) && !($r['has_overview'] ?? false))
                                                <span class="ms-1 badge bg-info" data-bs-toggle="tooltip" title="Company exists in database">
                                                    <i class="fas fa-database"></i>
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end">{{ formatNumber($r['dividend_yield'] ?? 'N/A', 2) }}</td>
                                        <td>{{ $r['analyst_consensus'] ?? '—' }}</td>
                                        <td>{{ $r['smart_score'] ?? '—' }}</td>
                                        <td class="text-end">{{ formatNumber($r['dividend_amount'] ?? 'N/A', 2) }}</td>
                                        <td>{{ $r['payment_date'] ?? 'N/A' }}</td>
                                        <td>{{ $r['payout_ratio'] ?? 'N/A' }}</td>
                                        <td>{{ $r['company'] ?? 'N/A' }}</td>
                                        <td>{{ $r['market_cap'] ?? 'N/A' }}</td>
                                        <td class="d-none">{{ $r['ex_dividend_date'] ?? '—' }}</td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Pagination dan Info --}}
                <div class="row mt-3">
                    <div class="col-md-6">
                        <div class="text-muted small">
                            Showing <span id="showingFrom">1</span> to <span id="showingTo">{{ min(10, count($rows)) }}</span> of 
                            <span id="totalFiltered">{{ count($rows) }}</span> entries
                            @if($sym)
                                <span class="badge bg-info ms-2">
                                    <i class="fas fa-filter me-1"></i> Filtered by: {{ $sym }}
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <nav aria-label="Table pagination" class="float-end">
                            <ul class="pagination pagination-sm mb-0" id="pagination">
                                <li class="page-item disabled">
                                    <a class="page-link" href="#" onclick="changePage(currentPage - 1)" id="prevPage">Previous</a>
                                </li>
                                <li class="page-item active">
                                    <a class="page-link" href="#" onclick="changePage(1)">1</a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="#" onclick="changePage(2)">2</a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="#" onclick="changePage(currentPage + 1)" id="nextPage">Next</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>

            <div class="card-footer text-muted">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        Last updated: {{ now()->toDateTimeString() }}
                        @if($sym)
                            <span class="ms-2 badge bg-light text-dark">
                                <i class="fas fa-info-circle me-1"></i> Showing data for {{ $sym }}
                            </span>
                        @endif
                    </div>
                    <div class="small">
                        <button class="btn btn-sm btn-outline-secondary me-2" onclick="resetTable()">
                            <i class="fas fa-redo"></i> Reset
                        </button>
                        <button class="btn btn-sm btn-outline-primary" onclick="exportTable()">
                            <i class="fas fa-download"></i> Export CSV
                        </button>
                        @if($sym)
                            <button class="btn btn-sm btn-outline-info ms-2" onclick="clearSymbolFilter()">
                                <i class="fas fa-times me-1"></i> Clear Symbol
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- JavaScript untuk Search, Filter, dan Pagination --}}
<script>
// Data dan State
let allData = @json($rows);
let filteredData = [...allData];
let currentPage = 1;
let rowsPerPage = 10;
let sortColumn = null;
let sortDirection = 'asc';
let currentSearchTerm = '';
let currentSymbol = '{{ $sym }}';
let showOnlyWithOverview = false;
let linkFilter = 'all'; // 'all', 'with_link', 'without_link'

// Inisialisasi
document.addEventListener('DOMContentLoaded', function() {
    // Jika ada simbol filter, apply filter
    if (currentSymbol) {
        filteredData = allData.filter(row => 
            row.symbol && row.symbol.toUpperCase() === currentSymbol.toUpperCase()
        );
    }
    
    updateTableInfo();
    updatePagination();
    document.getElementById('rowsPerPage').value = rowsPerPage;
    
    // Auto-scroll ke tanggal aktif saat page load
    setTimeout(() => {
        scrollToActiveDate();
        updateScrollButtons();
    }, 100);
    
    // Initialize Bootstrap tooltips
    if (typeof bootstrap !== 'undefined') {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
});

// Fungsi untuk clear symbol filter
function clearSymbolFilter() {
    window.location.href = "{{ route('market.dividend_calendar', array_merge($q, ['horizon' => $horizon, 'days' => $days, 'date' => $selectedDate])) }}";
}

// Fungsi untuk toggle filter overview
function toggleOverviewFilter() {
    if (showOnlyWithOverview) {
        showOnlyWithOverview = false;
        const btn = document.getElementById('overviewFilterBtn');
        btn.innerHTML = '<i class="fas fa-chart-line me-1"></i> All';
        btn.classList.remove('btn-success');
        btn.classList.add('btn-outline-secondary');
    } else {
        showOnlyWithOverview = true;
        const btn = document.getElementById('overviewFilterBtn');
        btn.innerHTML = '<i class="fas fa-chart-line me-1"></i> Overview';
        btn.classList.remove('btn-outline-secondary');
        btn.classList.add('btn-success');
        
        // Jika overview aktif, matikan link filter
        if (linkFilter !== 'all') {
            linkFilter = 'all';
            const linkBtn = document.getElementById('linkFilterBtn');
            linkBtn.innerHTML = '<i class="fas fa-link me-1"></i> All';
            linkBtn.classList.remove('btn-primary', 'btn-warning');
            linkBtn.classList.add('btn-outline-secondary');
        }
    }
    searchTable();
}

// Fungsi untuk toggle filter link
function toggleLinkFilter() {
    if (linkFilter === 'all') {
        linkFilter = 'with_link';
        const btn = document.getElementById('linkFilterBtn');
        btn.innerHTML = '<i class="fas fa-link me-1"></i> Linked';
        btn.classList.remove('btn-outline-secondary');
        btn.classList.add('btn-primary');
        
        // Jika link filter aktif, matikan overview filter
        if (showOnlyWithOverview) {
            showOnlyWithOverview = false;
            const overviewBtn = document.getElementById('overviewFilterBtn');
            overviewBtn.innerHTML = '<i class="fas fa-chart-line me-1"></i> All';
            overviewBtn.classList.remove('btn-success');
            overviewBtn.classList.add('btn-outline-secondary');
        }
    } else if (linkFilter === 'with_link') {
        linkFilter = 'without_link';
        const btn = document.getElementById('linkFilterBtn');
        btn.innerHTML = '<i class="fas fa-unlink me-1"></i> Unlinked';
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-warning');
    } else {
        linkFilter = 'all';
        const btn = document.getElementById('linkFilterBtn');
        btn.innerHTML = '<i class="fas fa-link me-1"></i> All';
        btn.classList.remove('btn-primary', 'btn-warning');
        btn.classList.add('btn-outline-secondary');
    }
    searchTable();
}

// Fungsi untuk auto-scroll ke tanggal aktif
function scrollToActiveDate() {
    const activeChip = document.querySelector('.date-chip-link.active');
    const container = document.getElementById('dateChipsContainer');
    
    if (activeChip && container) {
        const chipOffsetLeft = activeChip.offsetLeft;
        const chipWidth = activeChip.offsetWidth;
        const containerWidth = container.offsetWidth;
        
        const targetScroll = chipOffsetLeft - (containerWidth / 2) + (chipWidth / 2);
        
        container.scrollTo({
            left: targetScroll,
            behavior: 'smooth'
        });
    }
}

// Fungsi untuk scroll chips tanggal
function scrollDateChips(direction) {
    const container = document.getElementById('dateChipsContainer');
    if (!container) return;
    
    const scrollAmount = 300;
    const currentScroll = container.scrollLeft;
    
    if (direction === 'left') {
        container.scrollTo({
            left: currentScroll - scrollAmount,
            behavior: 'smooth'
        });
    } else {
        container.scrollTo({
            left: currentScroll + scrollAmount,
            behavior: 'smooth'
        });
    }
    
    setTimeout(updateScrollButtons, 300);
}

// Update visibility tombol scroll
function updateScrollButtons() {
    const container = document.getElementById('dateChipsContainer');
    const leftBtn = document.querySelector('.scroll-left');
    const rightBtn = document.querySelector('.scroll-right');
    
    if (!container || !leftBtn || !rightBtn) return;
    
    if (container.scrollLeft > 10) {
        leftBtn.style.display = 'block';
    } else {
        leftBtn.style.display = 'none';
    }
    
    const maxScroll = container.scrollWidth - container.clientWidth;
    if (container.scrollLeft < maxScroll - 10) {
        rightBtn.style.display = 'block';
    } else {
        rightBtn.style.display = 'none';
    }
}

// Event listener untuk scroll container
document.getElementById('dateChipsContainer')?.addEventListener('scroll', function() {
    updateScrollButtons();
});

window.addEventListener('resize', function() {
    updateScrollButtons();
});

// Fungsi Search
function searchTable() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    currentSearchTerm = searchTerm;
    
    let baseData = currentSymbol ? 
        allData.filter(row => row.symbol && row.symbol.toUpperCase() === currentSymbol.toUpperCase()) :
        [...allData];
    
    // Apply overview filter
    if (showOnlyWithOverview) {
        baseData = baseData.filter(row => row.has_overview === true);
    }
    
    // Apply link filter
    if (linkFilter === 'with_link') {
        baseData = baseData.filter(row => row.has_link === true);
    } else if (linkFilter === 'without_link') {
        baseData = baseData.filter(row => !row.has_link);
    }
    
    if (!searchTerm) {
        filteredData = baseData;
    } else {
        filteredData = baseData.filter(row => {
            const searchFields = [
                row.symbol,
                row.company,
                row.dividend_yield,
                row.dividend_amount,
                row.payment_date
            ].map(field => String(field || '').toLowerCase());
            
            return searchFields.some(field => field.includes(searchTerm));
        });
    }
    
    currentPage = 1;
    renderTable();
    updateTableInfo();
    updatePagination();
}

// Clear Search
function clearSearch() {
    document.getElementById('searchInput').value = '';
    searchTable();
}

// Helper function untuk format angka
function formatNumber(value, decimals = 2) {
    if (value === 'N/A' || value === '—' || value === null || value === undefined) {
        return value;
    }
    
    const num = parseFloat(value);
    if (isNaN(num)) return value;
    
    return num.toFixed(decimals);
}

// Sorting
function sortTable(columnIndex) {
    if (sortColumn === columnIndex) {
        sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
    } else {
        sortColumn = columnIndex;
        sortDirection = 'asc';
    }
    
    for (let i = 0; i < 9; i++) {
        document.getElementById(`sortIcon${i}`).innerHTML = '';
    }
    
    const sortIcon = sortDirection === 'asc' ? '↑' : '↓';
    document.getElementById(`sortIcon${columnIndex}`).innerHTML = sortIcon;
    
    filteredData.sort((a, b) => {
        let valA = getCellValue(a, columnIndex);
        let valB = getCellValue(b, columnIndex);
        
        if (valA === 'N/A' || valA === '—' || valA === null) valA = '';
        if (valB === 'N/A' || valB === '—' || valB === null) valB = '';
        
        const numA = parseFloat(valA);
        const numB = parseFloat(valB);
        
        if (!isNaN(numA) && !isNaN(numB)) {
            return sortDirection === 'asc' ? numA - numB : numB - numA;
        }
        
        const strA = String(valA).toLowerCase();
        const strB = String(valB).toLowerCase();
        
        if (sortDirection === 'asc') {
            return strA.localeCompare(strB);
        } else {
            return strB.localeCompare(strA);
        }
    });
    
    currentPage = 1;
    renderTable();
    updatePagination();
}

// Helper untuk mendapatkan nilai sel
function getCellValue(row, columnIndex) {
    const columns = ['symbol', 'dividend_yield', 'analyst_consensus', 'smart_score', 
                     'dividend_amount', 'payment_date', 'payout_ratio', 'company', 'market_cap'];
    
    let value = row[columns[columnIndex]];
    
    if (columnIndex === 1 || columnIndex === 4) {
        if (value === 'N/A' || value === '—' || value === null || value === undefined) {
            return '';
        }
        const num = parseFloat(value.toString().replace(/[^0-9.-]/g, ''));
        return isNaN(num) ? '' : num;
    }
    
    return value;
}

// Sorting dari dropdown
function applySort() {
    const columnIndex = document.getElementById('sortColumn').value;
    if (columnIndex) {
        sortTable(parseInt(columnIndex));
    } else {
        sortColumn = null;
        sortDirection = 'asc';
        
        let baseData = currentSymbol ? 
            allData.filter(row => row.symbol && row.symbol.toUpperCase() === currentSymbol.toUpperCase()) :
            [...allData];
            
        if (showOnlyWithOverview) {
            baseData = baseData.filter(row => row.has_overview === true);
        }
        
        if (linkFilter === 'with_link') {
            baseData = baseData.filter(row => row.has_link === true);
        } else if (linkFilter === 'without_link') {
            baseData = baseData.filter(row => !row.has_link);
        }
        
        filteredData = baseData;
        
        for (let i = 0; i < 9; i++) {
            document.getElementById(`sortIcon${i}`).innerHTML = '';
        }
        currentPage = 1;
        renderTable();
        updatePagination();
    }
}

// Change rows per page
function changeRowsPerPage() {
    rowsPerPage = parseInt(document.getElementById('rowsPerPage').value);
    currentPage = 1;
    renderTable();
    updatePagination();
}

// Change page
function changePage(page) {
    const totalPages = Math.ceil(filteredData.length / rowsPerPage);
    if (page < 1 || page > totalPages) return;
    
    currentPage = page;
    renderTable();
    updatePagination();
    updateTableInfo();
}

// Render tabel dengan link dan badge
function renderTable() {
    const startIndex = (currentPage - 1) * rowsPerPage;
    const endIndex = Math.min(startIndex + rowsPerPage, filteredData.length);
    const paginatedData = filteredData.slice(startIndex, endIndex);
    
    const tableBody = document.getElementById('tableBody');
    tableBody.innerHTML = '';
    
    if (paginatedData.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="10" class="text-center text-muted py-4">
                    <i class="fas fa-search fa-lg mb-2"></i><br>
                    No matching records found
                    ${showOnlyWithOverview ? '<div class="small mt-2">Try disabling "Overview" filter</div>' : ''}
                    ${linkFilter !== 'all' ? '<div class="small mt-2">Try changing "Link" filter</div>' : ''}
                </td>
            </tr>
        `;
        return;
    }
    
    paginatedData.forEach((row, index) => {
        let dividendYield = row.dividend_yield || 'N/A';
        if (dividendYield !== 'N/A' && dividendYield !== '—' && !isNaN(parseFloat(dividendYield))) {
            dividendYield = parseFloat(dividendYield).toFixed(2);
        }
        
        let dividendAmount = row.dividend_amount || 'N/A';
        if (dividendAmount !== 'N/A' && dividendAmount !== '—' && !isNaN(parseFloat(dividendAmount))) {
            dividendAmount = parseFloat(dividendAmount).toFixed(2);
        }
        
        let symbolHtml = escapeHtml(row.symbol || 'N/A');
        if (row.has_link && row.link) {
            symbolHtml = `<a href="${escapeHtml(row.link)}" class="text-decoration-none" target="_self" 
                          data-bs-toggle="tooltip" title="View company overview">
                          ${escapeHtml(row.symbol || 'N/A')}</a>`;
        }
        
        const overviewBadge = row.has_overview ? 
            '<span class="ms-1 badge bg-success" data-bs-toggle="tooltip" title="Has detailed company overview"><i class="fas fa-chart-line"></i></span>' : 
            '';
        
        const linkBadge = (row.has_link && !row.has_overview) ? 
            '<span class="ms-1 badge bg-info" data-bs-toggle="tooltip" title="Company exists in database"><i class="fas fa-database"></i></span>' : 
            '';
        
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="fw-semibold">${symbolHtml}${overviewBadge}${linkBadge}</td>
            <td class="text-end">${escapeHtml(dividendYield)}</td>
            <td>${escapeHtml(row.analyst_consensus || '—')}</td>
            <td>${escapeHtml(row.smart_score || '—')}</td>
            <td class="text-end">${escapeHtml(dividendAmount)}</td>
            <td>${escapeHtml(row.payment_date || 'N/A')}</td>
            <td>${escapeHtml(row.payout_ratio || 'N/A')}</td>
            <td>${escapeHtml(row.company || 'N/A')}</td>
            <td>${escapeHtml(row.market_cap || 'N/A')}</td>
            <td class="d-none">${escapeHtml(row.ex_dividend_date || '—')}</td>
        `;
        tableBody.appendChild(tr);
    });
    
    if (typeof bootstrap !== 'undefined') {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
}

// Update pagination controls
function updatePagination() {
    const totalPages = Math.ceil(filteredData.length / rowsPerPage);
    const pagination = document.getElementById('pagination');
    
    if (totalPages <= 1) {
        pagination.style.display = 'none';
        return;
    }
    
    pagination.style.display = 'flex';
    
    let paginationHTML = '';
    
    paginationHTML += `
        <li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="changePage(${currentPage - 1})">Previous</a>
        </li>
    `;
    
    const maxVisiblePages = 5;
    let startPage = Math.max(1, currentPage - Math.floor(maxVisiblePages / 2));
    let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);
    
    if (endPage - startPage + 1 < maxVisiblePages) {
        startPage = Math.max(1, endPage - maxVisiblePages + 1);
    }
    
    if (startPage > 1) {
        paginationHTML += `
            <li class="page-item">
                <a class="page-link" href="#" onclick="changePage(1)">1</a>
            </li>
            ${startPage > 2 ? '<li class="page-item disabled"><span class="page-link">...</span></li>' : ''}
        `;
    }
    
    for (let i = startPage; i <= endPage; i++) {
        paginationHTML += `
            <li class="page-item ${i === currentPage ? 'active' : ''}">
                <a class="page-link" href="#" onclick="changePage(${i})">${i}</a>
            </li>
        `;
    }
    
    if (endPage < totalPages) {
        paginationHTML += `
            ${endPage < totalPages - 1 ? '<li class="page-item disabled"><span class="page-link">...</span></li>' : ''}
            <li class="page-item">
                <a class="page-link" href="#" onclick="changePage(${totalPages})">${totalPages}</a>
            </li>
        `;
    }
    
    paginationHTML += `
        <li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="changePage(${currentPage + 1})">Next</a>
        </li>
    `;
    
    pagination.innerHTML = paginationHTML;
}

// Update table info
function updateTableInfo() {
    const totalRecords = currentSymbol ? 
        allData.filter(row => row.symbol && row.symbol.toUpperCase() === currentSymbol.toUpperCase()).length :
        allData.length;
    const totalFiltered = filteredData.length;
    const startIndex = (currentPage - 1) * rowsPerPage + 1;
    const endIndex = Math.min(startIndex + rowsPerPage - 1, totalFiltered);
    
    document.getElementById('totalRecords').textContent = totalRecords;
    document.getElementById('totalFiltered').textContent = totalFiltered;
    document.getElementById('showingFrom').textContent = totalFiltered > 0 ? startIndex : 0;
    document.getElementById('showingTo').textContent = totalFiltered > 0 ? endIndex : 0;
}

// Reset tabel ke state awal
function resetTable() {
    document.getElementById('searchInput').value = '';
    document.getElementById('sortColumn').value = '';
    document.getElementById('rowsPerPage').value = 10;
    
    currentSearchTerm = '';
    sortColumn = null;
    sortDirection = 'asc';
    rowsPerPage = 10;
    showOnlyWithOverview = false;
    linkFilter = 'all';
    
    const overviewBtn = document.getElementById('overviewFilterBtn');
    if (overviewBtn) {
        overviewBtn.innerHTML = '<i class="fas fa-chart-line me-1"></i> All';
        overviewBtn.classList.remove('btn-success');
        overviewBtn.classList.add('btn-outline-secondary');
    }
    
    const linkBtn = document.getElementById('linkFilterBtn');
    if (linkBtn) {
        linkBtn.innerHTML = '<i class="fas fa-link me-1"></i> All';
        linkBtn.classList.remove('btn-primary', 'btn-warning');
        linkBtn.classList.add('btn-outline-secondary');
    }
    
    if (currentSymbol) {
        filteredData = allData.filter(row => 
            row.symbol && row.symbol.toUpperCase() === currentSymbol.toUpperCase()
        );
    } else {
        filteredData = [...allData];
    }
    
    currentPage = 1;
    
    for (let i = 0; i < 9; i++) {
        document.getElementById(`sortIcon${i}`).innerHTML = '';
    }
    
    renderTable();
    updateTableInfo();
    updatePagination();
}

// Export to CSV
function exportTable() {
    const headers = ['Symbol', 'Dividend Yield', 'Analyst Consensus', 'Smart Score', 
                    'Dividend Amount', 'Payment Date', 'Payout Ratio', 'Company', 'Market Cap', 'Ex-Dividend Date'];
    
    const data = filteredData.map(row => {
        let dividendYield = row.dividend_yield || '';
        if (dividendYield && dividendYield !== 'N/A' && dividendYield !== '—') {
            const num = parseFloat(dividendYield);
            if (!isNaN(num)) {
                dividendYield = num.toFixed(2);
            }
        }
        
        let dividendAmount = row.dividend_amount || '';
        if (dividendAmount && dividendAmount !== 'N/A' && dividendAmount !== '—') {
            const num = parseFloat(dividendAmount);
            if (!isNaN(num)) {
                dividendAmount = num.toFixed(2);
            }
        }
        
        return [
            row.symbol || '',
            dividendYield,
            row.analyst_consensus || '',
            row.smart_score || '',
            dividendAmount,
            row.payment_date || '',
            row.payout_ratio || '',
            row.company || '',
            row.market_cap || '',
            row.ex_dividend_date || ''
        ];
    });
    
    const csvContent = [
        headers.join(','),
        ...data.map(row => row.map(cell => `"${cell}"`).join(','))
    ].join('\n');
    
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    
    const fileName = currentSymbol ? 
        `dividend_calendar_${currentSymbol}_${new Date().toISOString().split('T')[0]}.csv` :
        `dividend_calendar_${new Date().toISOString().split('T')[0]}.csv`;
    
    a.download = fileName;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}

// Helper untuk escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Auto-search dengan debounce
let searchTimeout;
document.getElementById('searchInput').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(searchTable, 300);
});
</script>

<style>
.date-chips-scroll {
    overflow-x: auto !important;
    overflow-y: hidden;
    white-space: nowrap;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: thin;
    scrollbar-color: #dee2e6 transparent;
    padding-bottom: 8px;
}

.date-chips-scroll::-webkit-scrollbar {
    height: 6px;
}

.date-chips-scroll::-webkit-scrollbar-track {
    background: #f8f9fa;
    border-radius: 3px;
}

.date-chips-scroll::-webkit-scrollbar-thumb {
    background-color: #dee2e6;
    border-radius: 3px;
}

.date-chips-scroll::-webkit-scrollbar-thumb:hover {
    background-color: #adb5bd;
}

.date-chip.active-chip {
    box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.25);
    transform: scale(1.02);
    transition: all 0.3s ease;
}

.date-chip:hover {
    transform: translateY(-2px) scale(1.02);
    transition: transform 0.2s;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

.scroll-btn {
    background-color: white !important;
    border-radius: 50% !important;
    width: 32px !important;
    height: 32px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1) !important;
    border: 1px solid #dee2e6 !important;
    padding: 0 !important;
}

.scroll-btn:hover {
    background-color: #f8f9fa !important;
    transform: scale(1.1) !important;
    transition: all 0.2s !important;
}

#dividendTable th {
    white-space: nowrap;
    user-select: none;
    position: relative;
}

#dividendTable th:hover {
    background-color: #f8f9fa;
}

#dividendTable th span {
    position: absolute;
    right: 5px;
    font-size: 0.8em;
}

.page-item.active .page-link {
    background-color: #007bff;
    border-color: #007bff;
}

.date-chip-link.active .date-chip {
    background-color: rgba(13, 110, 253, 0.05);
}

.date-chip-link {
    flex-shrink: 0;
    display: inline-flex;
}

.text-end {
    text-align: right !important;
}

.badge {
    font-size: 0.75em;
    vertical-align: middle;
}

.badge.bg-success, .badge.bg-info {
    padding: 0.2em 0.4em;
}

[data-bs-toggle="tooltip"] {
    cursor: help;
}

.btn-group .btn {
    border-radius: 0.25rem !important;
}

.btn-group .btn:first-child {
    border-top-right-radius: 0 !important;
    border-bottom-right-radius: 0 !important;
}

.btn-group .btn:last-child {
    border-top-left-radius: 0 !important;
    border-bottom-left-radius: 0 !important;
}

@media (max-width: 768px) {
    .date-chip {
        min-width: 160px !important;
    }
    
    .scroll-btn {
        width: 28px !important;
        height: 28px !important;
        font-size: 0.8rem !important;
    }
    
    .date-chips-scroll {
        padding: 0 35px !important;
    }
    
    .input-group .btn {
        padding: 0.375rem 0.5rem;
        font-size: 0.875rem;
    }
    
    .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
    }
    
    .btn-group {
        flex-wrap: wrap;
    }
}

#dateChipsContainer {
    margin: 0;
}

.numeric-cell {
    font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
    font-size: 0.9em;
}

a.text-decoration-none:hover {
    text-decoration: underline !important;
    color: #0d6efd !important;
}
</style>
@endsection

@php
function formatNumber($value, $decimals = 2) {
    if ($value === 'N/A' || $value === '—' || $value === null) {
        return $value;
    }
    
    if (is_numeric($value)) {
        return number_format((float)$value, $decimals);
    }
    
    return $value;
}
@endphp