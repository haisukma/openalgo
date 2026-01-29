@extends('layouts.app')

@section('page-title')
    <h2>{{ __('Penny Stocks Screener') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Penny Stocks') }}</li>
@endsection

@section('title', 'Penny Stocks Screener')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/dataTables.bootstrap5.min.css') }}">
<style>
    .table-responsive {
        overflow-x: auto;
    }
    .badge-strong-buy { background-color: #28a745; color: white; }
    .badge-moderate-buy { background-color: #20c997; color: white; }
    .badge-hold { background-color: #6c757d; color: white; }
    .badge-moderate-sell { background-color: #ffc107; color: black; }
    .badge-strong-sell { background-color: #dc3545; color: white; }
    .price-up { color: #28a745; font-weight: 600; }
    .price-down { color: #dc3545; font-weight: 600; }
    
    /* Highlight penny stocks */
    .penny-stock {
        background-color: #fff3cd !important; /* Light yellow */
    }
    .ultra-penny {
        background-color: #f8d7da !important; /* Light red for < $1 */
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">
    {{-- Header Card --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 d-flex justify-content-between align-items-center">
                        <span>
                            <i class="fas fa-filter me-2"></i>Penny Stocks Screener
                            <span class="badge bg-primary ms-2">{{ $totalStocks }} stocks</span>
                        </span>
                        <div>
                            <a href="{{ route('penniesstock.export') }}" class="btn btn-sm btn-success">
                                <i class="fas fa-download me-1"></i>Export CSV
                            </a>
                            @if(file_exists(storage_path('app/public/penny_stocks.csv')))
                            <span class="badge bg-info ms-2">
                                <i class="fas fa-file-csv"></i> CSV Loaded
                            </span>
                            @endif
                        </div>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <p class="mb-2">
                                <i class="fas fa-info-circle text-primary me-1"></i>
                                Shows stocks with price < $5 and market cap < $300M
                            </p>
                            <div class="d-flex gap-3">
                                <div>
                                    <span class="badge bg-light text-dark">
                                        <i class="fas fa-circle text-success me-1"></i>Price Increase
                                    </span>
                                </div>
                                <div>
                                    <span class="badge bg-light text-dark">
                                        <i class="fas fa-circle text-danger me-1"></i>Price Decrease
                                    </span>
                                </div>
                                <div>
                                    <span class="badge ultra-penny">
                                        <i class="fas fa-fire me-1"></i>Ultra Penny (< $1)
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            @if($lastUpdated)
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i>
                                Data updated: {{ \Carbon\Carbon::parse($lastUpdated)->diffForHumans() }}
                            </small>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Error Handling --}}
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Stocks Table --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table id="stocksTable" class="table table-striped table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Symbol</th>
                                    <th>Name</th>
                                    <th>Price</th>
                                    <th>Analyst Consensus</th>
                                    <th>Target Price</th>
                                    <th>Price Change</th>
                                    <th>Market Cap</th>
                                    <th>Dollar Volume</th>
                                    <th>1 Month %</th>
                                    <th>Article</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($stockData as $s)
                                    @php
                                        // Extract price value
                                        $price = is_numeric($s['Price'] ?? '') ? floatval($s['Price']) : 0;
                                        
                                        // Determine row class based on price
                                        $rowClass = '';
                                        if ($price > 0 && $price < 1) {
                                            $rowClass = 'ultra-penny';
                                        } elseif ($price > 0 && $price < 5) {
                                            $rowClass = 'penny-stock';
                                        }
                                        
                                        // Price change styling
                                        $change = $s['Price Change'] ?? '';
                                        $changeClass = '';
                                        if (str_contains($change, '▲')) {
                                            $changeClass = 'price-up';
                                        } elseif (str_contains($change, '▼')) {
                                            $changeClass = 'price-down';
                                        }
                                        
                                        // Analyst consensus styling
                                        $consensus = $s['Analyst Consensus'] ?? 'No Data';
                                        $consensusClass = match($consensus) {
                                            'Strong Buy' => 'badge-strong-buy',
                                            'Moderate Buy' => 'badge-moderate-buy',
                                            'Hold' => 'badge-hold',
                                            'Moderate Sell' => 'badge-moderate-sell',
                                            'Strong Sell' => 'badge-strong-sell',
                                            default => 'badge-secondary'
                                        };
                                        
                                        // 1 Month % styling
                                        $oneMonthChange = $s['1 Month %'] ?? '0%';
                                        $oneMonthClass = str_contains($oneMonthChange, '-') ? 'price-down' : 'price-up';
                                        
                                        // Article
                                        $article = $s['Article'] ?? '';
                                        $hasArticle = !empty($article) && $article !== 'No Article' && $article !== '-';
                                    @endphp
                                    <tr class="{{ $rowClass }}">
                                        <td class="fw-bold">
                                            <a href="{{ route('companyoverview.show', $s['Symbol']) }}"
                                           
                                               target="_self" class="text-decoration-none">
                                                {{ $s['Symbol'] ?? '-' }}
                                            </a>
                                            @if($price > 0 && $price < 1)
                                            <span class="badge bg-danger ms-1" title="Ultra Penny Stock">< $1</span>
                                            @endif
                                        </td>
                                        <td class="text-truncate" style="max-width: 200px;" 
                                            title="{{ $s['Name'] ?? '-' }}">
                                            {{ $s['Name'] ?? '-' }}
                                        </td>
                                        <td class="fw-bold">
                                            ${{ number_format($price, 2) }}
                                        </td>
                                        <td>
                                            <span class="badge {{ $consensusClass }} px-2 py-1" style="color: black;">
                                                {{ $consensus }}
                                            </span>
                                        </td>
                                        <td>
                                            {{ $s['Target Price'] ?? '-' }}
                                        </td>
                                        <td class="{{ $changeClass }} fw-bold">
                                            {{ $change }}
                                        </td>
                                        <td>
                                            {{ $s['Market Cap'] ?? '-' }}
                                        </td>
                                        <td>
                                            {{ $s['Dollar Volume'] ?? '-' }}
                                        </td>
                                        <td class="{{ $oneMonthClass }} fw-bold">
                                            {{ $oneMonthChange }}
                                        </td>
                                        <td class="text-truncate" style="max-width: 300px;" 
                                            title="{{ $hasArticle ? $article : 'No Article' }}">
                                            @if($hasArticle)
                                                <small class="text-muted">{{ Str::limit($article, 80) }}</small>
                                            @else
                                                <span class="text-muted fst-italic">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="fas fa-database fa-2x mb-3"></i>
                                                <p class="mb-1">No penny stocks data available.</p>
                                                <small class="d-block mb-2">The CSV file might be empty or not exist.</small>
                                                <a href="#" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-sync-alt me-1"></i>Run Scanner
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($totalStocks > 0)
                <div class="card-footer">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted">
                                Showing {{ $totalStocks }} penny stocks
                                @if($fileStats['exists'] ?? false)
                                    • File: {{ basename($csvPath) }}
                                @endif
                            </small>
                        </div>
                        <div>
                            <small class="text-muted">
                                @php
                                    $pennyCount = 0;
                                    $ultraPennyCount = 0;
                                    foreach ($stockData as $s) {
                                        $price = is_numeric($s['Price'] ?? '') ? floatval($s['Price']) : 0;
                                        if ($price > 0 && $price < 1) $ultraPennyCount++;
                                        if ($price > 0 && $price < 5) $pennyCount++;
                                    }
                                @endphp
                                <span class="badge bg-warning text-dark me-2">
                                    < $5: {{ $pennyCount }}
                                </span>
                                <span class="badge bg-danger">
                                    < $1: {{ $ultraPennyCount }}
                                </span>
                            </small>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/jquery-3.6.0.min.js') }}"></script>
<script src="{{ asset('js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('js/dataTables.bootstrap5.min.js') }}"></script>

<script>
$(document).ready(function() {
    // Initialize DataTable
    const table = $('#stocksTable').DataTable({
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        order: [[2, 'asc']], // Sort by price ascending by default
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search stocks..."
        },
        columnDefs: [
            { orderable: true, targets: [0, 2, 5, 8] }, // Make these columns sortable
            { orderable: false, targets: '_all' } // Disable sorting for others
        ]
    });
    
    // Auto-refresh page every 10 minutes if data is old
    @if($lastUpdated)
        const lastUpdated = new Date('{{ $lastUpdated }}').getTime();
        const now = new Date().getTime();
        const hoursDiff = (now - lastUpdated) / (1000 * 60 * 60);
        
        if (hoursDiff > 1) { // If data is older than 1 hour
            setTimeout(function() {
                window.location.reload();
            }, 10 * 60 * 1000); // Refresh after 10 minutes
        }
    @endif
});
</script>
@endpush