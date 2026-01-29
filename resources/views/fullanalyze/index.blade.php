@extends('layouts.app')
@section('page-title')
{{ __('Chart Saham') }}
@endsection

@section('content')
<style>
.page-header { display: none !important; }
</style>

<div class="container-fluid py-4">

    {{-- Header --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0" style="color:white;"><i class="fas fa-robot me-2"></i>AI Stock Analysis Suite</h2>
                    <span class="badge bg-light text-primary fs-6">{{ config('app.name') }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Left Column --}}
        <div class="col-lg-6">

            {{-- ERROR --}}
            @if($error)
                <div class="alert alert-danger">{{ $error }}</div>
            @endif

            {{-- Form --}}
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <form id="analysisForm" method="POST" action="{{ route('full-ai-analys.fullai.analyze') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="symbol" class="form-label"><i class="fas fa-chart-line me-1"></i> {{ __('Stock Symbol') }}</label>
                            <input type="text" name="symbol" id="symbol"
                                class="form-control @error('symbol') is-invalid @enderror"
                                value="{{ old('symbol', $symbol ?? 'NASDAQ:AAPL') }}" required>
                            @error('symbol')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        @php
                            
                        
                        $intervalOptions = [
                                            '15min' => __('15 Menit'),
                                            '30min' => __('30 Menit'),
                                            '1h'    => __('1 Jam'),
                                            '1d'    => __('1 Hari'),
                                        ];
                            $selectedIntervals = old('intervals', request('intervals', ['15min','30min','1h','1d']));
                        @endphp
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-clock me-1"></i> {{ __('Interval Analisa') }}</label>
                            @foreach($intervalOptions as $key => $label)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="intervals[]"
                                        value="{{ $key }}" id="interval_{{ $key }}"
                                        {{ in_array($key, $selectedIntervals) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="interval_{{ $key }}">{{ $label }}</label>
                                </div>
                            @endforeach
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-bolt me-2"></i>{{ __('Run Analysis') }}
                        </button>
                    </form>
                </div>
            </div>

            {{-- Hasil GPT Analysis --}}
            @if($result)
                <div class="card mt-4">
                    <div class="card-body">
                        <h5 class="card-title">📊 {{ __('Hasil Analisa GPT') }}</h5>
                        <pre style="white-space: pre-wrap; font-family: inherit;">{{ $result }}</pre>
                    </div>
                </div>
            @endif

            {{-- Share Buttons --}}
            @if($result)
                @php
                    $shareText = is_array($result) ? ($result['gpt_analysis'] ?? json_encode($result)) : $result;
                    $encodedText = urlencode("📊 Hasil Analisa Saham:\n\n" . $shareText);
                @endphp
                <div class="mt-3">
                    <h6>🔗 {{ __('Bagikan Hasil Analisa') }}</h6>
                    <a href="https://wa.me/?text={{ $encodedText }}" target="_blank" class="btn btn-success btn-sm me-2">📱 WhatsApp</a>
                    <a href="mailto:?subject={{ __('Hasil Analisa Saham') }}&body={{ $encodedText }}" class="btn btn-primary btn-sm me-2">📧 Email</a>
                    <a href="sms:?&body={{ $encodedText }}" class="btn btn-dark btn-sm me-2">📩 SMS</a>
                    <button type="button" class="btn btn-secondary btn-sm" id="copyBtn" data-share='@json(strip_tags($shareText))'>📋 {{ __('Salin') }}</button>
                </div>
            @endif

            {{-- Grafik Rating --}}
            @if($rating_consensus_graph_url)
                <div class="card mt-4 text-center">
                    <div class="card-body">
                        <h5>📈 {{ __('Distribusi Rating Analis') }}</h5>
                        <img src="{{ $rating_consensus_graph_url }}" class="img-fluid rounded" style="max-width:400px;" alt="Rating Chart">
                        <a href="{{ $rating_consensus_graph_url }}" download="rating_chart_{{ $symbol }}.png" class="btn btn-outline-primary btn-sm mt-2">⬇️ {{ __('Unduh Grafik') }}</a>
                    </div>
                </div>
            @endif

            {{-- Status Syariah --}}
            @if($is_halal)
                <div class="card mt-3">
                    <div class="card-body">
                        <h6>🕌 {{ __('Status Syariah') }}:</h6>
                        @if($is_halal['is_halal'])
                            <p class="text-success">✅ {{ __('Saham ini termasuk dalam daftar syariah.') }}</p>
                        @else
                            <p class="text-danger">❌ {{ __('Saham ini tidak terdaftar dalam ETF/daftar syariah.') }}</p>
                        @endif
                    </div>
                </div>
            @endif

        </div>

        {{-- Right Column: Sentiment --}}
        <div class="col-lg-6">
            <div class="sticky-top" style="top:20px;">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-info text-white">
                        <h3 class="h6 mb-0"><i class="fas fa-chart-area me-2"></i>{{ __('Sentiment Analysis') }}</h3>
                    </div>
                    <div class="card-body">
                        @if($sentiment && isset($sentiment['feed']))
                            @php
                                $summary = collect($sentiment['feed']);
                                $avgScore = $summary->pluck('overall_sentiment_score')->avg();
                                $avgLabel = $avgScore > 0.1 ? 'Positive' : ($avgScore < -0.1 ? 'Negative' : 'Neutral');
                            @endphp

                            <p><strong>📊 Sentiment Summary</strong></p>
                            <ul>
                                <li><strong>Sentiment:</strong> {{ $avgLabel }}</li>
                                <li><strong>Average Score:</strong> {{ number_format($avgScore,2) }}</li>
                            </ul>

                            <p><strong>📰 Headlines:</strong></p>
                            <div class="accordion" id="sentimentAccordion">
                                @foreach($sentiment['feed'] as $index => $item)
                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="heading{{ $index }}">
                                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $index }}" aria-expanded="false" aria-controls="collapse{{ $index }}">
                                                {{ $item['title'] }}
                                                <span class="badge ms-2 
                                                    @if($item['overall_sentiment_label']=='Positive') bg-success 
                                                    @elseif($item['overall_sentiment_label']=='Negative') bg-danger 
                                                    @else bg-secondary @endif">
                                                    {{ $item['overall_sentiment_label'] }}
                                                </span>
                                            </button>
                                        </h2>
                                        <div id="collapse{{ $index }}" class="accordion-collapse collapse" aria-labelledby="heading{{ $index }}" data-bs-parent="#sentimentAccordion">
                                            <div class="accordion-body">
                                                <p>{{ $item['summary'] ?? '-' }}</p>
                                                <small class="text-muted">{{ $item['source'] }} - {{ \Carbon\Carbon::createFromFormat('Ymd\THis',$item['time_published'])->translatedFormat('d M Y H:i') }}<br>
                                                <a href="{{ $item['url'] }}" target="_blank" class="text-primary">🔗 {{ __('Baca Selengkapnya') }}</a></small>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted">{{ __('Tidak ada data sentimen tersedia untuk saat ini.') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){
    // Copy button
    const copyBtn = document.getElementById('copyBtn');
    if(copyBtn){
        copyBtn.addEventListener('click', function(){
            navigator.clipboard.writeText(copyBtn.dataset.share)
                .then(()=>alert("✅ {{ __('Teks berhasil disalin!') }}"))
                .catch(()=>alert("❌ {{ __('Gagal menyalin teks.') }}"));
        });
    }

    // Auto prefix NASDAQ
    const input = document.getElementById('symbol');
    if(input){
        input.addEventListener('blur', function(){
            let val = input.value.trim().toUpperCase();
            if(!val || val.includes(':')) return;
            let detectedExchange = "NASDAQ";
            const exchanges = {
                "NYSE":["IBM","KO","GE","XOM","BA","JNJ"],
                "AMEX":["SPY","QQQ","DIA"],
                "NASDAQ":["AAPL","MSFT","GOOG","META","TSLA","NVDA"]
            };
            for(const [ex,tickers] of Object.entries(exchanges)){
                if(tickers.includes(val)){ detectedExchange = ex; break; }
            }
            input.value = detectedExchange + ":" + val;
        });
    }
});
</script>
@endsection
