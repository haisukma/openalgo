@extends('layouts.app')

@section('page-title')
    <h2>{{ __('Trading Simulation') }}</h2>
@endsection

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
<li class="breadcrumb-item" aria-current="page">{{ __('Trading Simulation') }}</li>
@endsection

@section('content')
<style>
/* ---------- Visual tweaks ---------- */
.nav-tabs .nav-link {
    background-color: #f8f9fa;
    color: #333;
    border: 1px solid #dee2e6;
    border-radius: .375rem .375rem 0 0;
    margin-right: 4px;
    font-weight: 500;
}
.nav-tabs .nav-link:hover { background-color: #e9ecef; }
.nav-tabs .nav-link.active#buy-tab { background-color: #0d6efd; color: #fff; }
.nav-tabs .nav-link.active#sell-tab { background-color: #dc3545; color: #fff; }
.chart-wrapper { 
    position: relative; 
    width: 100%; 
    height: 400px;
    background-color: #fff;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    padding: 10px;
}
@media (min-width: 768px) { .chart-wrapper { height: 450px; } }
@media (min-width: 1200px) { .chart-wrapper { height: 500px; } }
#stock_id, #stock_id_sell { width: 100%; max-width: 100%; }
#stock_id option, #stock_id_sell option { max-width: 320px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
select.form-select { overflow: hidden; text-overflow: ellipsis; }
@media (max-width: 575.98px) { .nav-tabs { margin-bottom: 1rem; } .btn-group .btn { font-size: .85rem; padding: .375rem .5rem; } }

/* Chart Type Selector */
.chart-type-selector {
    margin-left: 10px;
}
.chart-type-selector .btn {
    font-size: 0.8rem;
    padding: 0.25rem 0.5rem;
}

/* Error Message */
.chart-error {
    display: none;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    text-align: center;
    z-index: 1000;
    background: rgba(255, 255, 255, 0.9);
    padding: 20px;
    border-radius: 5px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

/* Loading Spinner */
.chart-loading {
    display: none;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 1000;
}

/* Fallback Message */
.chart-fallback {
    display: none;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    text-align: center;
    z-index: 1000;
}

/* ApexCharts Styling */
.apexcharts-tooltip {
    background: #fff !important;
    border: 1px solid #ddd !important;
    border-radius: 4px !important;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1) !important;
}

.apexcharts-tooltip-title {
    background: #f8f9fa !important;
    border-bottom: 1px solid #dee2e6 !important;
    font-weight: 600 !important;
}

.apexcharts-xaxistooltip {
    background: #fff !important;
    border: 1px solid #ddd !important;
    border-radius: 4px !important;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1) !important;
}
</style>

<div class="container-fluid" style="padding-top:30px">
    <div class="mb-3">
        <strong>{{ __('Saldo Virtual') }}:</strong> US {{ number_format($balance, 0, ',', '.') }}
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-4" id="tradeTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" id="buy-tab" data-bs-toggle="tab" data-bs-target="#buy" type="button" role="tab">{{ __('Beli Saham') }}</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="sell-tab" data-bs-toggle="tab" data-bs-target="#sell" type="button" role="tab">{{ __('Jual Saham') }}</button>
        </li>
    </ul>

    <!-- Tab Contents -->
    <div class="tab-content" id="tradeTabsContent">

        <!-- ================= BUY TAB ================= -->
        <div class="tab-pane fade show active" id="buy" role="tabpanel">
            <form action="{{ route('tradingsimulasi.buy') }}" method="POST" class="mb-4">
                @csrf
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-3">
                        <label for="stock_id" class="form-label">Stock List</label>
                        <select name="stock_id" id="stock_id" class="form-select w-100" required>
                            @foreach ($stocks as $stock)
                                <option value="{{ $stock->id }}">{{ $stock->symbol }} - {{ $stock->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label for="stock_price" class="form-label">Current Price</label>
                        <input type="text" id="stock_price" class="form-control" readonly>
                        <small class="text-muted" id="price_last_update"></small>
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="quantity" class="form-label">{{ __('Jumlah') }}</label>
                        <input type="number" name="quantity" id="quantity" class="form-control" min="1" value="1" required>
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-primary w-100">{{ __('Beli') }}</button>
                    </div>
                </div>
            </form>

            <!-- Grafik Harga -->
            <h3 class="mt-4">{{ __('Grafik Harga Saham') }}: <span id="chart-title">{{ $stocks[0]->symbol ?? '-' }}</span></h3>
            <p>{{ __('Harga saham berasal dari API real-time pasar saham dan bisa berubah sangat cepat.') }}</p>
            
            <div class="d-flex flex-wrap align-items-center my-3">
                <div class="btn-group me-2" role="group">
                    @foreach (['1H','1D','1W','1M'] as $range)
                        <button type="button" class="btn btn-outline-secondary time-filter {{ $loop->first ? 'active' : '' }}" data-range="{{ $range }}">{{ $range }}</button>
                    @endforeach
                </div>
                
                <div class="btn-group chart-type-selector" role="group">
                    <button type="button" class="btn btn-outline-primary chart-type active" data-type="candlestick">Candlestick</button>
                    <button type="button" class="btn btn-outline-primary chart-type" data-type="line">Line</button>
                </div>
                
                <small class="text-muted ms-auto">{{ __('Terakhir update') }} : <span id="last-update"></span></small>
            </div>
            
            <div class="chart-wrapper mb-3">
                <!-- Loading Spinner -->
                <div class="chart-loading" id="chart-loading">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">Loading chart data...</p>
                </div>
                
                <!-- Error Message -->
                <div class="chart-error" id="chart-error">
                    <div class="alert alert-danger">
                        <h5 class="alert-heading">Error Loading Chart</h5>
                        <p id="error-message"></p>
                        <button class="btn btn-sm btn-outline-secondary" onclick="retryFetchChart()">Retry</button>
                        <button class="btn btn-sm btn-outline-primary" onclick="useDemoData()">Use Demo Data</button>
                    </div>
                </div>
                
                <!-- Fallback Message -->
                <div class="chart-fallback" id="chart-fallback">
                    <div class="alert alert-info">
                        <h5 class="alert-heading">Using Demo Data</h5>
                        <p>Chart is displaying demo data. Real data will load when available.</p>
                    </div>
                </div>
                
                <!-- Chart Container for ApexCharts -->
                <div id="chart"></div>
            </div>
            
            <!-- Informasi Saham -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">{{ __('Informasi Saham') }}</h5>
                            <div id="stock-info">
                                <p><strong>{{ __('Symbol') }}:</strong> <span id="info-symbol">-</span></p>
                                <p><strong>{{ __('Harga Terakhir') }}:</strong> <span id="info-last-price">-</span></p>
                                <p><strong>{{ __('Perubahan') }}:</strong> <span id="info-change">-</span></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Portfolio -->
            <h3 class="mt-3">{{ __('Portofolio Anda') }}</h3>
            <div class="table-responsive mb-4">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Symbol</th>
                            <th>Name</th>
                            <th>{{ __('Jumlah Saham') }}</th>
                            <th>{{ __('Harga Rata-rata Beli') }}</th>
                            <th>{{ __('Total Nilai') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($portfolio as $item)
                        <tr>
                            <td>{{ $item->stock->symbol }}</td>
                            <td>{{ $item->stock->name }}</td>
                            <td>{{ $item->total_quantity }}</td>
                            <td>US {{ number_format($item->current_price, 2, ',', '.') }}</td>
                            <td>US {{ number_format($item->current_value, 2, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center">Belum ada saham dimiliki.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Riwayat Transaksi -->
            <h3 class="mt-3">{{ __('Riwayat Transaksi') }}</h3>
            <div class="table-responsive mb-5">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>{{ __('Tanggal') }}</th>
                            <th>{{ __('Jenis') }}</th>
                            <th>{{ __('Saham') }}</th>
                            <th>{{ __('Jumlah') }}</th>
                            <th>{{ __('Harga Satuan') }}</th>
                            <th>Total</th>
                            <th>Profit/Loss</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $trx)
                        <tr>
                            <td>{{ $trx->created_at->format('d M Y H:i') }}</td>
                            <td>
                                <span class="badge bg-{{ $trx->type==='buy'?'primary':'danger' }}">
                                    {{ ucfirst($trx->type) }}
                                </span>
                            </td>
                            <td>{{ $trx->stock->symbol }} - {{ $trx->stock->name }}</td>
                            <td>{{ $trx->quantity }}</td>
                            <td>US {{ number_format($trx->price,2,',','.') }}</td>
                            <td>US {{ number_format($trx->price*$trx->quantity,2,',','.') }}</td>
                            <td>
                                @if($trx->type==='sell')
                                    @php $pl = $trx->profit_loss; @endphp
                                    <span class="text-{{ $pl>=0 ? 'success' : 'danger' }}">
                                        {{ $pl>=0 ? '+' : '-' }}US {{ number_format(abs($pl), 2, ',', '.') }}
                                    </span>
                                @else 
                                    -
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center">{{ __('Belum ada transaksi.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ================= SELL TAB ================= -->
        <div class="tab-pane fade" id="sell" role="tabpanel">
            <form action="{{ route('tradingsimulasi.sell') }}" method="POST" class="mb-4">
                @csrf
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-3">
                        <label for="stock_id_sell" class="form-label">{{ __('Pilih Saham') }}</label>
                        <select name="stock_id" id="stock_id_sell" class="form-select w-100" required>
                            <option value="" disabled selected>{{ __('Pilih saham...') }}</option>
                            @foreach ($portfolio as $item)
                                <option value="{{ $item->stock->id }}">{{ $item->stock->symbol }} - {{ $item->stock->name }} ({{ $item->total_quantity }} shares)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label for="stock_price_sell" class="form-label">Current Price</label>
                        <input type="text" id="stock_price_sell" class="form-control" readonly>
                        <small class="text-muted" id="price_last_update_sell"></small>
                    </div>
                    <div class="col-6 col-md-2">
                        <label for="available_quantity" class="form-label">{{ __('Tersedia') }}</label>
                        <input type="text" id="available_quantity" class="form-control" readonly>
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="quantity_sell" class="form-label">{{ __('Jumlah') }}</label>
                        <input type="number" name="quantity" id="quantity_sell" class="form-control" min="1" value="1" required>
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-danger w-100">{{ __('Jual') }}</button>
                    </div>
                </div>
            </form>

            <!-- Portfolio di Tab Sell -->
            <h3 class="mt-3">{{ __('Portofolio Anda') }}</h3>
            <div class="table-responsive mb-4">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Symbol</th>
                            <th>Name</th>
                            <th>{{ __('Jumlah Saham') }}</th>
                            <th>{{ __('Harga Rata-rata Beli') }}</th>
                            <th>{{ __('Total Nilai') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($portfolio as $item)
                        <tr>
                            <td>{{ $item->stock->symbol }}</td>
                            <td>{{ $item->stock->name }}</td>
                            <td>{{ $item->total_quantity }}</td>
                            <td>US {{ number_format($item->current_price, 2, ',', '.') }}</td>
                            <td>US {{ number_format($item->current_value, 2, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center">{{ __('Belum ada saham dimiliki.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Riwayat Transaksi di Tab Sell -->
            <h3 class="mt-3">{{ __('Riwayat Transaksi') }}</h3>
            <div class="table-responsive mb-5">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>{{ __('Tanggal') }}</th>
                            <th>{{ __('Jenis') }}</th>
                            <th>{{ __('Saham') }}</th>
                            <th>{{ __('Jumlah') }}</th>
                            <th>{{ __('Harga Satuan') }}</th>
                            <th>Total</th>
                            <th>Profit/Loss</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $trx)
                        <tr>
                            <td>{{ $trx->created_at->format('d M Y H:i') }}</td>
                            <td>
                                <span class="badge bg-{{ $trx->type==='buy'?'primary':'danger' }}">
                                    {{ ucfirst($trx->type) }}
                                </span>
                            </td>
                            <td>{{ $trx->stock->symbol }} - {{ $trx->stock->name }}</td>
                            <td>{{ $trx->quantity }}</td>
                            <td>US {{ number_format($trx->price,2,',','.') }}</td>
                            <td>US {{ number_format($trx->price*$trx->quantity,2,',','.') }}</td>
                            <td>
                                @if($trx->type==='sell')
                                    @php $pl = $trx->profit_loss; @endphp
                                    <span class="text-{{ $pl>=0 ? 'success' : 'danger' }}">
                                        {{ $pl>=0 ? '+' : '-' }}US {{ number_format(abs($pl), 2, ',', '.') }}
                                    </span>
                                @else 
                                    -
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center">{{ __('Belum ada transaksi.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<!-- Load ApexCharts from CDN -->
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<script>
// Global variables
let chart = null;
let currentStockId = null;
let currentRange = '1H';
let currentChartType = 'candlestick';
let isUsingDemoData = false;

// FUNGSI UTAMA UNTUK MENGHANCURKAN CHART
function destroyChart() {
    if (chart) {
        try {
            chart.destroy();
            chart = null;
        } catch (error) {
            console.warn('Error destroying chart:', error);
        }
    }
}

// Show loading spinner
function showLoading() {
    document.getElementById('chart-loading').style.display = 'block';
    document.getElementById('chart-error').style.display = 'none';
    document.getElementById('chart-fallback').style.display = 'none';
}

// Hide loading spinner
function hideLoading() {
    document.getElementById('chart-loading').style.display = 'none';
}

// Show error message
function showError(message) {
    document.getElementById('error-message').textContent = message;
    document.getElementById('chart-error').style.display = 'block';
    document.getElementById('chart-fallback').style.display = 'none';
    hideLoading();
}

// Show fallback message
function showFallback() {
    document.getElementById('chart-fallback').style.display = 'block';
    document.getElementById('chart-error').style.display = 'none';
    hideLoading();
}

// Hide all messages
function hideAllMessages() {
    document.getElementById('chart-loading').style.display = 'none';
    document.getElementById('chart-error').style.display = 'none';
    document.getElementById('chart-fallback').style.display = 'none';
}

// Format currency
function formatCurrency(value) {
    if (!value && value !== 0) return 'N/A';
    return 'US ' + parseFloat(value).toLocaleString('en-US', { 
        minimumFractionDigits: 2, 
        maximumFractionDigits: 2 
    });
}

// Format number untuk tooltip
function formatNumber(value) {
    return parseFloat(value).toFixed(2);
}

// Generate demo data for fallback
function generateDemoData(count = 50) {
    const seriesData = [];
    const lineData = [];
    
    let basePrice = 100;
    const now = new Date();
    
    for (let i = count - 1; i >= 0; i--) {
        const date = new Date(now);
        
        // Adjust date based on range
        if (currentRange === '1H') {
            date.setMinutes(date.getMinutes() - i * 5); // 5-minute intervals
        } else if (currentRange === '1D') {
            date.setHours(date.getHours() - i); // Hourly intervals
        } else if (currentRange === '1W') {
            date.setDate(date.getDate() - i); // Daily intervals
        } else if (currentRange === '1M') {
            date.setDate(date.getDate() - i * 2); // Every 2 days
        }
        
        const timestamp = date.getTime();
        
        // Generate realistic price movement
        const change = (Math.random() - 0.5) * 2; // -1 to +1
        basePrice += change;
        basePrice = Math.max(50, Math.min(200, basePrice)); // Keep between 50-200
        
        // Generate OHLC data
        const open = basePrice * (1 - Math.random() * 0.02);
        const high = Math.max(open, basePrice) * (1 + Math.random() * 0.03);
        const low = Math.min(open, basePrice) * (1 - Math.random() * 0.03);
        const close = basePrice;
        
        seriesData.push({
            x: timestamp,
            y: [open, high, low, close]
        });
        
        lineData.push({
            x: timestamp,
            y: close
        });
    }
    
    return {
        seriesData,
        lineData,
        symbol: 'DEMO'
    };
}

// Update chart with data using ApexCharts
function updateChart(data, chartType, symbol) {
    // Destroy existing chart
    destroyChart();
    
    // Update chart title
    document.getElementById('chart-title').textContent = `${symbol} (${chartType === 'candlestick' ? 'Candlestick' : 'Line'} ${currentRange})`;
    
    try {
        // Konfigurasi dasar untuk chart
        const baseOptions = {
            chart: {
                type: chartType === 'candlestick' ? 'candlestick' : 'line',
                height: '100%',
                toolbar: {
                    show: true,
                    tools: {
                        download: true,
                        selection: true,
                        zoom: true,
                        zoomin: true,
                        zoomout: true,
                        pan: true,
                        reset: true
                    }
                },
                zoom: {
                    enabled: true,
                    type: 'x',
                    autoScaleYaxis: true
                }
            },
            series: [{
                name: symbol,
                data: chartType === 'candlestick' ? data.seriesData : data.lineData
            }],
            xaxis: {
                type: 'datetime',
                labels: {
                    datetimeUTC: false,
                    format: getDateFormat(currentRange)
                },
                tooltip: {
                    enabled: true
                }
            },
            yaxis: {
                tooltip: {
                    enabled: true
                },
                labels: {
                    formatter: function(value) {
                        return formatCurrency(value);
                    }
                }
            },
            tooltip: {
                enabled: true,
                x: {
                    show: true,
                    format: getTooltipDateFormat(currentRange)
                },
                y: chartType === 'candlestick' ? {
                    formatter: function(value, { seriesIndex, dataPointIndex, w }) {
                        const point = w.config.series[seriesIndex].data[dataPointIndex];
                        if (chartType === 'candlestick') {
                            return [
                                `<div class="text-center">`,
                                `<strong>O:</strong> ${formatCurrency(point.y[0])}<br>`,
                                `<strong>H:</strong> ${formatCurrency(point.y[1])}<br>`,
                                `<strong>L:</strong> ${formatCurrency(point.y[2])}<br>`,
                                `<strong>C:</strong> ${formatCurrency(point.y[3])}`,
                                `</div>`
                            ].join('');
                        } else {
                            return formatCurrency(value);
                        }
                    }
                } : {
                    formatter: function(value) {
                        return formatCurrency(value);
                    }
                }
            },
            colors: chartType === 'candlestick' ? ['#008FFB', '#00E396'] : ['#008FFB'],
            plotOptions: {
                candlestick: {
                    colors: {
                        upward: '#00E396',
                        downward: '#FF4560'
                    },
                    wick: {
                        useFillColor: true
                    }
                }
            },
            stroke: {
                width: chartType === 'candlestick' ? 1 : 2,
                curve: 'smooth'
            },
            grid: {
                borderColor: '#e7e7e7',
                row: {
                    colors: ['#f8f9fa', 'transparent'],
                    opacity: 0.5
                }
            },
            markers: {
                size: 0
            },
            legend: {
                show: true,
                position: 'top'
            },
            noData: {
                text: 'Loading data...',
                align: 'center',
                verticalAlign: 'middle'
            }
        };
        
        // Buat chart dengan ApexCharts
        chart = new ApexCharts(document.querySelector("#chart"), baseOptions);
        chart.render();
        
        hideAllMessages();
        
        // Update last update time
        document.getElementById('last-update').textContent = new Date().toLocaleTimeString();
        
        // Update stock info
        if (chartType === 'candlestick' && data.seriesData && data.seriesData.length > 0) {
            const lastPoint = data.seriesData[data.seriesData.length - 1];
            const previousPoint = data.seriesData.length > 1 ? data.seriesData[data.seriesData.length - 2] : lastPoint;
            const lastPrice = lastPoint.y[3]; // Close price
            const previousPrice = previousPoint.y[3];
            const change = lastPrice - previousPrice;
            const changePercent = previousPrice ? (change / previousPrice) * 100 : 0;
            
            updateStockInfo(symbol, lastPrice, previousPrice, change, changePercent);
        } else if (data.lineData && data.lineData.length > 0) {
            const lastPoint = data.lineData[data.lineData.length - 1];
            const previousPoint = data.lineData.length > 1 ? data.lineData[data.lineData.length - 2] : lastPoint;
            const lastPrice = lastPoint.y;
            const previousPrice = previousPoint.y;
            const change = lastPrice - previousPrice;
            const changePercent = previousPrice ? (change / previousPrice) * 100 : 0;
            
            updateStockInfo(symbol, lastPrice, previousPrice, change, changePercent);
        }
    } catch (error) {
        console.error('Error creating chart:', error);
        showError('Error creating chart: ' + error.message);
    }
}

// Helper function untuk format date berdasarkan range
function getDateFormat(range) {
    switch (range) {
        case '1H': return 'HH:mm';
        case '1D': return 'HH:mm';
        case '1W': return 'dd MMM';
        case '1M': return 'dd MMM';
        default: return 'dd MMM HH:mm';
    }
}

// Helper function untuk format tooltip date
function getTooltipDateFormat(range) {
    switch (range) {
        case '1H': return 'dd MMM yyyy HH:mm:ss';
        case '1D': return 'dd MMM yyyy HH:mm:ss';
        case '1W': return 'dd MMM yyyy';
        case '1M': return 'dd MMM yyyy';
        default: return 'dd MMM yyyy HH:mm:ss';
    }
}

// Update stock info display
function updateStockInfo(symbol, lastPrice, previousPrice, change, changePercent) {
    document.getElementById('info-symbol').textContent = symbol;
    document.getElementById('info-last-price').textContent = formatCurrency(lastPrice);
    
    const changeElement = document.getElementById('info-change');
    const changeClass = change >= 0 ? 'text-success' : 'text-danger';
    const changeSign = change >= 0 ? '+' : '';
    changeElement.innerHTML = `<span class="${changeClass}">${changeSign}${formatCurrency(change)} (${changeSign}${changePercent.toFixed(2)}%)</span>`;
}

// Fetch chart data from server
function fetchChart(stockId, range = '1H', chartType = 'candlestick') {
    if (!stockId) return;
    
    currentStockId = stockId;
    currentRange = range;
    currentChartType = chartType;
    
    showLoading();
    
    // Try to fetch from server
    fetch(`/get-stock-chart/${stockId}?range=${encodeURIComponent(range)}&type=${chartType}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data && data.success) {
                isUsingDemoData = false;
                
                // Format data untuk ApexCharts
                const formattedData = formatDataForApexCharts(data, chartType);
                updateChart(formattedData, chartType, data.symbol || 'Stock');
            } else {
                throw new Error(data?.error || 'Invalid data received');
            }
        })
        .catch(error => {
            console.error('Error fetching chart data:', error);
            
            // Use demo data
            isUsingDemoData = true;
            const demoData = generateDemoData();
            updateChart(demoData, chartType, 'DEMO');
            showFallback();
        });
}

// Format data dari backend untuk ApexCharts
function formatDataForApexCharts(data, chartType) {
    if (chartType === 'candlestick') {
        const seriesData = [];
        
        // Format data untuk candlestick
        if (data.ohlc && data.labels) {
            for (let i = 0; i < data.ohlc.length; i++) {
                const ohlc = data.ohlc[i];
                const label = data.labels[i];
                
                seriesData.push({
                    x: new Date(label).getTime(),
                    y: [ohlc.o, ohlc.h, ohlc.l, ohlc.c]
                });
            }
        } else if (data.prices && data.labels) {
            // Jika tidak ada data OHLC, buat dari prices
            for (let i = 0; i < data.prices.length; i++) {
                const price = data.prices[i];
                const label = data.labels[i];
                const previousPrice = i > 0 ? data.prices[i - 1] : price;
                
                // Buat data OHLC sederhana
                const open = i > 0 ? data.prices[i - 1] : price * 0.99;
                const high = Math.max(open, price, price * 1.01);
                const low = Math.min(open, price, price * 0.99);
                const close = price;
                
                seriesData.push({
                    x: new Date(label).getTime(),
                    y: [open, high, low, close]
                });
            }
        }
        
        return {
            seriesData,
            lineData: []
        };
    } else {
        // Format data untuk line chart
        const lineData = [];
        
        if (data.prices && data.labels) {
            for (let i = 0; i < data.prices.length; i++) {
                lineData.push({
                    x: new Date(data.labels[i]).getTime(),
                    y: data.prices[i]
                });
            }
        }
        
        return {
            seriesData: [],
            lineData
        };
    }
}

// Retry fetching chart
function retryFetchChart() {
    if (currentStockId) {
        fetchChart(currentStockId, currentRange, currentChartType);
    }
}

// Use demo data
function useDemoData() {
    isUsingDemoData = true;
    const demoData = generateDemoData();
    updateChart(demoData, currentChartType, 'DEMO');
    showFallback();
}

// Update price input
function updatePriceInput(stockId, inputId) {
    if (!stockId) return;
    
    fetch(`/get-current-price/${stockId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            const input = document.getElementById(inputId);
            const lastUpdateId = inputId === 'stock_price' ? 'price_last_update' : 'price_last_update_sell';
            const lastUpdate = document.getElementById(lastUpdateId);
            
            if (input) {
                if (data.success) {
                    input.value = data.formatted_price || formatCurrency(data.price);
                    input.dataset.price = data.price || 0;
                    
                    if (lastUpdate) {
                        lastUpdate.textContent = `Updated: ${new Date().toLocaleTimeString()}`;
                    }
                } else {
                    input.value = 'N/A';
                    input.dataset.price = 0;
                    if (lastUpdate) lastUpdate.textContent = 'Update failed';
                }
            }
        })
        .catch(error => {
            console.error('Error updating price:', error);
            const input = document.getElementById(inputId);
            if (input) {
                input.value = 'Error';
                input.dataset.price = 0;
            }
        });
}

// Update available quantity for sell
function updateAvailableQuantity(stockId) {
    const stockSelectSell = document.getElementById('stock_id_sell');
    const availableQuantityInput = document.getElementById('available_quantity');
    const quantitySellInput = document.getElementById('quantity_sell');
    
    if (stockSelectSell && availableQuantityInput && quantitySellInput) {
        const selectedOption = stockSelectSell.options[stockSelectSell.selectedIndex];
        if (selectedOption) {
            // Extract quantity from option text
            const match = selectedOption.text.match(/\((\d+)\s+shares\)/);
            if (match) {
                const quantity = parseInt(match[1]);
                availableQuantityInput.value = quantity;
                quantitySellInput.max = quantity;
                const currentValue = parseInt(quantitySellInput.value) || 1;
                quantitySellInput.value = Math.min(currentValue, quantity);
            }
        }
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Clean up any existing chart first
    destroyChart();
    
    // Initialize buy tab
    const stockSelectBuy = document.getElementById('stock_id');
    if (stockSelectBuy && stockSelectBuy.options.length > 0) {
        const firstStockId = stockSelectBuy.value;
        updatePriceInput(firstStockId, 'stock_price');
        
        // Delay sedikit untuk memastikan DOM siap
        setTimeout(() => {
            fetchChart(firstStockId, currentRange, currentChartType);
        }, 100);
        
        stockSelectBuy.addEventListener('change', function() {
            updatePriceInput(this.value, 'stock_price');
            fetchChart(this.value, currentRange, currentChartType);
        });
    }
    
    // Initialize sell tab
    const stockSelectSell = document.getElementById('stock_id_sell');
    if (stockSelectSell && stockSelectSell.options.length > 0) {
        // Select first option if not selected
        if (!stockSelectSell.value && stockSelectSell.options.length > 1) {
            stockSelectSell.selectedIndex = 1;
        }
        
        stockSelectSell.addEventListener('change', function() {
            updatePriceInput(this.value, 'stock_price_sell');
            updateAvailableQuantity(this.value);
        });
        
        // Trigger initial update
        if (stockSelectSell.value) {
            updatePriceInput(stockSelectSell.value, 'stock_price_sell');
            updateAvailableQuantity(stockSelectSell.value);
        }
    }
    
    // Time filter buttons
    document.querySelectorAll('.time-filter').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.time-filter').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            const range = this.dataset.range || '1H';
            if (currentStockId) {
                fetchChart(currentStockId, range, currentChartType);
            }
        });
    });
    
    // Chart type buttons
    document.querySelectorAll('.chart-type').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.chart-type').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            const chartType = this.dataset.type || 'candlestick';
            currentChartType = chartType;
            if (currentStockId) {
                fetchChart(currentStockId, currentRange, chartType);
            }
        });
    });
    
    // Handle tab change
    const buyTab = document.getElementById('buy-tab');
    const sellTab = document.getElementById('sell-tab');
    
    if (buyTab) {
        buyTab.addEventListener('shown.bs.tab', function() {
            // Jika kembali ke buy tab dan chart belum ada, buat chart
            if (currentStockId && !chart) {
                setTimeout(() => {
                    fetchChart(currentStockId, currentRange, currentChartType);
                }, 100);
            }
        });
    }
    
    if (sellTab) {
        sellTab.addEventListener('shown.bs.tab', function() {
            // Destroy chart ketika pindah ke sell tab
            destroyChart();
        });
    }
    
    // Auto-refresh every 5 minutes jika menggunakan data real
    setInterval(function() {
        if (currentStockId && !isUsingDemoData && chart) {
            fetchChart(currentStockId, currentRange, currentChartType);
        }
    }, 5 * 60 * 1000); // 5 minutes
});

// Clean up before page unload
window.addEventListener('beforeunload', function() {
    destroyChart();
});
</script>
@endsection