@extends('layouts.app')

@section('page-title')
    {{ __('Inflation Rate') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">
        {{ __('Inflation Rate') }}
    </li>
@endsection

@section('content')
<div class="container-fluid py-4">
    <!-- Current Rate Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h4 class="card-title mb-1">Inflation Rate</h4>
                    <div class="d-flex align-items-center">
                        @if($currentRate)
                        <h2 class="mb-0 {{ $currentRate['value'] > 0 ? 'text-danger' : 'text-success' }}">
                            {{ $currentRate['formatted'] }}
                        </h2>
                        <span class="text-muted ms-3">{{ $currentRate['date'] }}</span>
                        @else
                        <h2 class="mb-0 text-muted">N/A</h2>
                        @endif
                    </div>
                    <small class="text-muted">
                        <i class="fas fa-database me-1"></i>
                        Data source: Alpha Vantage API | 
                        Last updated: {{ $lastUpdated }} |
                        Data Type: {{ $dataType ?? 'Annual' }}
                    </small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Chart Column -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Annual Inflation Rate Trend</h5>
                    <small class="text-muted">{{ $chartNote ?? '' }}</small>
                </div>
                <div class="card-body position-relative" style="height: 400px;">
                    @if(isset($historicalChart['labels']) && count($historicalChart['labels']) > 0)
                    <!-- Container untuk chart dengan fixed height -->
                    <div class="chart-wrapper" style="height: 350px;">
                        <canvas id="inflationChart"></canvas>
                    </div>
                    @else
                    <div class="text-center py-5">
                        <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No chart data available</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Related Indicators -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header">
                    <h5 class="mb-0">Related Indicators</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <tbody>
                                @foreach($relatedIndicators as $indicator)
                                <tr>
                                    <td class="border-0">{{ $indicator['name'] }}</td>
                                    <td class="border-0 text-end fw-semibold">{{ $indicator['value'] }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Historical Data Table -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Historical Data (Annual)</h5>
                    <small class="text-muted">{{ $dataCount ?? 0 }} data points</small>
                </div>
                <div class="card-body">
                    @if(isset($historicalTable) && count($historicalTable) > 0)
                    <div class="table-responsive">
                        <table class="table table-hover" id="inflationTable">
                            <thead>
                                <tr>
                                    <th>Year</th>
                                    <th class="text-end">Inflation Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($historicalTable as $row)
                                <tr>
                                    <td>{{ $row['date'] }}</td>
                                    <td class="text-end fw-semibold {{ $row['raw_value'] > 0 ? 'text-danger' : 'text-success' }}">
                                        {{ $row['value'] }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center py-5">
                        <i class="fas fa-database fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No historical data available</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
/* FIXED CHART STYLES */
.chart-wrapper {
    position: relative;
    width: 100%;
    margin: 0 auto;
}

#inflationChart {
    width: 100% !important;
    height: 100% !important;
    display: block;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .chart-wrapper {
        height: 300px !important;
    }
    
    .card-body.position-relative {
        height: 350px !important;
    }
}
</style>
@endpush

@push('scripts')
{{-- Gunakan Chart.js dari local --}}
<script src="{{ asset('vendor/chart.js/chart.umd.js') }}"></script>

<script>
// Chart Data dari PHP
const chartLabels = @json($historicalChart['labels'] ?? []);
const chartValues = @json($historicalChart['values'] ?? []);

// Debug di console
console.log('=== INFLATION CHART DATA ===');
console.log('Labels (Years):', chartLabels);
console.log('Values:', chartValues);

// Initialize Chart dengan proper sizing
function initInflationChart() {
    const canvas = document.getElementById('inflationChart');
    if (!canvas) {
        console.error('Chart canvas not found');
        return null;
    }
    
    // Reset canvas jika sudah ada chart
    const existingChart = Chart.getChart(canvas);
    if (existingChart) {
        existingChart.destroy();
    }
    
    // Jika data kosong
    if (!chartLabels.length || !chartValues.length) {
        console.warn('No chart data available');
        canvas.parentElement.innerHTML = `
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                No chart data available
            </div>
        `;
        return null;
    }
    
    // Dapatkan context
    const ctx = canvas.getContext('2d');
    
    // Hitung aspect ratio berdasarkan jumlah data
    const dataCount = chartLabels.length;
    const baseWidth = 800;
    const minHeight = 350;
    const calculatedHeight = Math.max(minHeight, dataCount * 30);
    
    // Set canvas dimensions
    canvas.width = baseWidth;
    canvas.height = calculatedHeight;
    
    try {
        const inflationChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Annual Inflation Rate (%)',
                    data: chartValues,
                    borderColor: '#4361ee',
                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.2,
                    pointBackgroundColor: '#4361ee',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 6,
                    pointHoverRadius: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: dataCount > 10 ? 3 : 2, // Adjust aspect ratio based on data count
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            font: {
                                size: 12
                            },
                            padding: 20
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleColor: '#ffffff',
                        bodyColor: '#ffffff',
                        padding: 12,
                        cornerRadius: 6,
                        callbacks: {
                            label: function(context) {
                                const value = context.parsed.y;
                                const sign = value > 0 ? '+' : (value < 0 ? '-' : '');
                                return `Inflation: ${sign}${Math.abs(value).toFixed(2)}%`;
                            },
                            title: function(tooltipItems) {
                                return `Year: ${tooltipItems[0].label}`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            },
                            font: {
                                size: 12
                            },
                            padding: 10
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)',
                            drawBorder: false
                        },
                        title: {
                            display: true,
                            text: 'Inflation Rate (%)',
                            font: {
                                size: 13,
                                weight: 'bold'
                            },
                            padding: {top: 10, bottom: 20}
                        }
                    },
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false
                        },
                        ticks: {
                            font: {
                                size: 12
                            },
                            maxRotation: dataCount > 5 ? 45 : 0,
                            minRotation: dataCount > 5 ? 45 : 0,
                            padding: 10
                        },
                        title: {
                            display: true,
                            text: 'Year',
                            font: {
                                size: 13,
                                weight: 'bold'
                            },
                            padding: {top: 20, bottom: 10}
                        }
                    }
                },
                layout: {
                    padding: {
                        left: 10,
                        right: 10,
                        top: 20,
                        bottom: 20
                    }
                }
            }
        });
        
        console.log('Chart initialized successfully with dimensions:', {
            width: canvas.width,
            height: canvas.height,
            dataPoints: dataCount
        });
        
        // Handle window resize
        window.addEventListener('resize', function() {
            inflationChart.resize();
        });
        
        return inflationChart;
        
    } catch (error) {
        console.error('Chart initialization error:', error);
        
        // Fallback: tampilkan data dalam bentuk tabel
        const chartContainer = canvas.closest('.chart-wrapper') || canvas.parentElement;
        if (chartContainer) {
            chartContainer.innerHTML = `
                <div class="alert alert-warning">
                    <h6><i class="fas fa-exclamation-triangle me-2"></i>Chart Error - Data Table</h6>
                    <div class="table-responsive mt-3">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Year</th>
                                    <th class="text-end">Inflation Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${chartLabels.map((label, index) => `
                                    <tr>
                                        <td><strong>${label}</strong></td>
                                        <td class="text-end fw-bold ${chartValues[index] > 0 ? 'text-danger' : 'text-success'}">
                                            ${chartValues[index] > 0 ? '+' : ''}${chartValues[index].toFixed(2)}%
                                        </td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
            `;
        }
        
        return null;
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Small delay to ensure DOM is fully loaded
    setTimeout(initInflationChart, 100);
});

// Reinitialize if needed (for tabs, etc.)
if (typeof Livewire !== 'undefined') {
    Livewire.on('chartRefresh', function() {
        setTimeout(initInflationChart, 300);
    });
}
</script>
@endpush