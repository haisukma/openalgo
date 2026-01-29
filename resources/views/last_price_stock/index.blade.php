@extends('layouts.app')

@section('page-title')
    <h2>{{ __('Last Price Stock') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Last Price Stock') }}</li>
@endsection

@push('styles')
<style>
    .card-title { color: #0d6efd; font-weight: 600; }
    canvas { border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); max-width: 100%; }
    input#symbols { background-color: #f9f9f9; border-color: #ced4da; max-width: 400px; }
    .border.p-3.rounded { background-color: #fafafa; border: 1px solid #e0e0e0; }
    .form-label { font-weight: 500; }
    .btn-primary { font-weight: 500; }
    .stock-card { transition: transform 0.2s, box-shadow 0.2s; }
    .stock-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
    .api-status { font-size: 0.8rem; }
    .price-change { font-weight: 600; }
    .price-up { color: #10b981; }
    .price-down { color: #ef4444; }
    .price-unchanged { color: #6b7280; }
    .chart-container { position: relative; height: 200px; width: 100%; }
    .cache-badge { cursor: pointer; }
</style>
@endpush

@section('content')
<div class="card" style="--bs-card-bg: none;">
    <div class="card-body">
        @php
            $apiKeyConfigured = $apiKeyConfigured ?? true;
            $rateLimitEncountered = $rateLimitEncountered ?? false;
        @endphp
        
        @if(!$apiKeyConfigured)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <strong>API Key Not Configured!</strong> Please set ALPHAVANTAGE_API_KEY in your .env file.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if($rateLimitEncountered)
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <strong>API Rate Limit Reached!</strong> AlphaVantage free tier allows only 5 API calls per minute.
                Some symbols may show limited or no data. Try again in a minute.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(isset($error) && $error)
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-circle me-2"></i>
                {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="row mb-4">
            <div class="col-md-8">
                <form method="GET" class="mb-4" id="stockForm">
                    <div class="mb-3">
                        <label for="symbols" class="form-label">Enter stock symbols (max 5, comma separated):</label>
                        <div class="input-group">
                            <input type="text" id="symbols" name="symbols" value="{{ $symbolsInput ?? '' }}" 
                                   class="form-control" placeholder="e.g., AAPL,TSLA,GOOGL,MSFT,AMZN" />
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search me-2"></i>View Prices
                            </button>
                            
                        </div>
                        <div class="form-text">
                            Examples: <span class="text-primary" style="cursor: pointer;" onclick="document.getElementById('symbols').value = 'AAPL,TSLA,GOOGL';">US Stocks</span> | 
                            <span class="text-primary" style="cursor: pointer;" onclick="document.getElementById('symbols').value = 'BBCA.JK,TLKM.JK,BBRI.JK';">IDX Stocks</span>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-md-4">
                <div class="card bg-light">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2 text-muted"><i class="bi bi-info-circle me-2"></i>Information</h6>
                        <p class="card-text small">
                            <i class="bi bi-clock-history me-1"></i> Data is cached for 5 minutes<br>
                            <i class="bi bi-exclamation-triangle me-1"></i> AlphaVantage API limits apply<br>
                            <i class="bi bi-arrow-repeat me-1"></i> Auto-refresh: <span id="refreshTimer">5:00</span>
                        </p>
                        
                    </div>
                </div>
            </div>
        </div>

        @if(isset($results) && count($results) > 0)
            <div class="row">
                @foreach($results as $symbol => $info)
                    @php
                        $safeId = 'chart_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $symbol);
                        $hasChart = !empty($info['chart']) && count($info['chart']) > 0;
                        $chartCount = count($info['chart'] ?? []);
                        $isSkipped = $info['meta']['skipped'] ?? false;
                        
                        // Calculate price change percentage if we have chart data
                        $priceChange = null;
                        $priceChangeClass = 'price-unchanged';
                        if ($hasChart && count($info['chart']) >= 2) {
                            $firstPrice = $info['chart'][0]['close'] ?? 0;
                            $lastPrice = $info['chart'][count($info['chart']) - 1]['close'] ?? 0;
                            if ($firstPrice > 0) {
                                $priceChange = (($lastPrice - $firstPrice) / $firstPrice) * 100;
                                $priceChangeClass = $priceChange >= 0 ? 'price-up' : 'price-down';
                            }
                        }
                        
                        // Determine card color based on data availability
                        $cardClass = 'border-light';
                        if ($isSkipped) {
                            $cardClass = 'border-warning';
                        } elseif ($hasChart) {
                            $cardClass = 'border-success';
                        } elseif (isset($info['error']) && $info['error']) {
                            $cardClass = 'border-danger';
                        } else {
                            $cardClass = 'border-warning';
                        }
                    @endphp
                    
                    <div class="col-lg-6 col-xl-4 mb-4">
                        <div class="border p-3 rounded stock-card {{ $cardClass }}" style="border-width: 2px !important;">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h5 class="mb-1">
                                        {{ $symbol }} 
                                        <span class="badge bg-secondary ms-1">{{ $info['price'] ? 'USD' : 'N/A' }}</span>
                                        @if($isSkipped)
                                            <span class="badge bg-warning ms-1">Skipped</span>
                                        @endif
                                    </h5>
                                    @if($info['price'])
                                        <h3 class="mb-0">${{ number_format($info['price'], 2) }}</h3>
                                    @else
                                        <h3 class="mb-0 text-muted">N/A</h3>
                                    @endif
                                </div>
                                <div>
                                    <span class="cache-badge badge bg-info" onclick="clearSymbolCache('{{ $symbol }}')" 
                                          title="Clear cache for {{ $symbol }}">
                                        <i class="bi bi-arrow-clockwise"></i>
                                    </span>
                                    @if($priceChange !== null)
                                        <div class="text-end mt-2">
                                            <div class="price-change {{ $priceChangeClass }}">
                                                {{ $priceChange >= 0 ? '+' : '' }}{{ number_format($priceChange, 2) }}%
                                            </div>
                                            <small class="text-muted">30D Change</small>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            
                            <div class="mb-2">
                                <small class="text-muted">
                                    <i class="bi bi-calendar-event me-1"></i>
                                    Last trading: {{ $info['latest_trading_day'] ?? 'N/A' }}
                                </small>
                            </div>
                            
                            @if(isset($info['error']) && $info['error'] && !$isSkipped)
                                <div class="alert alert-danger small mb-3" role="alert">
                                    <i class="bi bi-exclamation-octagon me-2"></i>
                                    {{ $info['error'] }}
                                </div>
                            @endif
                            
                            @if($isSkipped)
                                <div class="alert alert-warning mb-3" role="alert">
                                    <div class="d-flex">
                                        <i class="bi bi-skip-forward me-2 mt-1"></i>
                                        <div>
                                            <strong>Skipped due to API rate limit</strong>
                                            <div class="small">
                                                This symbol was skipped because API rate limit was reached while processing previous symbols.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @elseif($hasChart)
                                <div class="chart-container mb-3">
                                    <canvas id="{{ $safeId }}" height="200"></canvas>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <i class="bi bi-graph-up me-1"></i>
                                        {{ $chartCount }} days data
                                    </small>
                                    <small class="text-muted api-status">
                                        @if(isset($info['meta']['chart_api_success']) && $info['meta']['chart_api_success'])
                                            <i class="bi bi-check-circle text-success me-1"></i>Chart OK
                                        @else
                                            <i class="bi bi-x-circle text-danger me-1"></i>Chart Error
                                        @endif
                                    </small>
                                </div>
                                
                                @if(count($info['chart']) >= 2)
                                    <div class="mt-2">
                                        <small class="text-muted">
                                            Range: 
                                            <strong>${{ number_format(min(array_column($info['chart'], 'close')), 2) }}</strong> 
                                            - 
                                            <strong>${{ number_format(max(array_column($info['chart'], 'close')), 2) }}</strong>
                                        </small>
                                    </div>
                                @endif
                            @elseif(!$isSkipped)
                                <div class="alert alert-warning mb-3" role="alert">
                                    <div class="d-flex">
                                        <i class="bi bi-exclamation-triangle me-2 mt-1"></i>
                                        <div>
                                            <strong>Chart Data Not Available</strong>
                                            <div class="small">
                                                @if($info['price'])
                                                    This symbol exists but chart data may be limited by API rate limits.
                                                @else
                                                    Symbol may not exist or API rate limit reached.
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="text-center">
                                    <small class="text-muted">
                                        <i class="bi bi-info-circle me-1"></i>
                                        Try reloading the page in a few minutes.
                                    </small>
                                </div>
                            @endif
                            
                            <div class="mt-3 pt-3 border-top">
                                <div class="row">
                                    <div class="col-6">
                                        <small class="text-muted">
                                            Price API: 
                                            @if(isset($info['meta']['price_api_success']) && $info['meta']['price_api_success'])
                                                <span class="text-success"><i class="bi bi-check-circle"></i> OK</span>
                                            @else
                                                <span class="text-danger"><i class="bi bi-x-circle"></i> Failed</span>
                                            @endif
                                        </small>
                                    </div>
                                    <div class="col-6 text-end">
                                        <small class="text-muted">
                                            Updated: <span class="local-time" data-time="{{ now()->toISOString() }}">{{ now()->format('H:i:s') }}</span>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            
           
        @elseif(request()->has('symbols'))
            <div class="alert alert-info">
                <div class="d-flex">
                    <i class="bi bi-info-circle me-3 mt-1 fs-4"></i>
                    <div>
                        <h5 class="alert-heading">No Data Available</h5>
                        <p class="mb-1">Possible reasons:</p>
                        <ul class="mb-0">
                            <li>Invalid stock symbols entered</li>
                            <li>AlphaVantage API rate limit reached (5 calls per minute)</li>
                            <li>API key not configured or invalid</li>
                            <li>Network connectivity issues</li>
                        </ul>
                        <div class="mt-2">
                            <button type="button" class="btn btn-sm btn-outline-info" onclick="runApiTest()">
                                <i class="bi bi-wrench me-1"></i> Test API Connection
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="clearAllCache()">
                                <i class="bi bi-trash me-1"></i> Clear Cache
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="text-center py-5">
                <i class="bi bi-graph-up fs-1 text-muted mb-3"></i>
                <h4 class="text-muted">Enter stock symbols to view prices</h4>
                <p class="text-muted">Try: AAPL, TSLA, GOOGL, or BBCA.JK (for Indonesian stocks)</p>
                <div class="mt-4">
                    <button type="button" class="btn btn-outline-info" onclick="runApiTest()">
                        <i class="bi bi-wrench me-2"></i> Test API Connection
                    </button>
                </div>
            </div>
        @endif
    </div>
</div>

<!-- Modal for API Test -->
<div class="modal fade" id="apiTestModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">API Connection Test</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="apiTestResult">
                    <!-- Test results will be displayed here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="runApiTest()">
                    <i class="bi bi-arrow-clockwise me-1"></i> Test Again
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    console.log('Initializing stock charts...');
    
    // Auto-refresh timer
    let refreshTime = 300; // 5 minutes in seconds
    const refreshTimerElement = document.getElementById('refreshTimer');
    
    if (refreshTimerElement) {
        setInterval(() => {
            refreshTime--;
            if (refreshTime <= 0) {
                refreshTime = 300;
                window.location.reload();
            }
            const minutes = Math.floor(refreshTime / 60);
            const seconds = refreshTime % 60;
            refreshTimerElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
        }, 1000);
    }
    
    // Convert UTC times to local time
    document.querySelectorAll('.local-time').forEach(element => {
        const utcTime = element.getAttribute('data-time');
        if (utcTime) {
            const localTime = new Date(utcTime);
            element.textContent = localTime.toLocaleTimeString();
        }
    });
    
    // Initialize charts
    @if(isset($results) && count($results) > 0)
        @foreach($results as $symbol => $info)
            @if(!empty($info['chart']) && count($info['chart']) > 0)
                try {
                    const safeId = 'chart_{{ preg_replace('/[^a-zA-Z0-9_]/', '_', $symbol) }}';
                    const canvas = document.getElementById(safeId);
                    
                    if (!canvas) {
                        console.error('Canvas element not found:', safeId);
                        return;
                    }
                    
                    const ctx = canvas.getContext('2d');
                    if (!ctx) {
                        console.error('Could not get 2D context for:', safeId);
                        return;
                    }
                    
                    const chartData = @json($info['chart']);
                    if (!chartData || chartData.length === 0) {
                        console.warn('No chart data for:', '{{ $symbol }}');
                        return;
                    }
                    
                    const labels = chartData.map(item => {
                        // Format date to short form (e.g., Jan 15)
                        const date = new Date(item.datetime);
                        return date.toLocaleDateString('en-US', { 
                            month: 'short', 
                            day: 'numeric' 
                        });
                    });
                    
                    const prices = chartData.map(item => item.close);
                    
                    // Calculate min and max for better y-axis scaling
                    const minPrice = Math.min(...prices);
                    const maxPrice = Math.max(...prices);
                    const padding = (maxPrice - minPrice) * 0.1; // 10% padding
                    
                    // Determine chart color based on trend
                    const firstPrice = prices[0];
                    const lastPrice = prices[prices.length - 1];
                    const isUpward = lastPrice >= firstPrice;
                    
                    const chartColor = isUpward ? 'rgba(16, 185, 129, 1)' : 'rgba(239, 68, 68, 1)';
                    const chartBg = isUpward ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)';
                    
                    console.log('Creating chart for:', '{{ $symbol }}', 'Data points:', prices.length);
                    
                    // Destroy existing chart if it exists
                    if (canvas.chart) {
                        canvas.chart.destroy();
                    }
                    
                    canvas.chart = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: '{{ $symbol }}',
                                data: prices,
                                borderColor: chartColor,
                                backgroundColor: chartBg,
                                tension: 0.3,
                                pointRadius: 0,
                                pointHoverRadius: 4,
                                borderWidth: 2,
                                fill: true
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { 
                                    display: false 
                                },
                                tooltip: {
                                    mode: 'index',
                                    intersect: false,
                                    callbacks: {
                                        label: function(context) {
                                            return `${context.dataset.label}: $${context.parsed.y.toFixed(2)}`;
                                        }
                                    }
                                }
                            },
                            scales: {
                                x: {
                                    display: true,
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        maxTicksLimit: 8,
                                        font: {
                                            size: 10
                                        }
                                    }
                                },
                                y: {
                                    display: true,
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.05)'
                                    },
                                    ticks: {
                                        font: {
                                            size: 10
                                        },
                                        callback: function(value) {
                                            return '$' + value.toFixed(0);
                                        }
                                    },
                                    min: minPrice - padding,
                                    max: maxPrice + padding
                                }
                            },
                            interaction: {
                                intersect: false,
                                mode: 'index'
                            },
                            elements: {
                                line: {
                                    cubicInterpolationMode: 'monotone'
                                }
                            }
                        }
                    });
                    
                    console.log('Chart created successfully for:', '{{ $symbol }}');
                    
                } catch (error) {
                    console.error('Error creating chart for {{ $symbol }}:', error);
                    
                    // Show error message on the chart container
                    const safeId = 'chart_{{ preg_replace('/[^a-zA-Z0-9_]/', '_', $symbol) }}';
                    const canvas = document.getElementById(safeId);
                    if (canvas && canvas.parentElement) {
                        canvas.parentElement.innerHTML = `
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                Chart error: ${error.message}
                            </div>
                        `;
                    }
                }
            @endif
        @endforeach
    @endif
    
    // Add click event for example symbols
    document.querySelectorAll('.text-primary[style*="cursor: pointer"]').forEach(element => {
        element.addEventListener('click', function() {
            const symbols = this.textContent.includes('US') ? 'AAPL,TSLA,GOOGL' : 'BBCA.JK,TLKM.JK,BBRI.JK';
            document.getElementById('symbols').value = symbols;
        });
    });
});

// API Test Function
function runApiTest() {
    const symbolsInput = document.getElementById('symbols');
    const testSymbol = symbolsInput.value.split(',')[0]?.trim() || 'AAPL';
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('apiTestModal'));
    const resultDiv = document.getElementById('apiTestResult');
    
    resultDiv.innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2">Testing API connection for <strong>${testSymbol}</strong>...</p>
        </div>
    `;
    
    modal.show();
    
    // Test via current route dengan parameter test
    const url = new URL(window.location.href);
    url.searchParams.set('test', 'true');
    url.searchParams.set('test_symbol', testSymbol);
    
    fetch(url.toString())
        .then(response => response.json())
        .then(data => {
            console.log('API Test Result:', data);
            
            let html = `
                <h6>API Connection Test Results</h6>
                <div class="mb-3">
                    <p><strong>Test Symbol:</strong> ${data.test_symbol}</p>
                    <p><strong>API Key:</strong> <code>${data.api_key_preview || 'Not Set'}</code></p>
                    <p><strong>API Key Configured:</strong> 
                        <span class="badge ${data.api_key_set ? 'bg-success' : 'bg-danger'}">
                            ${data.api_key_set ? 'Yes' : 'No'}
                        </span>
                    </p>
                </div>
            `;
            
            if (data.status === 'error') {
                html += `
                    <div class="alert alert-danger">
                        <i class="bi bi-x-circle me-2"></i>
                        <strong>Error:</strong> ${data.message}
                    </div>
                `;
            } else if (data.status === 'success') {
                const priceApi = data.price_api || {};
                
                html += `
                    <div class="alert alert-${priceApi.success ? 'success' : 'danger'}">
                        <i class="bi bi-${priceApi.success ? 'check-circle' : 'x-circle'} me-2"></i>
                        <strong>Price API: ${priceApi.success ? 'Success' : 'Failed'}</strong>
                        <span class="badge bg-${priceApi.success ? 'success' : 'danger'} ms-2">
                            Status: ${priceApi.status_code || 'N/A'}
                        </span>
                    </div>
                `;
                
                if (priceApi.has_global_quote) {
                    html += `
                        <div class="card mt-3">
                            <div class="card-body">
                                <h6>Price Data</h6>
                                <p><strong>Current Price:</strong> $${priceApi.price || 'N/A'}</p>
                                <p><strong>Has Data:</strong> 
                                    <span class="badge bg-success">Yes</span>
                                </p>
                            </div>
                        </div>
                    `;
                }
                
                if (priceApi.rate_limit) {
                    html += `
                        <div class="alert alert-warning mt-3">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            <strong>API Rate Limit Detected</strong>
                            <p class="mb-0 small">AlphaVantage free tier allows only 5 API calls per minute.</p>
                        </div>
                    `;
                }
                
                if (priceApi.error) {
                    html += `
                        <div class="alert alert-danger mt-3">
                            <i class="bi bi-x-circle me-2"></i>
                            <strong>API Error:</strong> ${priceApi.error}
                        </div>
                    `;
                }
                
                // Chart API results
                if (data.chart_api) {
                    const chartApi = data.chart_api;
                    html += `
                        <div class="card mt-3">
                            <div class="card-header">
                                <h6 class="mb-0">Chart API Test</h6>
                            </div>
                            <div class="card-body">
                                <p><strong>Status:</strong> 
                                    <span class="badge bg-${chartApi.success ? 'success' : 'danger'}">
                                        ${chartApi.status_code || 'N/A'}
                                    </span>
                                </p>
                                <p><strong>Has Time Series:</strong> 
                                    <span class="badge bg-${chartApi.has_time_series ? 'success' : 'secondary'}">
                                        ${chartApi.has_time_series ? 'Yes' : 'No'}
                                    </span>
                                </p>
                                ${chartApi.data_points ? `
                                    <p><strong>Data Points:</strong> ${chartApi.data_points}</p>
                                ` : ''}
                                ${chartApi.rate_limit ? `
                                    <div class="alert alert-warning mt-2">
                                        <i class="bi bi-exclamation-triangle me-2"></i>
                                        Chart API rate limit reached
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    `;
                }
            }
            
            resultDiv.innerHTML = html;
        })
        .catch(error => {
            resultDiv.innerHTML = `
                <div class="alert alert-danger">
                    <i class="bi bi-x-circle me-2"></i>
                    <strong>Network Error</strong>
                    <p class="mt-2">${error.message}</p>
                    <p class="small mb-0">Check your internet connection and try again.</p>
                </div>
            `;
        });
}

// Cache Management Functions
function clearSymbolCache(symbol) {
    if (confirm(`Clear cache for ${symbol}? This will force a fresh API call.`)) {
        const url = new URL(window.location.href);
        url.searchParams.set('clear_cache', 'true');
        url.searchParams.set('symbol', symbol);
        
        fetch(url.toString())
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    alert(data.message);
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    alert('Error: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Error clearing cache: ' + error.message);
            });
    }
}

function clearAllCache() {
    if (confirm('Clear all stock cache? This will force fresh API calls for all symbols.')) {
        const url = new URL(window.location.href);
        url.searchParams.set('clear_cache', 'true');
        
        fetch(url.toString())
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    alert(data.message);
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    alert('Error: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Error clearing cache: ' + error.message);
            });
    }
}

// Handle cache clearing via URL parameters
function checkUrlForCacheClear() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('clear_cache')) {
        const symbol = urlParams.get('symbol');
        const message = symbol ? 
            `Cache cleared for ${symbol}` : 
            'All cache cleared';
        
        // Show toast notification
        showToast(message, 'success');
        
        // Remove parameters from URL without reload
        const newUrl = window.location.pathname + '?' + 
            Array.from(urlParams.entries())
                .filter(([key, _]) => !['clear_cache', 'symbol'].includes(key))
                .map(([key, value]) => `${key}=${value}`)
                .join('&');
        
        window.history.replaceState({}, document.title, newUrl || window.location.pathname);
    }
}

function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-bg-${type} border-0 position-fixed bottom-0 end-0 m-3`;
    toast.style.zIndex = '1060';
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                <i class="bi bi-${type === 'success' ? 'check-circle' : 'info-circle'} me-2"></i>
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    document.body.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    toast.addEventListener('hidden.bs.toast', function () {
        document.body.removeChild(toast);
    });
}

// Initialize on load
checkUrlForCacheClear();
</script>
@endsection