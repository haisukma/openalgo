@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Prediksi Harga Saham') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Prediksi Harga Saham') }}</li>
@endsection

@section('title', 'Prediksi Harga Saham')

@section('content')
<div class="container mx-auto p-4" style="padding-top:30px;">
    <!-- <h1 class="text-2xl font-semibold mb-4">{{ __('Prediksi Harga Saham') }}</h1> -->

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

    {{-- Form --}}
    <div class="bg-white shadow p-4 rounded mb-6">
        <form method="POST" action="{{ route('prediksi.predict') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="symbol" class="block font-medium">{{ __('Simbol Saham') }}</label>
                    <input type="text" id="symbol" name="symbol" value="{{ old('symbol', $symbol ?? '') }}"
                           class="w-full border border-gray-300 rounded px-3 py-2" required>
                </div>
                <!-- <div>
                    <label for="window_size" class="block font-medium">Window Size</label>
                    <input type="number" id="window_size" name="window_size"
                           value="{{ old('window_size', $windowSize ?? 20) }}"
                           class="w-full border border-gray-300 rounded px-3 py-2" min="5" max="200">
                </div>
                <div>
                    <label for="train_split_size" class="block font-medium">Train Split (0.5 - 0.95)</label>
                    <input type="number" step="0.01" id="train_split_size" name="train_split_size"
                           value="{{ old('train_split_size', $trainSplit ?? 0.8) }}"
                           class="w-full border border-gray-300 rounded px-3 py-2" min="0.5" max="0.95">
                </div>
                <div>
                    <label for="num_epoch" class="block font-medium">Epoch</label>
                    <input type="number" id="num_epoch" name="num_epoch"
                           value="{{ old('num_epoch', $numEpoch ?? 50) }}"
                           class="w-full border border-gray-300 rounded px-3 py-2" min="1" max="300">
                </div> -->
            </div>

            <div class="pt-2">
                <button type="submit" class="bg-blue-600 text-white px-5 py-2 rounded hover:bg-blue-700">
                    {{ __('Prediksi') }}
                </button>
            </div>
        </form>
    </div>

    {{-- Hasil Prediksi --}}
    @if (!empty($data) && !empty($data['dates']) && count($data['dates']) > 1)
        <div class="bg-gray-50 border border-gray-200 rounded p-4 mb-6">
            <h2 class="text-lg font-semibold mb-2">Hasil Prediksi untuk: {{ $data['symbol'] }}</h2>
            <p class="mb-1">Periode: {{ $data['display_date_range'] }}</p>
            <p class="mb-1">Prediksi harga penutupan hari berikutnya:
                <strong>{{ number_format($data['next_day_prediction'], 4) }}</strong>
            </p>
        </div>

        {{-- Grafik --}}
        <div class="bg-white p-4 shadow rounded">
            <div class="flex justify-end mb-2">
                <button onclick="resetZoom()" class="text-sm text-blue-600 underline">Reset Zoom</button>
            </div>
            <canvas id="stockChart" style="min-height: 360px;"></canvas>
        </div>
    @endif
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/chart.min.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-zoom@2.0.1"></script>
<script>
    window.addEventListener('load', function () {
        if (typeof Chart === 'undefined') {
            console.warn('Chart.js lokal tidak ditemukan. Memuat dari CDN...');
            var s = document.createElement('script');
            s.src = 'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js';
            s.integrity = 'sha512-MR8zHvPKz7dUSFoL+1qfSeKLNjTscGWrY9NHQ4yilT2+twczAM6ZMNODKnKHkLsAeQdp9xGUcKzBNoYOrO6zyA==';
            s.crossOrigin = 'anonymous';
            s.referrerPolicy = 'no-referrer';
            s.onload = drawChart;
            document.head.appendChild(s);
        } else {
            drawChart();
        }
    });

    let chartInstance = null;

    function drawChart() {
    @if (!empty($data) && !empty($data['dates']) && count($data['dates']) > 1)
    const labels    = @json($data['dates']);
    const actual    = @json($data['actual']);
    const trainPred = @json($data['train_pred']);
    const valPred   = @json($data['val_pred']);
    const nextDay   = @json($data['next_day_prediction']);

    const extendedLabels    = [...labels, "Next day"];
    const extendedActual    = [...actual, null];
    const extendedTrainPred = [...trainPred, null];
    const extendedValPred   = [...valPred, nextDay];

    const canvas = document.getElementById('stockChart');
    if (!canvas) {
        console.error('Canvas #stockChart tidak ditemukan.');
        return;
    }

    const ctx = canvas.getContext('2d');

    const initialDisplayCount = 50; // tampilkan 50 terakhir, sisanya bisa digeser

    chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: extendedLabels,
            datasets: [
                {
                    label: 'Actual',
                    data: extendedActual,
                    borderWidth: 1.2,
                    borderColor: 'black',
                    spanGaps: true
                },
                {
                    label: 'Train Prediction',
                    data: extendedTrainPred,
                    borderWidth: 1,
                    borderColor: 'green',
                    borderDash: [3, 3],
                    spanGaps: true
                },
                {
                    label: 'Validation + Next Day',
                    data: extendedValPred,
                    borderWidth: 1,
                    borderColor: 'blue',
                    borderDash: [5, 5],
                    pointRadius: 3,
                    spanGaps: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            animation: false,
            interaction: {
                intersect: false,
                mode: 'index'
            },
            plugins: {
                zoom: {
                    pan: {
                        enabled: true,
                        mode: 'x',
                        modifierKey: null // tidak perlu tekan tombol
                    },
                    zoom: {
                        wheel: {
                            enabled: true
                        },
                        pinch: {
                            enabled: true
                        },
                        mode: 'x'
                    }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false
                }
            },
            scales: {
                x: {
                    min: extendedLabels.length > initialDisplayCount 
                        ? extendedLabels.length - initialDisplayCount 
                        : 0,
                    max: extendedLabels.length - 1,
                    ticks: {
                        maxTicksLimit: 20
                    }
                },
                y: {
                    beginAtZero: false
                }
            }
        }
    });
    @else
    console.warn('Tidak ada data yang bisa digambar.');
    @endif
}

    function resetZoom() {
        if (chartInstance) {
            chartInstance.resetZoom();
        }
    }
</script>
@endsection
