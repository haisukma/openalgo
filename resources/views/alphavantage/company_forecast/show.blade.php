@extends('layouts.app', ['title' => "{$symbol} • Forecast"])

@section('page-title')
    @php $sym = strtoupper($symbol ?? (request()->route('symbol') ?? '')); @endphp
    {{ $sym ? $sym . ' • ' : '' }} {{ __('Analyst Forecast') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Forecast') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="col-lg-12 mt-3 company-sticky" id="companySticky">
                <div class="co-compact">
                    <x-company.nav :symbol="$symbol" :active="'advance-tool-analyst-forecasts'" />
                </div>
            </div>

            <div class="row g-3 mt-2">

                {{-- ===== Left: Analyst Ratings (TipRanks-like) ===== --}}
                <div class="col-12 col-lg-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h6 class="mb-2">{{ $symbol }} Analyst Ratings</h6>

                            @php
                                $buy = (int) ($buyTotal ?? 0);
                                $hold = (int) ($ratings['hold'] ?? 0);
                                $sell = (int) ($sellTotal ?? 0);
                                $tot = max(0, (int) ($totalRatings ?? $buy + $hold + $sell));

                                $buyShare = $tot ? $buy / $tot : 0;
                                $sellShare = $tot ? $sell / $tot : 0;

                                $verdict = 'Hold';
                                if ($buyShare >= 0.7 && $sellShare <= 0.1) {
                                    $verdict = 'Strong Buy';
                                } elseif ($buyShare >= 0.55) {
                                    $verdict = 'Moderate Buy';
                                } elseif ($sellShare >= 0.7) {
                                    $verdict = 'Strong Sell';
                                } elseif ($sellShare >= 0.55) {
                                    $verdict = 'Sell';
                                }

                                $subtxt = "{$buy} Buy • {$hold} Hold • {$sell} Sell";
                            @endphp

                            <div class="text-center">
                                <div id="ratingsDonut" class="mb-2"></div>
                                <div class="h5 mb-0">{{ $verdict }}</div>
                                <div class="display-6 fw-bold my-1">{{ $tot }}</div>
                                <div class="text-muted small">Ratings</div>
                                <div class="small mt-2">{{ $subtxt }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ===== Right: 12-Month Forecast summary ===== --}}
                <div class="col-12 col-lg-8">
                    <div class="card h-100">
                        <div class="card-body">
                            <h6 class="mb-2">{{ $symbol }} Stock 12 Month Forecast</h6>

                            <div class="d-flex align-items-baseline gap-3 flex-wrap">
                                <div class="display-5 fw-bold mb-0">
                                    ${{ $target ? number_format($target, 2) : '—' }}
                                </div>
                                @if ($latest && $target)
                                    <div class="fs-6 {{ ($upside ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $upside >= 0 ? '▲' : '▼' }}
                                        {{ $upside >= 0 ? '+' : '' }}{{ number_format($upside, 2) }}%
                                        {{ $upside >= 0 ? 'Upside' : 'Downside' }}
                                    </div>
                                @endif
                            </div>

                            <p class="small text-muted mt-2 mb-3">
                                Based on Alpha Vantage analyst data. Average price target represents
                                {{ $latest && $target ? ($upside >= 0 ? '+' : '') . number_format($upside, 2) . '%' : '—' }}
                                change from the last price of {{ $latest ? '$' . number_format($latest, 2) : '—' }}.
                            </p>

                            <div id="chart-forecast" style="height:260px"></div>

                            <div class="row text-center mt-2">
                                <div class="col-4">
                                    <div class="text-muted small">Highest Price Target</div>
                                    <div class="fw-semibold text-primary">
                                        {{ $high52 ? '$' . number_format($high52, 2) : '—' }}
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="text-muted small">Average Price Target</div>
                                    <div class="fw-semibold">
                                        {{ $target ? '$' . number_format($target, 2) : '—' }}
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="text-muted small">Lowest Price Target</div>
                                    <div class="fw-semibold text-danger">
                                        {{ $low52 ? '$' . number_format($low52, 2) : '—' }}
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                {{-- ===== EPS Actual vs Estimate ===== --}}
                <div class="col-12">
                    <div class="card">
                        <div class="card-header py-2"><strong>Earnings (Actual vs Estimate)</strong></div>
                        <div class="card-body">
                            <div id="chart-eps" style="height:280px"></div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection

@push('script-page')
    <script>
        /* ---------- Donut: Analyst Ratings (total di tengah) ---------- */
        const buy = {{ (int) ($buyTotal ?? 0) }};
        const hold = {{ (int) ($ratings['hold'] ?? 0) }};
        const sell = {{ (int) ($sellTotal ?? 0) }};
        const totalRatings = buy + hold + sell;

        new ApexCharts(document.querySelector("#ratingsDonut"), {
            chart: {
                type: 'donut',
                height: 220,
                toolbar: {
                    show: false
                }
            },
            series: [buy, hold, sell],
            labels: ['Buy', 'Hold', 'Sell'],
            colors: ['#14b8a6', '#8b8f98', '#b91c1c'],
            legend: {
                position: 'bottom'
            },
            stroke: {
                width: 0
            },
            dataLabels: {
                enabled: true,
                formatter: v => v.toFixed(1) + '%'
            },
            plotOptions: {
                pie: {
                    donut: {
                        size: '78%',
                        labels: {
                            show: true,
                            value: {
                                show: true,
                                fontSize: '36px',
                                fontWeight: 700,
                                offsetY: -4,
                                formatter: () => String(totalRatings) // selalu total
                            },
                            name: {
                                show: true,
                                offsetY: 18,
                                formatter: () => 'Ratings',
                                fontSize: '12px',
                                color: '#6B7280'
                            },
                            total: {
                                show: false
                            }
                        }
                    }
                }
            }
        }).render();





        /* ---------- Forecast Chart (Past 12M + 12M Forecast ala TipRanks) ---------- */
        const seriesDaily = @json(array_map(fn($r) => [(string) $r['date'], (float) $r['close']], $series));
        const targetAvg = {{ $target ?: 'null' }};
        const highTarget = {{ $high52 ?: 'null' }};
        const lowTarget = {{ $low52 ?: 'null' }};
        const lastPrice = {{ $latest ?: 'null' }};

        // util
        const addMonths = (iso, m) => {
            const d = new Date(iso);
            d.setMonth(d.getMonth() + m);
            return d.toISOString().slice(0, 10);
        };
        const todayISO = new Date().toISOString().slice(0, 10);

        // fallback: jika seri kosong, buat 2 titik flat berdasar lastPrice (biar tidak blank)
        const pastSeries = seriesDaily.length ?
            seriesDaily :
            (Number.isFinite(Number(lastPrice)) ? [
                [addMonths(todayISO, -12), Number(lastPrice)],
                [todayISO, Number(lastPrice)]
            ] : []);

        // ---- skala Y rapi (tanpa $0/$1) ----
        const allVals = [
            ...pastSeries.map(d => Number(d[1])),
            Number(targetAvg), Number(highTarget), Number(lowTarget)
        ].filter(v => Number.isFinite(v));

        let yMin, yMax;
        if (allVals.length) {
            const vmin = Math.min(...allVals);
            const vmax = Math.max(...allVals);
            const pad = Math.max(1, (vmax - vmin) * 0.10); // padding 10%, min 1

            // pilih step 'cantik' (5/10/20/25) berdasarkan rentang
            const range = (vmax + pad) - (vmin - pad);
            const niceStep = range > 200 ? 25 : range > 120 ? 20 : range > 60 ? 10 : 5;

            yMin = Math.floor((vmin - pad) / niceStep) * niceStep;
            yMax = Math.ceil((vmax + pad) / niceStep) * niceStep;
        } // kalau tidak ada data, biarkan undefined (auto)

        // titik terakhir & +12 bulan
        const last = pastSeries.length ? pastSeries[pastSeries.length - 1] : null;
        const futureX = last ? addMonths(last[0], 12) : null;

        // garis proyeksi (dashed)
        const forecastLines = [];
        if (last && futureX && Number.isFinite(Number(highTarget))) {
            forecastLines.push({
                name: 'High',
                type: 'line',
                data: [{
                    x: last[0],
                    y: Number(last[1])
                }, {
                    x: futureX,
                    y: Number(highTarget)
                }],
                dashArray: 6,
                color: '#06b6d4'
            });
        }
        if (last && futureX && Number.isFinite(Number(targetAvg))) {
            forecastLines.push({
                name: 'Average',
                type: 'line',
                data: [{
                    x: last[0],
                    y: Number(last[1])
                }, {
                    x: futureX,
                    y: Number(targetAvg)
                }],
                dashArray: 6,
                color: '#6b7280'
            });
        }
        if (last && futureX && Number.isFinite(Number(lowTarget))) {
            forecastLines.push({
                name: 'Low',
                type: 'line',
                data: [{
                    x: last[0],
                    y: Number(last[1])
                }, {
                    x: futureX,
                    y: Number(lowTarget)
                }],
                dashArray: 6,
                color: '#ef4444'
            });
        }

        // anotasi: “Now” + shading area forecast + callout kanan
        const annotations = {
            xaxis: [],
            points: []
        };
        if (last) {
            const xNow = new Date(last[0]).getTime();
            annotations.xaxis.push({
                x: xNow,
                borderColor: '#9ca3af',
                label: {
                    text: 'Now',
                    style: {
                        background: '#9ca3af',
                        color: '#fff'
                    }
                }
            });
            if (futureX) {
                annotations.xaxis.push({
                    x: xNow,
                    x2: new Date(futureX).getTime(),
                    fillColor: 'rgba(148,163,184,0.12)',
                    opacity: 0.3
                });
            }
        }
        const addCallout = (label, val, colorBg, colorText, border) => {
            if (!futureX || !Number.isFinite(Number(val))) return;
            annotations.points.push({
                x: new Date(futureX).getTime(),
                y: Number(val),
                marker: {
                    size: 0
                },
                label: {
                    text: `${label}\n$${Number(val).toFixed(2)}`,
                    borderColor: border,
                    offsetX: 18,
                    offsetY: -6,
                    style: {
                        background: colorBg,
                        color: colorText,
                        fontSize: '11px',
                        padding: {
                            left: 8,
                            right: 8,
                            top: 6,
                            bottom: 6
                        }
                    }
                }
            });
        };
        addCallout('High', highTarget, '#e0f2fe', '#0e7490', '#06b6d4');
        addCallout('Average', targetAvg, '#e5e7eb', '#374151', '#6b7280');
        addCallout('Low', lowTarget, '#fee2e2', '#991b1b', '#ef4444');

        // render
        new ApexCharts(document.querySelector("#chart-forecast"), {
            chart: {
                type: 'line',
                height: 260,
                toolbar: {
                    show: false
                }
            },
            stroke: {
                curve: 'smooth',
                width: [2, 2, 2, 2]
            },
            dataLabels: {
                enabled: false
            },
            series: [{
                    name: 'Past 12 Months',
                    data: pastSeries.map(d => ({
                        x: d[0],
                        y: Number(d[1])
                    })),
                    color: '#14b8a6'
                },
                ...forecastLines
            ],
            markers: {
                size: 3,
                strokeWidth: 0,
                hover: {
                    size: 4
                }
            }, // marker hanya terasa di garis utama
            xaxis: {
                type: 'datetime',
                labels: {
                    datetimeUTC: false
                }
            },
            yaxis: {
                min: yMin,
                max: yMax,
                tickAmount: 6,
                forceNiceScale: true,
                labels: {
                    formatter: v => '$' + Number(v).toFixed(0)
                }
            },
            grid: {
                strokeDashArray: 4
            },
            legend: {
                position: 'top'
            },
            tooltip: {
                shared: true,
                y: {
                    formatter: v => '$' + (v != null ? Number(v).toFixed(2) : '-')
                }
            },
            annotations,
            title: {
                text: 'Past 12 Months     12 Month Forecast',
                align: 'center',
                style: {
                    fontSize: '12px',
                    fontWeight: 600,
                    color: '#475569'
                }
            }
        }).render();


        /* ---------- EPS Actual vs Estimate ---------- */
        const eps = @json($eps ?? []);
        
        if (eps.length > 0) {
            const categories = eps.map(e => {
                const d = new Date(e.q);
                return `Q${Math.ceil((d.getMonth() + 1) / 3)} ${d.getFullYear()}`;
            });
            const actual = eps.map(e => e.actual);
            const estimate = eps.map(e => e.estimate);
        
            new ApexCharts(document.querySelector("#chart-eps"), {
                chart: {
                    type: 'bar',
                    height: 280,
                    stacked: false,
                    toolbar: { show: false }
                },
                series: [
                    { name: 'Actual EPS', data: actual },
                    { name: 'Estimate EPS', data: estimate }
                ],
                xaxis: {
                    categories,
                    labels: { rotate: -45 }
                },
                yaxis: {
                    title: { text: 'EPS ($)' },
                    labels: { formatter: v => '$' + v.toFixed(2) }
                },
                plotOptions: {
                    bar: {
                        horizontal: false,
                        columnWidth: '40%',
                        endingShape: 'rounded'
                    }
                },
                dataLabels: { enabled: false },
                colors: ['#14b8a6', '#f87171'],
                legend: { position: 'top' },
                tooltip: {
                    y: {
                        formatter: v => '$' + (v ?? 0).toFixed(2)
                    }
                },
                grid: { strokeDashArray: 4 }
            }).render();
        } else {
            document.querySelector("#chart-eps").innerHTML =
                '<div class="text-muted text-center mt-5">No EPS data available</div>';
        }
            </script>
@endpush
