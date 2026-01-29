@extends('layouts.app')

@section('page-title')
    <h2>{{ __('Dashboard') }}</h2>
@endsection

@section('breadcrumb')
    <!-- <li class="breadcrumb-item" aria-current="page">{{ __('Dashboard') }}</li> -->
@endsection

@php
    $settings = settings();
    // ✅ AMBIL DATA SYMBOL DARI DATABASE
    try {
        $existingTickers = \App\Models\MdSymbol::pluck('symbol')->toArray();
    } catch (Exception $e) {
        // Fallback jika ada error
        $existingTickers = ["AAPL", "MSFT", "GOOGL", "AMZN", "TSLA", "META", "NVDA", "NFLX", "INTC", "PEP", "KO", "JNJ", "V", "DIS", "ADBE"];
    }
@endphp

@push('script-page')
<!-- ✅ LOAD CHART DATALABELS PLUGIN -->
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {

    const apiKey = "F8A2XKW6MPZ3239Z";
    const placeholderBase64 = "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAoMBgkPbkDsAAAAASUVORK5CYII=";
    
    // ✅ AMBIL DATA SYMBOL DARI LARAVEL BLADE
    const existingTickers = @json($existingTickers ?? []);

    // ✅ CEK APAKAH CHARTDATALABELS SUDAH TERLOAD
    console.log('ChartDataLabels available:', typeof ChartDataLabels !== 'undefined');

    // global loading modal (if exists)
    const loadingModalEl = document.getElementById("loadingModal");
    const loadingModal = loadingModalEl ? new bootstrap.Modal(loadingModalEl, {backdrop:'static', keyboard:false}) : null;

    document.querySelectorAll("a").forEach(link => {
        link.addEventListener("click", function() {
            const href = this.getAttribute("href");
            if (!href || href === "#" || href === "#!" ||
                this.hasAttribute("data-bs-toggle") ||
                this.target === "_blank" ||
                (this.closest(".pc-hasmenu") && !this.closest(".pc-submenu"))
            ) return;
            if (loadingModal) loadingModal.show();
        });
    });
    window.addEventListener("beforeunload", () => { if (loadingModal) loadingModal.show(); });
    window.addEventListener("pageshow", () => { if (loadingModal) loadingModal.hide(); });


    // render sparkline via ApexCharts
    function renderSparkline(elementId, prices) {
        if (!Array.isArray(prices) || prices.length === 0) {
            // clear element if exists
            const el0 = document.querySelector(`#${elementId}`);
            if (el0) el0.innerHTML = '<div class="text-muted small">No data</div>';
            return;
        }

        const el = document.querySelector(`#${elementId}`);
        if (!el) return;

        // destroy existing chart if any
        if (el.__apex_chart) {
            try { el.__apex_chart.destroy(); } catch(e) {}
            el.__apex_chart = null;
            el.innerHTML = "";
        }

        // decide color by trend (last vs first)
        const isUp = prices[prices.length - 1] >= prices[0];
        const lineColor = isUp ? "#00b894" : "#ff4757";
        const gradientFrom = isUp ? "rgba(0,184,148,0.35)" : "rgba(255,71,87,0.35)";

        const lastIndex = prices.length - 1;

        const options = {
            chart: {
                type: 'area',
                height: 64,
                sparkline: { enabled: false },
                animations: { enabled: false }
            },
            series: [{ name: 'Price', data: prices }],
            stroke: { curve: 'smooth', width: 2.2 },
            markers: {
                size: 0,
                discrete: [{
                    seriesIndex: 0,
                    dataPointIndex: lastIndex,
                    fillColor: lineColor,
                    strokeColor: "#ffffff",
                    size: 5
                }]
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    inverseColors: false,
                    opacityFrom: 0.35,
                    opacityTo: 0.0,
                    colorStops: [{ offset: 0, color: gradientFrom }, { offset: 100, color: "rgba(255,255,255,0)" }]
                }
            },
            tooltip: {
                enabled: true,
                theme: 'dark',
                x: { show: false },
                y: {
                    formatter: function(val) { return (typeof val === 'number') ? val.toFixed(2) : val; }
                }
            },
            xaxis: { labels: { show: false }, axisBorder: { show: false }, axisTicks: { show: false } },
            yaxis: { labels: { show: false } },
            grid: { show: false, padding: { left: 0, right: 0, top: 0, bottom: 0 } },
            colors: [lineColor]
        };

        const chart = new ApexCharts(el, options);
        chart.render();
        el.__apex_chart = chart;
    }


    // load indices + render sparklines
    async function loadIndices() {
        try {
            const res = await fetch("/indices", { cache: "no-store" });

            if (!res.ok) {
                console.error("Indices fetch failed:", res.status, res.statusText);
                return;
            }

            const ct = res.headers.get("content-type") || "";
            if (!ct.includes("application/json")) {
                const txt = await res.text();
                console.error("Indices: expected JSON but got:", txt.slice(0,200));
                return;
            }

            const data = await res.json();

            data.forEach(idx => {
                const rawSym = (idx.symbol || idx.label || "").toString();
                const cleanSymbol = rawSym.replace(/[:^]/g,'').toUpperCase();
                const card = document.getElementById(`box-${cleanSymbol}`);
                if (!card) return;

                // update texts
                card.querySelector('.index-name').textContent = idx.label ?? "--";
                const priceEl = card.querySelector('.index-value');
                priceEl.textContent = (idx.price === null || idx.price === undefined) ? "--" : Number(idx.price).toLocaleString();

                const pct = (typeof idx.percent_change === "number") ? (idx.percent_change * 100) : 0;
                const ch = card.querySelector('.index-change');
                ch.textContent = (typeof idx.change === "number" ? (idx.change >= 0 ? '+' : '') : '') + (pct ? pct.toFixed(2) + '%' : '--');
                ch.classList.remove('text-success','text-danger');
                if (typeof idx.change === "number") ch.classList.add(idx.change >= 0 ? 'text-success' : 'text-danger');

                // ensure sparkline container exists with id
                const sparkId = `spark-${cleanSymbol}`;
                let sparkEl = card.querySelector(`#${sparkId}`);
                if (!sparkEl) {
                    // create sparkline holder
                    sparkEl = document.createElement('div');
                    sparkEl.id = sparkId;
                    sparkEl.className = 'sparkline-area';
                    sparkEl.style.height = '64px';
                    sparkEl.style.marginBottom = '8px';
                    // insert before value
                    const valueNode = card.querySelector('.index-value');
                    valueNode.parentNode.insertBefore(sparkEl, valueNode);
                }

                // use idx.sparkline array or fallback empty
                const prices = Array.isArray(idx.sparkline) ? idx.sparkline : [];
                renderSparkline(sparkId, prices);
            });

        } catch (err) {
            console.error("FastAPI indices error:", err);
        }
    }

    // initial load + interval
    loadIndices();
    setInterval(loadIndices, 300000); // 5 minutes


    // ========= Candlestick chart =========
    const chartEl = document.querySelector('#stockChart');

    function showChartSpinner() {
        if (!chartEl) return;
        chartEl.innerHTML = '<div class="text-center my-4"><div class="spinner-border text-primary" role="status"></div></div>';
    }

    async function loadChart(symbol) {
        try {
            if (!chartEl) return;
            showChartSpinner();

            const url = `https://www.alphavantage.co/query?function=TIME_SERIES_DAILY_ADJUSTED&symbol=${encodeURIComponent(symbol)}&apikey=${apiKey}`;
            const res = await fetch(url);
            if (!res.ok) { 
                chartEl.innerHTML = `<p class="text-center text-danger mt-2">Error fetching chart data (${res.status})</p>`; 
                return; 
            }

            const data = await res.json();
            if (!data || !data["Time Series (Daily)"]) {
                chartEl.innerHTML = `<p class="text-center text-danger mt-2">Data tidak ditemukan: ${symbol}</p>`;
                return;
            }

            const ohlc = Object.entries(data["Time Series (Daily)"]).map(([d, v]) => ({
                x: new Date(d),
                y: [
                    parseFloat(v["1. open"]),
                    parseFloat(v["2. high"]),
                    parseFloat(v["3. low"]),
                    parseFloat(v["4. close"])
                ]
            })).reverse();

            const options = {
                chart: { type: 'candlestick', height: 400, toolbar: { show: false } },
                title: { text: symbol + ' - Candlestick Chart', align: 'left' },
                series: [{ data: ohlc }],
                xaxis: { type: 'datetime' },
                yaxis: { tooltip: { enabled: true } }
            };

            chartEl.innerHTML = "";
            new ApexCharts(chartEl, options).render();

        } catch (err) {
            if (chartEl) chartEl.innerHTML = `<p class="text-center text-danger mt-2">Error loading chart: ${symbol}</p>`;
            console.error(err);
        }
    }

    // symbol form
    const symbolForm = document.getElementById('symbolForm');
    if (symbolForm) {
        symbolForm.classList.add('no-loading');
        symbolForm.addEventListener('submit', e => {
            e.preventDefault();
            const symbols = (document.getElementById('symbolInput')?.value || "").split(',').map(s => s.trim()).filter(Boolean);
            symbols.forEach(s => loadChart(s));
        });
    }

    loadChart("AAPL");


    // ====== ✅ GAINERS/LOSERS DENGAN FILTER DATABASE DAN LINK companyoverview ======
    const gainersUrl = `https://www.alphavantage.co/query?function=TOP_GAINERS_LOSERS&apikey=${apiKey}`;
    
    async function loadGainersLosers() {
        try {
            const res = await fetch(gainersUrl);
            if (!res.ok) {
                console.error("Gainers/Losers fetch failed:", res.status);
                return;
            }
            const data = await res.json();
            
            let gainers = data.top_gainers || [];
            let losers = data.top_losers || [];

            // ✅ FILTER BERDASARKAN DATABASE - hanya tampilkan yang ada di existingTickers
            gainers = gainers.filter(g => existingTickers.includes(g.ticker));
            losers = losers.filter(l => existingTickers.includes(l.ticker));

            const gTable = document.querySelector('#gainers-table tbody');
            const lTable = document.querySelector('#losers-table tbody');
            if (gTable) gTable.innerHTML = "";
            if (lTable) lTable.innerHTML = "";

            // ✅ RENDER GAINERS DENGAN LINK KE companyoverview
            gainers.forEach(g => {
                if (!gTable) return;
                
                const hasLink = existingTickers.includes(g.ticker);
                // ✅ GUNAKAN LINK companyoverview/${symbol} seperti yang diminta
                const tickerDisplay = hasLink 
                    ? `<a href="/companyoverview/${g.ticker}" class="text-primary fw-bold">${g.ticker}</a>`
                    : `<strong class="text-muted">${g.ticker}</strong>`;

                gTable.insertAdjacentHTML('beforeend', `
                    <tr>
                        <td>${tickerDisplay}</td>
                        <td>$${g.price}</td>
                        <td class="text-success">${g.change_percentage}</td>
                    </tr>
                `);
            });

            // ✅ RENDER LOSERS DENGAN LINK KE companyoverview  
            losers.forEach(l => {
                if (!lTable) return;
                
                const hasLink = existingTickers.includes(l.ticker);
                // ✅ GUNAKAN LINK companyoverview/${symbol} seperti yang diminta
                const tickerDisplay = hasLink 
                    ? `<a href="/companyoverview/${l.ticker}" class="text-primary fw-bold">${l.ticker}</a>`
                    : `<strong class="text-muted">${l.ticker}</strong>`;

                lTable.insertAdjacentHTML('beforeend', `
                    <tr>
                        <td>${tickerDisplay}</td>
                        <td>$${l.price}</td>
                        <td class="text-danger">${l.change_percentage}</td>
                    </tr>
                `);
            });

            // ✅ TAMPILKAN PESAN JIKA TIDAK ADA DATA
            if (gainers.length === 0 && gTable) {
                gTable.innerHTML = '<tr><td colspan="3" class="text-center text-muted">No gainers found in database</td></tr>';
            }
            
            if (losers.length === 0 && lTable) {
                lTable.innerHTML = '<tr><td colspan="3" class="text-center text-muted">No losers found in database</td></tr>';
            }

            console.log(`✅ Filtered: ${gainers.length} gainers, ${losers.length} losers from database`);

        } catch (err) {
            console.error("Gainers/Losers Error:", err);
            // Tampilkan error di table
            const gTable = document.querySelector('#gainers-table tbody');
            const lTable = document.querySelector('#losers-table tbody');
            if (gTable) gTable.innerHTML = '<tr><td colspan="3" class="text-center text-danger">Failed to load gainers</td></tr>';
            if (lTable) lTable.innerHTML = '<tr><td colspan="3" class="text-center text-danger">Failed to load losers</td></tr>';
        }
    }

    loadGainersLosers();
    setInterval(loadGainersLosers, 3600000); // 1 hour


    // ====== Market news ======
    async function fetchImage(url) {
        const fallbackImage = "/storage/noimage.png";
        try {
            const res = await fetch(`/proxy-image?url=${encodeURIComponent(url)}`);
            if (!res.ok) throw new Error(`Proxy failed (${res.status})`);
            const data = await res.json();
            if (!data || !data.base64) return fallbackImage;
            return data.base64;
        } catch (err) {
            return fallbackImage;
        }
    }

    async function loadMarketNews() {
        try {
            const res = await fetch(`https://www.alphavantage.co/query?function=NEWS_SENTIMENT&sort=LATEST&limit=20&apikey=${apiKey}`);
            const data = await res.json();
            let newsList = data.feed || [];
            const container = document.querySelector('#market-news');
            if (!container) return;
            container.innerHTML = "";

            newsList = newsList.filter(n => n.banner_image && n.banner_image.trim() !== "");
            const limited = newsList.slice(0, 6);
            const images = await Promise.all(limited.map(n => fetchImage(n.banner_image)));

            limited.forEach((n, i) => {
                const img = images[i] || placeholderBase64;
                container.insertAdjacentHTML('beforeend', `
                    <div class="col-12 mb-3">
                        <div class="border rounded overflow-hidden shadow-sm h-100 d-flex flex-column">
                            <img src="${img}" alt="news image" class="w-100" style="height:180px;object-fit:contain;">
                            <div class="p-3 flex-grow-1 d-flex flex-column justify-content-between">
                                <h6 class="fw-bold">${n.title}</h6>
                                <p class="text-muted small mb-2">${(n.summary||'').substring(0,100)}...</p>
                                <a href="${n.url}" class="btn btn-sm btn-primary mt-auto align-self-start" target="_blank">Read More</a>
                            </div>
                        </div>
                    </div>
                `);
            });

        } catch (err) {
            const c = document.querySelector('#market-news');
            if (c) c.innerHTML = "<p>Failed to load news.</p>";
        }
    }
    loadMarketNews();
    setInterval(loadMarketNews, 3600000);

});
</script>
@endpush

@section('content')
<div class="row">

    <!-- 4 BOX INDEKS DENGAN SPARKLINE -->
    <div class="col-12 mb-4">
        <div class="row">
            @foreach ([
                "I^GSPC" => "S&P 500",
                "I^NDX"  => "NASDAQ 100", 
                "I^IXIC" => "NASDAQ Composite",
                "I^DJI"  => "Dow Jones Industrial Average",
                "I^RUT"  => "Russell 2000"
            ] as $sym => $name)

                @php $clean = preg_replace('/[:^]/','',$sym); @endphp

                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card text-center p-3" id="box-{{ $clean }}">
                        <div class="index-name fw-bold text-muted mb-2">{{ $name }}</div>

                        <!-- sparkline holder (id will be created client-side if missing) -->
                        <div id="spark-{{ $clean }}" class="sparkline-area" style="height:64px; margin-bottom:8px;"></div>

                        <div class="index-value fs-4 fw-bold">--</div>
                        <div class="index-change fs-6">--</div>
                    </div>
                </div>

            @endforeach
        </div>
    </div>

    <!-- FORM INPUT SAHAM -->
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-body">
                <form id="symbolForm" class="d-flex align-items-center flex-wrap gap-2 no-loading">
                    <label for="symbolInput" class="mr-2 mb-0">{{ __('Masukkan Symbol Saham:') }}</label>
                    <input type="text" id="symbolInput" name="symbol" class="form-control" placeholder="Contoh: AAPL, MSFT" required style="width: 250px;">
                    <button type="submit" class="btn btn-primary ml-2">{{ __('Tampilkan Chart') }}</button>
                </form>
            </div>
        </div>
    </div>

    <!-- CHART SAHAM -->
    <div class="col-12 mb-5">
        <div class="card">
            <div class="card-body">
                <div id="stockChart"></div>
            </div>
        </div>
    </div>

    <!-- GAINERS / LOSERS / NEWS -->
    <div class="col-12">
        <div class="row">

            <!-- Top Gainers -->
            <div class="col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-header bg-success text-white text-center fw-bold">
                        Top Gainers 
                        <small class="d-block">(Filtered: {{ count($existingTickers) }} symbols)</small>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0" id="gainers-table">
                            <thead class="table-light"><tr><th>Ticker</th><th>Price</th><th>Change %</th></tr></thead>
                            <tbody>
                                <tr><td colspan="3" class="text-center text-muted">Loading gainers...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Top Losers -->
            <div class="col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-header bg-danger text-white text-center fw-bold">
                        Top Losers
                        <small class="d-block">(From Database)</small>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0" id="losers-table">
                            <thead class="table-light"><tr><th>Ticker</th><th>Price</th><th>Change %</th></tr></thead>
                            <tbody>
                                <tr><td colspan="3" class="text-center text-muted">Loading losers...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Market News -->
            <div class="col-lg-4 mb-4">
                <h5 class="text-center mb-3">Market News</h5>
                <div class="row" id="market-news" style="max-height:923px; overflow-y:auto;">
                    <p>Loading news...</p>
                </div>
            </div>

        </div>
    </div>

</div>
@endsection

@push('style')
<style>
#stockChart { width:100%; height:500px; }
.card.text-center.p-3 { border-radius:10px; box-shadow:0 2px 5px rgba(0,0,0,0.08); }
.index-name { font-size:1rem; }
.index-value { font-size:1.4rem; }
.index-change { font-size:1rem; }
.table-sm th, .table-sm td { font-size:0.9rem; padding:6px; }
.card-header { font-weight:bold; }
#gainers-table tbody tr:hover, #losers-table tbody tr:hover { background:#f9f9f9; }
.sparkline-area { width:100%; }
/* Style untuk link ticker */
a.text-primary.fw-bold { text-decoration: none; }
a.text-primary.fw-bold:hover { text-decoration: underline; }
</style>
@endpush