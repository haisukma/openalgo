@extends('layouts.app')

@section('page-title')
    {{ __('Chart Saham') }}
@endsection

@section('content')

<!-- 🔄 TradingView Widget -->
<div class="tradingview-widget-container mb-4" id="tradingview_widget">
    <div class="tradingview-widget-copyright">
        <a href="https://www.tradingview.com/" rel="noopener nofollow" target="_blank"></a>
    </div>
</div>

<script type="text/javascript" src="https://s3.tradingview.com/external-embedding/embed-widget-ticker-tape.js" async></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    new TradingView.widget({
        "container_id": "tradingview_widget",
        "symbols": [
            {"description": "Tesla", "proName": "NASDAQ:TSLA"},
            {"description": "Apple Inc", "proName": "NASDAQ:AAPL"},
            {"description": "Nvidia", "proName": "NASDAQ:NVDA"},
            {"description": "Microsoft", "proName": "NASDAQ:MSFT"},
            {"description": "AMD", "proName": "NASDAQ:AMD"},
            {"description": "Meta", "proName": "NASDAQ:META"},
            {"description": "Netflix", "proName": "NASDAQ:NFLX"}
        ],
        "showSymbolLogo": true,
        "colorTheme": "light",
        "isTransparent": false,
        "displayMode": "compact",
        "locale": "en"
    });
});
</script>

<!-- 🔍 Form Analisa Saham -->
<div class="card mb-4">
    <div class="card-body">
        <h4 class="card-title">🔍 {{ __('Analisa Saham') }}</h4>
        <form id="analyze-form" method="POST" action="{{ route('tradinganalisa.analyze') }}">
            @csrf
            <div class="mb-3">
                <label for="symbol" class="form-label">
                    {{ __('Masukkan simbol saham') }} <code>({{ __('Contoh') }}: NASDAQ:AAPL)</code>
                </label>
                <input type="text" class="form-control" id="symbol" name="symbol" placeholder="{{ __('Contoh') }}: NASDAQ:TSLA" required pattern="^[A-Z]+:[A-Z0-9.-]+$">
            </div>
            <button type="submit" class="btn btn-primary">📊 {{ __('Analisa Sekarang') }}</button>
        </form>
    </div>
</div>

<!-- 📊 Hasil Analisa -->
@if(isset($result))
    <div class="card mt-4">
        <div class="card-body">
            <h5 class="card-title">📊 {{ __('Hasil Analisa') }}</h5>

            @if(isset($timestamp))
                <p><small class="text-muted">🕒 {{ __('Waktu analisa') }}: {{ $timestamp }}</small></p>
            @endif

            @if(is_array($result))
                <ul>
                    @foreach($result as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            @else
                <pre style="white-space: pre-wrap; font-family: inherit;">{{ $result }}</pre>
            @endif
        </div>
    </div>

    <!-- 🔗 Bagikan -->
    <div class="mt-3">
        <h6>🔗 {{ __('Bagikan Hasil Analisa') }}</h6>
        @php
            $shareText = is_array($result) ? implode("\n", $result) : $result;
        @endphp
        <a href="https://wa.me/?text={{ urlencode('📊 ' . __('Hasil Analisa Saham') . ":\n\n" . $shareText) }}" target="_blank" class="btn btn-success btn-sm me-2">📱 WhatsApp</a>
        <a href="mailto:?subject={{ __('Hasil Analisa Saham') }}&body={{ urlencode($shareText) }}" class="btn btn-primary btn-sm me-2">📧 Email</a>
        <a href="sms:?&body={{ urlencode($shareText) }}" class="btn btn-dark btn-sm me-2">📩 SMS</a>
        <button class="btn btn-secondary btn-sm" id="copy-btn">📋 {{ __('Salin') }}</button>
    </div>

    <!-- 📈 Rating Analis -->
    @if(isset($rating_consensus_graph_url))
        <div class="card mt-4">
            <div class="card-body text-center">
                <h5>📈 {{ __('Distribusi Rating Analis') }}</h5>
                <img src="{{ $rating_consensus_graph_url }}" alt="Rating Chart" class="img-fluid rounded" style="max-width: 400px;" />
                <a href="{{ $rating_consensus_graph_url }}" download="rating_chart_{{ $symbol }}.png" class="btn btn-outline-primary btn-sm mt-2">
                    ⬇️ {{ __('Unduh Grafik') }}
                </a>
            </div>
        </div>
    @endif

    <!-- 🕌 Status Syariah -->
    @if(isset($is_halal))
        <div class="card mt-3">
            <div class="card-body">
                <h6>🕌 {{ __('Status Syariah') }}</h6>
                @if($is_halal['is_halal'])
                    <p class="text-success">✅ {{ __('Saham ini termasuk dalam daftar syariah.') }}</p>
                @else
                    <p class="text-danger">❌ {{ __('Saham ini tidak terdaftar dalam ETF/daftar syariah.') }}</p>
                @endif
            </div>
        </div>
    @endif
@endif

@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const copyBtn = document.getElementById('copy-btn');
    const shareText = @json(strip_tags($shareText ?? ''));

    copyBtn.addEventListener('click', function () {
        navigator.clipboard.writeText(shareText)
            .then(() => alert('✅ {{ __("Teks berhasil disalin!") }}'))
            .catch(() => alert('❌ {{ __("Gagal menyalin teks.") }}'));
    });
});
</script>
@endsection
