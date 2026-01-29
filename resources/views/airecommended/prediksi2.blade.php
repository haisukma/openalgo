@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Prediksi Harga Saham') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Prediksi Harga Saham') }}</li>
@endsection

@section('title', 'Prediksi Harga Saham (AI)')

@section('content')
<div class="container mx-auto p-4" style="padding-top:30px;">
    <!-- <h1 class="text-2xl font-semibold mb-4">Prediksi Harga Saham (GPT)</h1> -->

    {{-- Error Handling --}}
    @if ($errors->any())
        <div class="bg-red-100 text-red-700 p-3 rounded mb-4">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form Prediksi --}}
    <div class="bg-white shadow p-4 rounded mb-6">
        <form method="POST" action="{{ route('prediksi.predict') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block font-medium">{{ __('Simbol Saham') }}</label>
                    <input type="text" name="symbol" value="{{ old('symbol', $symbol ?? '') }}"
                        class="w-full border border-gray-300 rounded px-3 py-2"
                        required placeholder="example: BBRI">
                </div>

                <!-- <div>
                    <label class="block font-medium">Window Size</label>
                    <input type="number" name="window_size" value="{{ old('window_size', $window_size ?? 20) }}"
                        class="w-full border border-gray-300 rounded px-3 py-2" min="5" max="200">
                </div>

                <div>
                    <label class="block font-medium">Train Split</label>
                    <input type="number" step="0.1" name="train_split_size"
                        value="{{ old('train_split_size', $train_split_size ?? 0.8) }}"
                        class="w-full border border-gray-300 rounded px-3 py-2"
                        min="0.1" max="0.9">
                </div>

                <div>
                    <label class="block font-medium">Epoch</label>
                    <input type="number" name="num_epoch" value="{{ old('num_epoch', $num_epoch ?? 50) }}"
                        class="w-full border border-gray-300 rounded px-3 py-2"
                        min="5" max="200">
                </div> -->
            </div>

            <div class="flex justify-end">
                <button class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">
                    {{ __('Jalankan Prediksi') }}
                </button>
            </div>
        </form>
    </div>

    {{-- Summary AI --}}
    @if (!empty($result))
        <div class="bg-white p-4 rounded shadow mb-4">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-lg font-semibold"> {{ __('Ringkasan AI') }} — {{ $symbol }}</h2>

                    @if(!empty($result['structured']))
                        <p class="mt-2"><strong>Outlook:</strong> {{ $result['structured']['outlook'] ?? '-' }}</p>
                        <p><strong>Signal:</strong> {{ $result['structured']['signal'] ?? '-' }} — 
                           <strong>Conviction:</strong> {{ $result['structured']['conviction'] ?? '-' }}</p>
                        <p class="whitespace-pre-line mt-2">
                            {{ $result['structured']['short_term_text'] ?? '' }}
                        </p>
                    @else
                        <p class="text-sm text-gray-600">
                            AI predictions are not always accurate; use this analysis as additional guidance, not as a final decision.
                        </p>
                    @endif
                </div>

                <div class="text-right">
                    @if(isset($result['prediction']))
                        <div class="text-sm text-gray-500">Prediksi (next day)</div>
                        <div class="text-2xl font-bold">{{ number_format($result['prediction'], 2) }}</div>
                    @elseif(!empty($result['summary_stats']['last_close']))
                        <div class="text-sm text-gray-500">{{ __('Harga Terakhir') }}</div>
                        <div class="text-2xl font-bold">{{ number_format($result['summary_stats']['last_close'], 2) }}</div>
                    @endif

                    @if(isset($result['sentiment_score']))
                        <div class="mt-2 text-sm">Sentiment score:
                            <span class="inline-block bg-gray-100 px-2 py-1 rounded">
                                {{ $result['sentiment_score'] }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

  {{-- Layout Grafik --}}
@if (!empty($result))
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

    {{-- LEFT --}}
    <div class="lg:col-span-2 space-y-4">

        <div class="bg-white p-4 shadow rounded">
            <div class="flex justify-between mb-2">
                <h3 class="font-semibold">Prediction vs Actual (30 days)</h3>
            </div>
            <div class="h-80"> {{-- Fixed height container --}}
                <canvas id="compareChart"></canvas>
            </div>
        </div>

        <div class="bg-white p-4 shadow rounded">
            <h3 class="font-semibold mb-2">Volume</h3>
            <div class="h-80"> {{-- Fixed height container --}}
                <canvas id="candlePro"></canvas>
            </div>
            <div class="mt-4 h-40"> {{-- Fixed height container --}}
                <canvas id="volumeChart"></canvas>
            </div>
        </div>

        <div class="grid grid grid-1 md:grid-cols-2 gap-4">
            <div class="bg-white p-4 shadow rounded">
                <h3 class="font-semibold mb-2">{{ __('Trend Harga 7 Hari') }}</h3>
                <div class="h-64"> {{-- Fixed height container --}}
                    <canvas id="trend7"></canvas>
                </div>
            </div>
            <div class="bg-white p-4 shadow rounded">
                <h3 class="font-semibold mb-2">{{ __('Trend Harga 30 Hari') }}</h3>
                <div class="h-64"> {{-- Fixed height container --}}
                    <canvas id="trend30"></canvas>
                </div>
            </div>
        </div>

    </div>

    {{-- RIGHT --}}
    <div class="space-y-4">
        <div class="bg-white p-4 rounded shadow">
            <h3 class="font-semibold mb-2">Sentiment Breakdown</h3>
            <div class="h-64"> {{-- Fixed height container --}}
                <canvas id="sentimentPie"></canvas>
            </div>
            <div class="mt-3 h-32"> {{-- Fixed height container --}}
                <canvas id="sentimentBar"></canvas>
            </div>
        </div>

        <div class="bg-white p-4 shadow rounded">
            <h3 class="font-semibold mb-2">Analyze AI (raw)</h3>
            <div class="text-sm text-gray-700 whitespace-pre-line"
                 style="max-height:280px; overflow:auto;">
                {!! nl2br(e($result['raw_text'] ?? ($result['analysis'] ?? ''))) !!}
            </div>
        </div>
    </div>

</div>
@endif
@endsection

@section('scripts')
<script src="{{ asset('js/chartjs/chart.min.js') }}"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        try {
            const result = @json($result ?? null);
            if (!result) {
                console.log('No result data available');
                return;
            }

            console.log('Data loaded:', result);

            // Safe data access function
            const safe = (path, fallback = null) => {
                try {
                    const parts = path.split('.');
                    let cur = result;
                    for (const p of parts) {
                        if (cur === undefined || cur === null) return fallback;
                        cur = cur[p];
                    }
                    return cur === undefined ? fallback : cur;
                } catch (e) {
                    return fallback;
                }
            };

            // ---------- Price Chart & Volume ----------
            (function renderCandleVolume() {
                const candles = safe('candles', []);
                console.log('Candles data length:', candles.length);
                
                if (!candles.length) {
                    console.log('No candles data available');
                    return;
                }

                const ctxCandle = document.getElementById('candlePro');
                const ctxVol = document.getElementById('volumeChart');
                
                if (!ctxCandle) return;

                // Prepare data - SIMPLE VERSION tanpa date adapter
                const closePrices = candles.map(c => parseFloat(c.close));
                const dates = candles.map(c => c.date);
                const labels = candles.map((c, i) => {
                    // Format tanggal sederhana tanpa date adapter
                    const date = new Date(c.date);
                    return `${date.getDate()}/${date.getMonth() + 1}`;
                });

                // Price chart - basic line chart
                new Chart(ctxCandle, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Close Price',
                            data: closePrices,
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            borderWidth: 2,
                            tension: 0.1,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: true },
                            tooltip: {
                                callbacks: {
                                    title: function(tooltipItems) {
                                        const index = tooltipItems[0].dataIndex;
                                        return dates[index] || `Day ${index + 1}`;
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                // Gunakan category scale instead of time
                                type: 'category',
                                ticks: {
                                    maxTicksLimit: 20 // Batasi jumlah label yang ditampilkan
                                }
                            }
                        }
                    }
                });

                // Volume chart
                if (ctxVol) {
                    const volumes = candles.map(c => c.volume || 0);
                    new Chart(ctxVol, {
                        type: 'bar',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Volume',
                                data: volumes,
                                backgroundColor: 'rgba(99, 102, 241, 0.6)'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                x: { 
                                    display: false // Sembunyikan label x-axis untuk volume
                                },
                                y: { beginAtZero: true }
                            }
                        }
                    });
                }
            })();

            // ---------- Prediction vs Actual ----------
            (function renderCompare() {
                const actual = safe('actual_30d', []);
                const predicted = safe('predicted_30d', []);
                const labels = Array.from({length: 30}, (_, i) => `Day ${i + 1}`);
                const ctx = document.getElementById('compareChart');
                if (!ctx) return;

                const datasets = [];
                if (actual.length) {
                    datasets.push({
                        label: 'Actual (30d)',
                        data: actual,
                        borderWidth: 2,
                        borderColor: '#1f2937',
                        backgroundColor: 'rgba(31, 41, 55, 0.1)',
                        pointRadius: 2
                    });
                }
                if (predicted.length) {
                    datasets.push({
                        label: 'Predicted (30d)',
                        data: predicted,
                        borderWidth: 2,
                        borderDash: [5, 5],
                        borderColor: '#0d9488',
                        backgroundColor: 'rgba(13, 148, 136, 0.1)',
                        pointRadius: 2
                    });
                }

                if (datasets.length === 0) return;

                new Chart(ctx, {
                    type: 'line',
                    data: { labels, datasets },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'top' }
                        }
                    }
                });
            })();

            // ---------- Trend Charts ----------
            (function renderTrends() {
                const t7 = safe('trend_7d', []);
                const t30 = safe('trend_30d', []);
                
                const trend7El = document.getElementById('trend7');
                const trend30El = document.getElementById('trend30');

                if (t7.length && trend7El) {
                    new Chart(trend7El, {
                        type: 'line',
                        data: {
                            labels: t7.map((_, i) => `D${i + 1}`),
                            datasets: [{
                                label: '7-Day Trend',
                                data: t7,
                                borderWidth: 2,
                                borderColor: '#8b5cf6',
                                backgroundColor: 'rgba(139, 92, 246, 0.1)',
                                tension: 0.3,
                                fill: true
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } }
                        }
                    });
                }

                if (t30.length && trend30El) {
                    new Chart(trend30El, {
                        type: 'line',
                        data: {
                            labels: t30.map((_, i) => i % 5 === 0 ? `D${i + 1}` : ''),
                            datasets: [{
                                label: '30-Day Trend',
                                data: t30,
                                borderWidth: 2,
                                borderColor: '#059669',
                                backgroundColor: 'rgba(5, 150, 105, 0.1)',
                                tension: 0.2,
                                fill: true
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } }
                        }
                    });
                }
            })();

            // ---------- Sentiment Charts ----------
            (function renderSentiment() {
                const breakdown = safe('sentiment_breakdown', null);
                const score = safe('sentiment_score', null);
                const pieEl = document.getElementById('sentimentPie');
                const barEl = document.getElementById('sentimentBar');

                if (breakdown && pieEl) {
                    new Chart(pieEl, {
                        type: 'doughnut',
                        data: {
                            labels: ['Positive', 'Neutral', 'Negative'],
                            datasets: [{
                                data: [
                                    breakdown.positive || 0,
                                    breakdown.neutral || 0,
                                    breakdown.negative || 0
                                ],
                                backgroundColor: ['#10b981', '#6b7280', '#ef4444']
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { position: 'bottom' } }
                        }
                    });
                }

                if (score !== null && barEl) {
                    new Chart(barEl, {
                        type: 'bar',
                        data: {
                            labels: ['Sentiment Score'],
                            datasets: [{
                                data: [score],
                                backgroundColor: score >= 0 ? '#10b981' : '#ef4444'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                y: {
                                    min: -1,
                                    max: 1,
                                    ticks: { stepSize: 0.5 }
                                }
                            }
                        }
                    });
                }
            })();

        } catch (err) {
            console.error('Error rendering charts:', err);
        }
    });
</script>
@endsection
