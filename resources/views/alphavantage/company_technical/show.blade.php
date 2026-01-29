@extends('layouts.app', ['title' => "{$symbol} • Technical Analysis"])

@section('page-title')
    {{ $symbol }} • {{ __('Technical Analysis') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Technical Analysis') }}</li>
@endsection

<style>
    .gauge-wrap {
        position: relative;
        width: 100%
    }

    .gauge-box {
        width: 100%;
        height: 190px
    }

    .apexcharts-legend,
    .apexcharts-toolbar {
        display: none !important
    }

    .apexcharts-point-annotations {
        display: none !important
    }

    :root {
        --needle-len: 78px;
        /* panjang jarum */
        --gauge-shift-y: 14px;
        /* turunkan arc + needle + knob sedikit */
    }

    /* turunkan arc (SVG Apex) */
    .gauge-box {
        transform: translateY(var(--gauge-shift-y));
    }

    /* jarum berporos di pusat chart */
    .gauge-needle {
        position: absolute;
        left: calc(50% - 1px);
        top: calc(50% - var(--needle-len) + var(--gauge-shift-y));
        width: 2px;
        height: var(--needle-len);
        background: #111;
        border-radius: 2px;
        transform-origin: 50% 100%;
        transition: transform .35s ease;
        z-index: 1;
    }

    /* knob di pusat (ikut diturunkan) */
    .gauge-knob {
        position: absolute;
        left: calc(50% - 6px);
        top: calc(50% - 6px + var(--gauge-shift-y));
        width: 12px;
        height: 12px;
        background: #111;
        border-radius: 50%;
        box-shadow: 0 0 0 3px #fff;
        z-index: 0;
    }

    /* ANGKA PERSEN DI BAWAH PUSAT */
    .gauge-value {
        position: absolute;
        left: 50%;
        top: calc(50% + 28px + var(--gauge-shift-y));
        /* geser lebih bawah/atas di sini */
        transform: translateX(-50%);
        font-weight: 700;
        font-size: 20px;
        line-height: 1;
        z-index: 1;
        /* di bawah jarum */
    }

    /* label bawah gauge tetap */
    .gauge-label {
    position: absolute;
    bottom: 8px;
    font-weight: 600;
    font-size: 0.82rem;
    width: 50%;
    padding: 0 0.5rem;
    box-sizing: border-box;
}

.gauge-label.left {
    left: 0;
    text-align: left;
    color: #c2185b;
}

.gauge-label.right {
    right: 0;
    text-align: right;
    color: #0ea5a4;
}

    .verdict-badge {
        font-weight: 600;
        font-size: .85rem
    }

    .gauge-wrap .apexcharts-datalabel-value {
        transform: translateY(26px) !important;
        pointer-events: none;
    }

    .gauge-wrap.updating {
        opacity: .65;
        transition: opacity .25s ease;
    }

    /* angka persentase sedikit pop saat selesai update (opsional) */
    .gauge-value.pop {
        animation: pop .35s ease;
    }

    @keyframes pop {
        0% {
            transform: translateX(-50%) scale(.9)
        }

        60% {
            transform: translateX(-50%) scale(1.06)
        }

        100% {
            transform: translateX(-50%) scale(1)
        }
    }
</style>



@php
    $frames = [
        '1m' => '1 Minute',
        '5m' => '5 Minutes',
        '15m' => '15 Minutes',
        '30m' => '30 Minutes',
        '60m' => '1 Hour',
        '1d' => '1 Day',
        '1w' => '1 Week',
        '1mo' => '1 Month',
    ];
    $frame = $frame ?? request('frame', '1d');
@endphp

@php
    $def = ['bearish' => 0, 'neutral' => 0, 'bullish' => 0];
    $cons = $consensus ?? ['overall' => $def, 'ta' => $def, 'ma' => $def];
@endphp



@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="col-lg-12 mt-3 company-sticky">
                <div class="co-compact">
                    <x-company.nav :symbol="$symbol" :active="'advance-tool-technical-analysis'" />
                </div>
            </div>



            {{-- Consensus Gauges --}}
            <div class="row g-3">

                {{-- Timeframe tabs --}}
                <ul class="nav nav-pills gap-2 bg-white" id="tfTabs"
                    data-endpoint="{{ route('company.technical.data', ['symbol' => $symbol]) }}">
                    @foreach ($frames as $key => $label)
                        <li class="nav-item">
                            <button class="nav-link {{ $frame === $key ? 'active' : '' }}"
                                data-frame="{{ $key }}">{{ $label }}</button>
                        </li>
                    @endforeach
                </ul>



                <div class="row g-3 mt-3">
                    @foreach ([['id' => 'overall', 'title' => 'Overall Consensus', 'counts' => $cons['overall'] ?? $def], ['id' => 'ta', 'title' => 'Technical Analysis Consensus', 'counts' => $cons['ta'] ?? $def], ['id' => 'ma', 'title' => 'Moving Average Consensus', 'counts' => $cons['ma'] ?? $def]] as $g)
                        <div class="col-md-4">
                            <div class="card p-3">
                                <h6>{{ $g['title'] }}</h6>
                                <div class="gauge-wrap">
                                    <div id="gauge-{{ $g['id'] }}" class="gauge-box"></div>


                                    <div class="gauge-value" id="value-{{ $g['id'] }}">0%</div>


                                    <div class="gauge-needle" id="needle-{{ $g['id'] }}"></div>

                                    <div class="gauge-knob"></div>
                                    <div class="gauge-label left">Strong Sell</div>
                                    <div class="gauge-label right">Strong Buy</div>
                                </div>
                                <div class="mt-2 text-center">
                                    <div class="mt-1"><span id="verdict-{{ $g['id'] }}"
                                            class="verdict-badge"></span>
                                    </div>
                                    <div class="small text-muted" id="txt-{{ $g['id'] }}">
                                        {{ $g['counts']['bearish'] ?? 0 }} Bearish •
                                        {{ $g['counts']['neutral'] ?? 0 }} Neutral •
                                        {{ $g['counts']['bullish'] ?? 0 }} Bullish
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>


            {{-- Pivot Points --}}
            <div class="card mt-4">
                <div class="card-header">Pivot Points</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm text-center align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>S3</th>
                                <th>S2</th>
                                <th>S1</th>
                                <th>Pivot</th>
                                <th>R1</th>
                                <th>R2</th>
                                <th>R3</th>
                            </tr>
                        </thead>
                        <tbody id="pivot-tbody">
                            @foreach ($pivot as $name => $pp)
                                <tr>
                                    <td>{{ ucfirst($name) }}</td>
                                    <td>{{ $pp['s3'] }}</td>
                                    <td>{{ $pp['s2'] }}</td>
                                    <td>{{ $pp['s1'] }}</td>
                                    <td class="fw-bold">{{ $pp['pivot'] }}</td>
                                    <td>{{ $pp['r1'] }}</td>
                                    <td>{{ $pp['r2'] }}</td>
                                    <td>{{ $pp['r3'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Moving Averages --}}
            <div class="row mt-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">Moving Averages</div>
                        <div class="card-body table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Period</th>
                                        <th>Simple</th>
                                        <th>Exponential</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="ma-tbody">
                                    @foreach ($movingAverages as $ma)
                                        <tr>
                                            <td>{{ $ma['period'] }}</td>
                                            <td>{{ $ma['simple'] }}</td>
                                            <td>{{ $ma['exp'] }}</td>
                                            <td><span
                                                    class="badge bg-{{ $ma['action'] == 'Buy' ? 'success' : 'danger' }}">{{ $ma['action'] }}</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Technical Indicators --}}
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">Technical Indicators</div>
                        <div class="card-body table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Value</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="indicators-tbody">
                                    @foreach ($indicators as $ind)
                                        <tr>
                                            <td>{{ $ind['name'] }}</td>
                                            <td>{{ $ind['value'] }}</td>
                                            <td>
                                                <span
                                                    class="badge 
                                            @if ($ind['action'] == 'Buy') bg-success 
                                            @elseif($ind['action'] == 'Sell') bg-danger 
                                            @elseif($ind['action'] == 'Neutral') bg-secondary 
                                            @else bg-light text-dark @endif">
                                                    {{ $ind['action'] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection





{{-- @push('script-page')
    <script>
        (function() {
            'use strict';

            // ---------- utils ----------
            const onReady = (fn) => document.readyState !== 'loading' ?
                fn() : document.addEventListener('DOMContentLoaded', fn);
            const clamp = (n, min, max) => Math.min(max, Math.max(min, n));

            const score = ({
                bearish = 0,
                neutral = 0,
                bullish = 0
            } = {}) => {
                const t = Math.max(1, bearish + neutral + bullish);
                return Math.round(((bullish) + 0.5 * neutral) / t * 100);
            };
            const verdictFromScore = (v) => {
                if (v >= 65) return ['Buy', 'text-success'];
                if (v <= 35) return ['Sell', 'text-danger'];
                return ['Neutral', 'text-secondary'];
            };
            const needleAngle = (val) => -135 + (clamp(val, 0, 100) / 100) * 270;

            const SEL = {
                box: (id) => `#gauge-${id}`,
                needle: (id) => `needle-${id}`,
                counts: (id) => `txt-${id}`,
                verdict: (id) => `verdict-${id}`,
            };
            const setText = (id, txt) => {
                const el = document.getElementById(id);
                if (el) el.textContent = txt;
            };
            const setClass = (id, cls) => {
                const el = document.getElementById(id);
                if (el) el.className = cls;
            };
            const setNeedle = (id, s) => {
                const el = document.getElementById(SEL.needle(id));
                if (el) el.style.transform = `rotate(${needleAngle(s)}deg)`;
            };

            // ---------- apex options ----------
            const makeOptions = (value) => ({
                series: [value],
                chart: {
                    type: 'radialBar',
                    height: 190,
                    sparkline: {
                        enabled: true
                    }
                },
                plotOptions: {
                    radialBar: {
                        startAngle: -135,
                        endAngle: 135,
                        hollow: {
                            size: '68%'
                        },
                        track: {
                            background: '#eef2f7'
                        },
                        dataLabels: {
                            name: {
                                show: false
                            },
                            value: {
                                show: false
                            } // <<< MATIKAN LABEL PERSEN BAWAAN APEX
                        }
                    }
                },
                /* fill & stroke tetap seperti sebelumnya */
            });

            // ---------- manager ----------
            class GaugeManager {
                constructor() {
                    this.charts = Object.create(null);
                }

                mount(id, counts) {
                    const s = score(counts || {});
                    const el = document.querySelector(SEL.box(id));
                    if (!el || typeof ApexCharts === 'undefined') return;

                    const chart = new ApexCharts(el, makeOptions(s));
                    this.charts[id] = chart;
                    chart.render();

                    this._after(id, counts || {}, s, /*exists*/ false);
                }

                update(id, counts) {
                    const chart = this.charts[id];
                    const s = score(counts || {});
                    if (chart) chart.updateSeries([s]);
                    this._after(id, counts || {}, s, /*exists*/ !!chart);
                }

                _after(id, counts, s, exists) {
                    const [label, cls] = verdictFromScore(s);
                    setClass(`verdict-${id}`, 'verdict-badge ' + cls);
                    setText(`verdict-${id}`, label);
                    setText(`txt-${id}`,
                        `${counts.bearish??0} Bearish • ${counts.neutral??0} Neutral • ${counts.bullish??0} Bullish`
                    );

                    // tampilkan angka % di bawah
                    setText(`value-${id}`, `${s}%`);

                    (exists ? requestAnimationFrame : setTimeout)(() => setNeedle(id, s), exists ? undefined : 120);
                }

                init(cons) {
                    this.mount('overall', cons?.overall);
                    this.mount('ta', cons?.ta);
                    this.mount('ma', cons?.ma);
                }

                bulkUpdate(cons) {
                    this.update('overall', cons?.overall);
                    this.update('ta', cons?.ta);
                    this.update('ma', cons?.ma);
                }
            }

            // global (dipakai oleh AJAX/tab timeframe)
            const Gauges = new GaugeManager();
            window.Gauges = Gauges;

            // ---------- optional binder: tab timeframe dengan data-endpoint ----------
            function bindTimeframeTabs() {
                const tabs = document.getElementById('tfTabs');
                if (!tabs) return;
                const endpoint = tabs.dataset.endpoint;
                if (!endpoint) return;

                tabs.addEventListener('click', async (e) => {
                    const btn = e.target.closest('.nav-link[data-frame]');
                    if (!btn) return;
                    e.preventDefault();

                    tabs.querySelectorAll('.nav-link').forEach(x => x.classList.remove('active'));
                    btn.classList.add('active');

                    try {
                        const frame = btn.dataset.frame;
                        const res = await fetch(`${endpoint}?frame=${encodeURIComponent(frame)}`, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        const data = await res.json();

                        if (data?.consensus) Gauges.bulkUpdate(data.consensus);
                        // jika kamu punya fungsi ini, akan ikut diupdate:
                        if (window.paintPivot && data.pivot) window.paintPivot(data.pivot);
                        if (window.paintMAs && data.movingAverages) window.paintMAs(data.movingAverages);
                        if (window.paintIndicators && data.indicators) window.paintIndicators(data
                            .indicators);
                    } catch (err) {
                        console.error('Timeframe fetch failed', err);
                    }
                });
            }

            // ---------- boot ----------
            onReady(function() {
                if (typeof ApexCharts === 'undefined') return;

                const fallback = {
                    overall: {
                        bearish: 0,
                        neutral: 0,
                        bullish: 0
                    },
                    ta: {
                        bearish: 0,
                        neutral: 0,
                        bullish: 0
                    },
                    ma: {
                        bearish: 0,
                        neutral: 0,
                        bullish: 0
                    }
                };
                const cons = @json($consensus ?? ($cons ?? ($cons_fallback ?? null))) || fallback;

                Gauges.init(cons); // render awal
                bindTimeframeTabs(); // no-op kalau tidak ada tabs
            });
        })();
    </script>
@endpush --}}



@push('script-page')
    <script>
        (() => {
            'use strict';

            // ---------------- utils ----------------
            const onReady = (fn) =>
                document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn);

            const clamp = (n, min, max) => Math.min(max, Math.max(min, n));

            const score = ({
                bearish = 0,
                neutral = 0,
                bullish = 0
            } = {}) => {
                const t = Math.max(1, bearish + neutral + bullish);
                return Math.round(((bullish) + 0.5 * neutral) / t * 100);
            };

            const verdictFromScore = (v) => {
                if (v >= 85) return ['Strong Buy', 'text-success']; // 85–100
                if (v >= 65) return ['Buy', 'text-success']; // 65–84
                if (v <= 15) return ['Strong Sell', 'text-danger']; // 0–15
                if (v <= 35) return ['Sell', 'text-danger']; // 16–35
                return ['Neutral', 'text-secondary']; // 36–64
            };

            const needleAngle = (val) => -135 + (clamp(val, 0, 100) / 100) * 270;

            const SEL = {
                box: id => `#gauge-${id}`,
                wrap: id => document.querySelector(`#gauge-${id}`)?.closest('.gauge-wrap'),
                needle: id => `needle-${id}`,
                counts: id => `txt-${id}`,
                verdict: id => `verdict-${id}`,
                value: id => `value-${id}`,
            };

            const setText = (id, txt) => {
                const el = document.getElementById(id);
                if (el) el.textContent = txt;
            };
            const setClass = (id, cls) => {
                const el = document.getElementById(id);
                if (el) el.className = cls;
            };
            const setNeedle = (id, s) => {
                const el = document.getElementById(SEL.needle(id));
                if (el) el.style.transform = `rotate(${needleAngle(s)}deg)`;
            };

            // small tween for numbers (easeOutQuad)
            function animateNumber(elId, from, to, dur = 550) {
                const el = document.getElementById(elId);
                if (!el) return;
                const start = performance.now();
                const delta = to - from;

                function step(now) {
                    const t = Math.min(1, (now - start) / dur);
                    const eased = t * (2 - t);
                    const val = Math.round(from + delta * eased);
                    el.textContent = `${val}%`;
                    if (t < 1) requestAnimationFrame(step);
                    else {
                        el.classList.remove('pop');
                        void el.offsetWidth;
                        el.classList.add('pop');
                    } // pop
                }
                requestAnimationFrame(step);
            }

            // --------------- apex options ---------------
            const makeOptions = (value) => ({
                series: [value],
                chart: {
                    type: 'radialBar',
                    height: 190,
                    sparkline: {
                        enabled: true
                    },
                    animations: {
                        enabled: true,
                        speed: 700,
                        dynamicAnimation: {
                            enabled: true,
                            speed: 450
                        }
                    }
                },
                plotOptions: {
                    radialBar: {
                        startAngle: -135,
                        endAngle: 135,
                        hollow: {
                            size: '68%'
                        },
                        track: {
                            background: '#eef2f7'
                        },
                        dataLabels: {
                            name: {
                                show: false
                            },
                            value: {
                                show: false
                            } // kita render sendiri di .gauge-value
                        }
                    }
                },
                fill: {
                    type: 'gradient',
                    gradient: {
                        shade: 'light',
                        type: 'horizontal',
                        stops: [0, 40, 65, 100],
                        colorStops: [{
                                offset: 0,
                                color: '#92278f'
                            },
                            {
                                offset: 40,
                                color: '#7b61c8'
                            },
                            {
                                offset: 65,
                                color: '#4db6c6'
                            },
                            {
                                offset: 100,
                                color: '#14b8a6'
                            }
                        ]
                    }
                },
                stroke: {
                    lineCap: 'round'
                }
            });

            // --------------- manager ---------------
            class GaugeManager {
                constructor() {
                    this.charts = Object.create(null);
                    this.scores = Object.create(null); // simpan score terakhir untuk animasi angka
                }

                mount(id, counts) {
                    const s = score(counts || {});
                    const el = document.querySelector(SEL.box(id));
                    if (!el || typeof ApexCharts === 'undefined') return;

                    const chart = new ApexCharts(el, makeOptions(s));
                    this.charts[id] = chart;
                    this.scores[id] = s;
                    chart.render();

                    this._after(id, counts || {}, s, false);
                    // tampilkan angka awal
                    setText(SEL.value(id), `${s}%`);
                    // jarum masuk sedikit terlambat agar halus
                    setTimeout(() => setNeedle(id, s), 120);
                }

                update(id, counts) {
                    const chart = this.charts[id];
                    const s = score(counts || {});

                    this.scores[id] = s;

                    const wrap = SEL.wrap(id);
                    wrap?.classList.add('updating');

                    if (chart) chart.updateSeries([s]); // arc tetap animasi Apex
                    setNeedle(id, s); // jarum tetap halus via CSS transition

                    // >>> angka persen TANPA animasi:
                    setText(SEL.value(id), `${s}%`);

                    this._after(id, counts || {}, s, !!chart);
                    setTimeout(() => wrap?.classList.remove('updating'), 500);
                }

                _after(id, counts, s, exists) {
                    const [label, cls] = verdictFromScore(s);
                    setClass(SEL.verdict(id), 'verdict-badge ' + cls);
                    setText(SEL.verdict(id), label);
                    setText(SEL.counts(id),
                        `${counts.bearish ?? 0} Bearish • ${counts.neutral ?? 0} Neutral • ${counts.bullish ?? 0} Bullish`
                    );
                }

                init(cons) {
                    this.mount('overall', cons?.overall);
                    this.mount('ta', cons?.ta);
                    this.mount('ma', cons?.ma);
                }

                bulkUpdate(cons) {
                    this.update('overall', cons?.overall);
                    this.update('ta', cons?.ta);
                    this.update('ma', cons?.ma);
                }
            }

            // global
            const Gauges = new GaugeManager();
            window.Gauges = Gauges;

            // --------------- timeframe binder ---------------
            function bindTimeframeTabs() {
                const tabs = document.getElementById('tfTabs');
                if (!tabs) return;
                const endpoint = tabs.dataset.endpoint;
                if (!endpoint) return;

                tabs.addEventListener('click', async (e) => {
                    const btn = e.target.closest('.nav-link[data-frame]');
                    if (!btn) return;
                    e.preventDefault();

                    tabs.querySelectorAll('.nav-link').forEach(x => x.classList.remove('active'));
                    btn.classList.add('active');

                    // set semua gauge ke state loading halus
                    document.querySelectorAll('.gauge-wrap').forEach(w => w.classList.add('updating'));

                    try {
                        const frame = btn.dataset.frame;
                        const res = await fetch(`${endpoint}?frame=${encodeURIComponent(frame)}`, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        const data = await res.json();

                        if (data?.consensus) Gauges.bulkUpdate(data.consensus);
                        if (window.paintPivot && data.pivot) window.paintPivot(data.pivot);
                        if (window.paintMAs && data.movingAverages) window.paintMAs(data.movingAverages);
                        if (window.paintIndicators && data.indicators) window.paintIndicators(data
                            .indicators);
                    } catch (err) {
                        console.error('Timeframe fetch failed', err);
                    } finally {
                        setTimeout(() =>
                            document.querySelectorAll('.gauge-wrap').forEach(w => w.classList.remove(
                                'updating')), 550);
                    }
                });
            }

            // --------------- boot ---------------
            onReady(() => {
                if (typeof ApexCharts === 'undefined') return;
                const fallback = {
                    overall: {
                        bearish: 0,
                        neutral: 0,
                        bullish: 0
                    },
                    ta: {
                        bearish: 0,
                        neutral: 0,
                        bullish: 0
                    },
                    ma: {
                        bearish: 0,
                        neutral: 0,
                        bullish: 0
                    }
                };
                const cons = @json($consensus ?? ($cons ?? ($cons_fallback ?? null))) || fallback;

                Gauges.init(cons);
                bindTimeframeTabs();
            });
        })();
    </script>
@endpush
