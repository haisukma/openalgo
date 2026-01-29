{{-- resources/views/earnings/index.blade.php --}}
@extends('layouts.app')

@section('page-title')
    {{ __('Earnings Calendar') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('Earnings Calendar') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">

            <div class="card">
                <div class="card-header">
                    <div class="container">
                        <h2 class="fw-semibold mb-1">Earnings Calendar
                            <span class="text-muted">— {{ $headerDate ?? now()->format('M j, Y') }}</span>
                        </h2>

                        {{-- Controls: Horizons & Window --}}
                        @php
                            // fallback kalau controller lupa kirim
                            $horizon = $horizon ?? request('horizon', '3month');
                            $days = isset($days) ? (int) $days : (int) request('days', 14);

                            $hOptions = ['3month' => '3mo', '6month' => '6mo', '12month' => '12mo'];
                            $wOptions = [7, 14, 30];

                            // pertahankan query lain, tapi reset page saat ganti filter
                            $q = request()->query();
                            unset($q['page']);
                        @endphp


                        <div class="d-flex flex-wrap align-items-center gap-2 small text-muted mb-2 mt-2">
                            <div>
                                <span class="me-1">Horizons:</span>
                                @foreach ($hOptions as $hVal => $hLabel)
                                    @php $active = ($horizon === $hVal); @endphp
                                    <a class="text-decoration-none {{ $active ? 'fw-semibold text-primary' : 'link-secondary' }}"
                                        href="{{ route('earnings.calendar', array_merge($q, ['horizon' => $hVal])) }}">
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
                                    <a class="text-decoration-none {{ $activeW ? 'fw-semibold text-primary' : 'link-secondary' }}"
                                        href="{{ route('earnings.calendar', array_merge($q, ['days' => $w])) }}">
                                        {{ $w }}
                                    </a>
                                    @if (!$loop->last)
                                        <span class="mx-1">·</span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                    {{-- Date chips --}}
                    <div class="d-flex align-items-stretch gap-3 overflow-auto pb-2 mb-3 mt-3">
                        @forelse($dateGroups as $date => $items)
                            @php
                                $active = $selectedDate === $date;
                                $dt = \Carbon\Carbon::createFromFormat('Y-m-d', $date);
                            @endphp
                            <a href="{{ route('earnings.calendar', ['horizon' => $horizon, 'days' => $days, 'date' => $date]) }}"
                                class="text-decoration-none text-reset">
                                <div class="card shadow-sm {{ $active ? 'border-primary' : 'border-0' }}"
                                    style="min-width: 240px;">
                                    <div class="card-body py-3">
                                        <div class="fw-bold">{{ $dt ? $dt->format('M j') : $date }}</div>
                                        <div class="text-muted small">{{ $dt ? $dt->format('l') : '' }}</div>
                                        <div class="mt-2">
                                            @php
                                                $tickersPreview = collect($items)
                                                    ->pluck('symbol')
                                                    ->take(2)
                                                    ->implode(', ');
                                                $more = max(0, count($items) - 2);
                                            @endphp
                                            <span class="text-primary fw-semibold">{{ $tickersPreview }}</span>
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







                    {{-- Info tanggal terpilih --}}
                    <div class="small text-muted mb-2">
                        Showing earnings announcements on
                        <span
                            class="fw-semibold">{{ $selectedDate ? \Carbon\Carbon::parse($selectedDate)->format('M d, Y') : '—' }}</span>
                    </div>



                    {{-- Controls (dummy UI dulu) --}}
                    <div class="d-flex gap-3 mb-2">
                        <div class="btn-group" role="group">
                            <input type="radio" class="btn-check" name="sessionRadios" id="beforeOpen" autocomplete="off"
                                checked>
                            <label class="btn btn-outline-secondary btn-sm" for="beforeOpen">Before Open</label>

                            <input type="radio" class="btn-check" name="sessionRadios" id="afterClose" autocomplete="off">
                            <label class="btn btn-outline-secondary btn-sm" for="afterClose">After Close</label>
                        </div>

                        {{-- <div class="ms-auto d-flex align-items-center gap-2">
                                <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-plus-square"></i> Add
                                    Columns</button>
                                <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-flag"></i></button>
                                <button class="btn btn-outline-success btn-sm"><i
                                        class="bi bi-file-earmark-spreadsheet"></i></button>
                                <div class="small text-muted">1 - {{ count($rows) }} of {{ count($rows) }}</div>
                            </div> --}}
                    </div>
                </div>

            </div>

            {{-- Table --}}
            <div class="card-body pt-0">
                <div class="dt-responsive table-responsive bg-white rounded-3 border">
                    <table class="table table-hover advance-datatable align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Company</th>
                                <th>Market Cap</th>
                                <th>EPS (Forecast)</th>
                                <th>EPS (Actual)</th>
                                <th>Revenue (Forecast)</th>
                                <th>Revenue (Actual)</th>
                                <th>Time</th>
                                <th>Analyst Consensus</th>
                                <th>Smart Score</th>
                                <th>Follow</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $r)
                                <tr>
                                    <td class="fw-semibold">
                                        <a href="#" class="link-primary text-decoration-none">{{ $r['symbol'] }}</a>
                                    </td>
                                    <td>{{ $r['name'] ?? '—' }}</td>
                                    <td>
                                        @if (!empty($r['market_cap']))
                                            {{ format_marketcap($r['market_cap']) }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ isset($r['estimate']) && $r['estimate'] !== '' ? number_format((float) $r['estimate'], 2) : '—' }}
                                    </td>
                                    <td>—</td>
                                    <td>—</td>
                                    <td>—</td>
                                    <td>{{ $r['time'] ?: '—' }}</td>
                                    <td><span
                                            class="badge text-bg-info-subtle text-info-emphasis border border-info-subtle">Moderate
                                            Buy</span></td>
                                    <td><span class="badge rounded-pill text-bg-warning">7</span></td>
                                    <td><button class="btn btn-outline-primary btn-sm"><i class="bi bi-plus"></i></button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center text-muted py-4">No data</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>


        </div>

    </div>
    </div>
@endsection
