{{-- resources/views/company/news.blade.php --}}
@extends('layouts.app', ['title' => "{$symbol} • News & Sentiment"])

@section('page-title')
    @php
        $sym = strtoupper($symbol ?? (request()->route('symbol') ?? ''));
    @endphp
    {{ $sym ? $sym . ' • ' : '' }} {{ __('Company News') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('Company News') }}</li>
@endsection


<style>
    .news-card .line-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden
    }

    .news-card .line-3 {
        -webkit-line-clamp: 3
    }

    .news-card img,
    .news-placeholder {
        object-fit: cover;
        width: 100%;
        height: 160px;
        border-top-left-radius: .5rem;
        border-top-right-radius: .5rem
    }

    .badge-chip {
        border-radius: 999px
    }
</style>


@php
    if (!function_exists('sentiment_badge_class')) {
        function sentiment_badge_class(?string $label): string
        {
            $t = strtolower((string) $label);
            return match (true) {
                str_contains($t, 'strong') && str_contains($t, 'bullish') => 'bg-success',
                str_contains($t, 'bullish') => 'bg-secondary',
                str_contains($t, 'neutral') => 'bg-secondary',
                str_contains($t, 'somewhat-bearish') => 'bg-warning text-dark',
                str_contains($t, 'bearish') => 'bg-danger',
                default => 'bg-secondary',
            };
        }
    }
    if (!function_exists('sentiment_key')) {
        // Normalisasi ke: bullish | bearish | neutral
        function sentiment_key(?string $label): string
        {
            $t = strtolower((string) $label);
            return str_contains($t, 'bullish') ? 'bullish' : (str_contains($t, 'bearish') ? 'bearish' : 'neutral');
        }
    }
@endphp



@section('content')


    <div class="row">
        <div class="col-sm-12">

            <div class="col-lg-12 mt-3 company-sticky" id="companySticky">
                <div class="co-compact">
                    <x-company.nav :symbol="$symbol" active="advance-tool-news" />
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-body text-danger">
                            <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3 bg-white">
                                <div>
                                    <h1 class="h4 mb-1">{{ $symbol }} News & Sentiment</h1>
                                    <div class="text-muted small">Data by Alpha Vantage </div>
                                </div>
                                <form class="d-flex gap-2" method="get" action="{{ route('company.news', $symbol) }}">
                                    <select name="sort" class="form-select form-select-sm" style="width:auto">
                                        <option value="LATEST" {{ ($query['sort'] ?? '') === 'LATEST' ? 'selected' : '' }}>
                                            Latest
                                        </option>
                                        <option value="EARLIEST"
                                            {{ ($query['sort'] ?? '') === 'EARLIEST' ? 'selected' : '' }}>
                                            Earliest
                                        </option>
                                    </select>
                                </form>
                            </div>


                            <div class="row g-3">
                                <div class="col-lg-8 col-xl-9">
                                    {{-- Tabs filter --}}
                                    <ul class="nav nav-tabs mb-3" id="sentTabs" role="tablist">
                                        <li class="nav-item">
                                            <button type="button" data-filter="all" class="nav-link active" role="tab">
                                                All
                                                <span class="badge bg-secondary ms-1">{{ $summary['total'] }}</span>
                                            </button>
                                        </li>
                                        <li class="nav-item">
                                            <button type="button" data-filter="bullish" class="nav-link" role="tab">
                                                Bullish
                                                <span class="badge bg-success ms-1">{{ $summary['bullish'] }}</span>
                                            </button>
                                        </li>
                                        <li class="nav-item">
                                            <button type="button" data-filter="neutral" class="nav-link" role="tab">
                                                Neutral
                                                <span class="badge bg-secondary ms-1">{{ $summary['neutral'] }}</span>
                                            </button>
                                        </li>
                                        <li class="nav-item">
                                            <button type="button" data-filter="bearish" class="nav-link" role="tab">
                                                Bearish
                                                <span class="badge bg-danger ms-1">{{ $summary['bearish'] }}</span>
                                            </button>
                                        </li>
                                    </ul>


                                    {{-- Cards grid --}}
                                    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3" id="newsGrid">
                                        @forelse($items as $it)
                                            @php
                                                $lbl = $it['ticker_label'] ?? ($it['overall_label'] ?? 'Neutral');
                                                $badge = sentiment_badge_class($lbl);
                                                $sentKey = sentiment_key($lbl); // bullish|bearish|neutral
                                            @endphp
                                            <div class="col news-item" data-sent="{{ $sentKey }}">
                                                <div class="card h-100 shadow-sm news-card rounded-3">
                                                    @if ($it['image'])
                                                        <img src="{{ $it['image'] }}" alt="thumb">
                                                    @else
                                                        <div
                                                            class="news-placeholder d-flex align-items-center justify-content-center text-muted">
                                                            <span class="small">No Image</span>
                                                        </div>
                                                    @endif


                                                    <div class="card-body d-flex flex-column">
                                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                                            <span
                                                                class="badge {{ $badge }}">{{ $lbl ?? '—' }}</span>
                                                            @if ($it['ticker_score'] !== null)
                                                                <span class="badge bg-light text-dark border">
                                                                    Score: {{ number_format($it['ticker_score'], 3) }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <a href="{{ $it['url'] }}" target="_blank" rel="noopener"
                                                            class="stretched-link text-decoration-none">
                                                            <h6 class="mb-1 line-2">{{ $it['title'] }}</h6>
                                                        </a>
                                                        <div class="text-muted small mb-2">
                                                            {{ $it['source'] }} • {{ $it['published_human'] ?? '' }}
                                                        </div>
                                                        @if ($it['summary'])
                                                            <div class="text-secondary small line-3 mb-2">
                                                                {{ $it['summary'] }}
                                                            </div>
                                                        @endif
                                                        @if (!empty($it['ticker_sentiment']))
                                                            <div class="mt-auto pt-2 d-flex flex-wrap gap-1">
                                                                @foreach ($it['ticker_sentiment'] as $ts)
                                                                    <span
                                                                        class="badge badge-chip {{ sentiment_badge_class($ts['ticker_sentiment_label'] ?? null) }}">
                                                                        {{ $ts['ticker'] }}
                                                                        {{ number_format((float) $ts['ticker_sentiment_score'], 3) }}
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                    <div class="card-footer bg-transparent border-0 pt-0 pb-3 px-3">
                                                        @if (!empty($it['authors']))
                                                            <div class="small text-muted">By:
                                                                {{ implode(', ', $it['authors']) }}
                                                            </div>
                                                        @endif
                                                        <div class="small text-muted">{{ $it['source_domain'] }}</div>
                                                    </div>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="col">
                                                <div class="alert alert-secondary">No news available.</div>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>

                                {{-- Sidebar score --}}
                                <div class="col-lg-4 col-xl-3">
                                    <div class="card shadow-sm rounded-3">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center justify-content-between mb-2">
                                                <h6 class="mb-0">News Score (7D)</h6>
                                                @if (!is_null($summary['avg_score']))
                                                    @php
                                                        $avg = (float) $summary['avg_score'];
                                                        $label =
                                                            $avg >= 0.35
                                                                ? 'Bullish'
                                                                : ($avg <= -0.35
                                                                    ? 'Bearish'
                                                                    : (abs($avg) < 0.15
                                                                        ? 'Neutral'
                                                                        : ($avg > 0
                                                                            ? 'Somewhat-Bullish'
                                                                            : 'Somewhat-Bearish')));
                                                    @endphp
                                                    <span
                                                        class="badge {{ sentiment_badge_class($label) }}">{{ $label }}</span>
                                                @endif
                                            </div>
                                            @if (!is_null($summary['avg_score']))
                                                <div class="progress mb-2" role="progressbar" aria-label="Sentiment">
                                                    @php
                                                        // map -1..1 -> 0..100
                                                        $pct = (int) round(($summary['avg_score'] + 1) * 50);
                                                    @endphp
                                                    <div class="progress-bar" style="width: {{ $pct }}%">
                                                        {{ number_format($summary['avg_score'], 3) }}</div>
                                                </div>
                                            @endif
                                            <ul class="list-unstyled small mb-0">
                                                <li>Total articles: <strong>{{ $summary['total'] }}</strong></li>
                                                <li>Bullish: <strong
                                                        class="text-success">{{ $summary['bullish'] }}</strong></li>
                                                <li>Neutral: <strong>{{ $summary['neutral'] }}</strong></li>
                                                <li>Bearish: <strong class="text-danger">{{ $summary['bearish'] }}</strong>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>

                                    {{-- <div class="card shadow-sm rounded-3 mt-3">
                        <div class="card-body small">
                            <div class="fw-semibold mb-1">Definition</div>
                            <div class="text-muted">{{ $meta['sentiment_def'] }}</div>
                            <hr>
                            <div class="text-muted">{{ $meta['relevance_def'] }}</div>
                        </div>
                    </div> --}}

                                    {{-- <div class="accordion mt-3" id="faq">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" data-bs-toggle="collapse"
                                    data-bs-target="#f1">Apa
                                    itu News Sentiment?</button>
                            </h2>
                            <div id="f1" class="accordion-collapse collapse" data-bs-parent="#faq">
                                <div class="accordion-body small">
                                    Skor dihitung Alpha Vantage dari NLP berbagai sumber berita. Nilai −1..+1 (negatif ke
                                    positif).
                                </div>
                            </div>
                        </div>
                    </div> --}}
                                </div>
                            </div><!-- row -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            const pills = document.querySelectorAll('#sentTabs [data-filter]');
            const items = document.querySelectorAll('#newsGrid .news-item');

            pills.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    // aktifkan tab
                    pills.forEach(x => x.classList.remove('active'));
                    this.classList.add('active');

                    const f = this.dataset.filter; // all | bullish | neutral | bearish
                    items.forEach(card => {
                        const label = (card.getAttribute('data-sent') || 'neutral')
                            .toLowerCase();
                        let show = true;
                        if (f === 'bullish') show = (label === 'bullish');
                        else if (f === 'bearish') show = (label === 'bearish');
                        else if (f === 'neutral') show = (label === 'neutral');

                        card.classList.toggle('d-none', !show);
                    });
                });
            });
        })();
    </script>

    <script>
        document.querySelectorAll('select[name=sort], select[name=limit]')
            .forEach(el => el.addEventListener('change', () => el.form.submit()));
    </script>
@endpush
