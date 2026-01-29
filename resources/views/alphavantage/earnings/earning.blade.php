{{-- resources/views/earnings/index.blade.php --}}
@extends('layouts.app')

@section('page-title')
    {{ __('Earnings Calendar') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
    </li>
    <li class="breadcrumb-item" aria-current="page">
        {{ __('Earnings Calendar') }}
    </li>
@endsection

@section('content')
<div class="row">
    <div class="col-sm-12">

        {{-- ================= CARD WRAPPER ================= --}}
        <div class="card">

            {{-- ================= HEADER ================= --}}
            <div class="card-header position-relative" style="z-index:1">
                <div class="container">

                    <h2 class="fw-semibold mb-1">
                        Earnings Calendar
                        <span class="text-muted">
                            — {{ $headerDate ?? now()->format('M j, Y') }}
                        </span>
                    </h2>

                    @php
                        $horizon = $horizon ?? request('horizon', '3month');
                        $days    = isset($days) ? (int) $days : (int) request('days', 14);

                        $hOptions = ['3month' => '3mo', '6month' => '6mo', '12month' => '12mo'];
                        $wOptions = [7, 14, 30];

                        $q = request()->query();
                        unset($q['page']);
                    @endphp

                    {{-- Filters --}}
                    <div class="d-flex flex-wrap align-items-center gap-2 small text-muted my-2">
                        <div>
                            <span class="me-1">Horizons:</span>
                            @foreach ($hOptions as $hVal => $hLabel)
                                @php $active = ($horizon === $hVal); @endphp
                                <a
                                    href="{{ route('earnings.calendar.lokal', array_merge($q, ['horizon' => $hVal])) }}"
                                    class="text-decoration-none {{ $active ? 'fw-semibold text-primary' : 'link-secondary' }}"
                                >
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
                                <a
                                    href="{{ route('earnings.calendar.lokal', array_merge($q, ['days' => $w])) }}"
                                    class="text-decoration-none {{ $activeW ? 'fw-semibold text-primary' : 'link-secondary' }}"
                                >
                                    {{ $w }}
                                </a>
                                @if (!$loop->last)
                                    <span class="mx-1">·</span>
                                @endif
                            @endforeach
                        </div>
                    </div>

                </div>

                {{-- ================= DATE CARDS ================= --}}
                <div class="position-relative mt-3">

                    <div
                        id="earnings-cards"
                        class="d-flex flex-nowrap gap-3 overflow-auto pb-2"
                    >
                        @forelse($dateGroups as $date => $items)
                            @php
                                $active = $selectedDate === $date;
                                $dt = \Carbon\Carbon::createFromFormat('Y-m-d', $date);
                                $tickersPreview = collect($items)->pluck('symbol')->take(2)->implode(', ');
                                $more = max(0, count($items) - 2);
                            @endphp

                            <a
                                href="{{ route('earnings.calendar.lokal', [
                                    'horizon' => $horizon,
                                    'days'    => $days,
                                    'date'    => $date
                                ]) }}"
                                class="text-decoration-none text-reset"
                            >
                                <div
                                    class="card shadow-sm {{ $active ? 'border-primary' : 'border-0' }}"
                                    style="min-width:240px"
                                >
                                    <div class="card-body py-3">
                                        <div class="fw-bold">{{ $dt->format('M j') }}</div>
                                        <div class="text-muted small">{{ $dt->format('l') }}</div>
                                        <div class="mt-2">
                                            <span class="text-primary fw-semibold">
                                                {{ $tickersPreview }}
                                            </span>
                                            @if ($more > 0)
                                                <span class="text-muted">+{{ $more }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="text-muted">No Events</div>
                        @endforelse
                    </div>

                    {{-- Arrows --}}
                    <button
                        type="button"
                        onclick="scrollCards(-1)"
                        class="rounded shadow-sm d-flex align-items-center justify-content-center"
                        style="position:absolute;top:50%;left:-20px;transform:translateY(-50%);
                               width:48px;height:48px;background:rgba(255,255,255,.7);border:none;z-index:2"
                    >
                        <i data-feather="arrow-left"></i>
                    </button>

                    <button
                        type="button"
                        onclick="scrollCards(1)"
                        class="rounded shadow-sm d-flex align-items-center justify-content-center"
                        style="position:absolute;top:50%;right:-20px;transform:translateY(-50%);
                               width:48px;height:48px;background:rgba(255,255,255,.7);border:none;z-index:2"
                    >
                        <i data-feather="arrow-right"></i>
                    </button>

                </div>

                <div class="small text-muted mt-2">
                    Showing earnings announcements on
                    <span class="fw-semibold">
                        {{ $selectedDate ? \Carbon\Carbon::parse($selectedDate)->format('M d, Y') : '—' }}
                    </span>
                </div>
            </div>

            {{-- ================= BODY / TABLE ================= --}}
            <div class="card-body pt-0 position-relative" style="z-index:2">

                <div class="table-responsive bg-white rounded-3 border">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Ticker</th>
                                <th>Company</th>
                                <th>Market Cap</th>
                                <th>EPS (Forecast)</th>
                                <th>EPS (Actual)</th>
                                <th>Revenue (Forecast)</th>
                                <th>Revenue (Actual)</th>
                                <th>Time</th>
                                <th>Analyst Consensus</th>
                                <th>Smart Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $r)
                                <tr>
                                    <td class="fw-semibold">
                                    @if ($r['has_overview'])
                                            <a href="{{ route('companyoverview.show', ['symbol' => $r['symbol']]) }}">
                                                {{ $r['symbol'] }}
                                            </a>
                                        @else
                                            <span class="text-muted">{{ $r['symbol'] }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $r['name'] ?? '—' }}</td>
                                    <td>{{ !empty($r['market_capitalization']) ? format_marketcap($r['market_capitalization']) : '—' }}</td>
                                    <td>{{ isset($r['estimate']) ? number_format((float)$r['estimate'],2) : '—' }}</td>
                                    <td>—</td>
                                    <td>—</td>
                                    <td>—</td>
                                    <td>{{ $r['time'] ?: '—' }}</td>
                                    <td>{{ $r['analyst_consensus'] ?? '—' }}</td>
                                    <td>{{ $r['smart_score'] ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center text-muted py-4">
                                        No data
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>

        </div>
        {{-- ================= END CARD ================= --}}

    </div>
</div>
@endsection

@push('scripts')
<script>
    function scrollCards(direction) {
        const container = document.getElementById('earnings-cards');
        const cardWidth = container.querySelector('.card')?.offsetWidth || 250;
        container.scrollBy({ left: direction * cardWidth, behavior: 'smooth' });
    }
</script>
@endpush
