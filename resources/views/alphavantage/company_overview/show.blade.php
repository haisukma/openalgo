
@extends('layouts.app')

@section('page-title')
    @php
        $sym = strtoupper($symbol ?? (request()->route('symbol') ?? ''));
    @endphp
    {{ $sym ? $sym . ' • ' : '' }}{{ __('Company Overview') }}
@endsection

@section('breadcrumb_class', 'breadcrumb-sticky')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('Company Overview') }}</li>
@endsection

@section('content')
    @php
        // ===== helpers =====
        $fmtShort = function ($n) {
            if ($n === null || $n === '' || !is_numeric($n)) return '—';
            $n = (float) $n;
            $a = abs($n);
            if ($a >= 1e12) return number_format($n / 1e12, 2) . 'T';
            if ($a >= 1e9) return number_format($n / 1e9, 2) . 'B';
            if ($a >= 1e6) return number_format($n / 1e6, 2) . 'M';
            if ($a >= 1e3) return number_format($n, 0);
            return (string) $n;
        };
        $fmtNum = fn($n) => ($n === null || $n === '' || !is_numeric($n)) ? '—' : number_format((float)$n, 0);
        $fmtPct = function ($v) {
            if ($v === null || $v === '') return '—';
            if (!is_numeric($v)) return e($v);
            $v = (float) $v;
            $p = $v <= 1.2 ? $v * 100 : $v;
            return number_format($p, 2) . '%';
        };
        $get = fn($o, ...$ks) => collect($ks)->map(fn($k) => data_get($o, $k))->first(fn($x) => $x !== null && $x !== '');

        // normalize
        $symbol = $symbol ?? $get($company, 'symbol', 'Symbol');
        $name = $get($company, 'name', 'Name', 'company_name') ?? $symbol;
        $sector = $get($company, 'sector', 'Sector');
        $industry = $get($company, 'industry', 'Industry');
        $desc = $get($company, 'description', 'Description');
        $marketCap = $get($company, 'market_capitalization', 'MarketCapitalization');
        $pe = $get($company, 'pe_ratio', 'PERatio', 'TrailingPE');
        $divYield = $get($company, 'dividend_yield', 'DividendYield');
        $hi52 = $get($company, 'fifty_two_week_high', '52WeekHigh');
        $lo52 = $get($company, 'fifty_two_week_low', '52WeekLow');
        $exchange = $get($company, 'exchange', 'Exchange');
        $currency = $get($company, 'currency', 'Currency');
        $country = $get($company, 'country', 'Country');
        $ceo = $get($company, 'ceo', 'CEO');
        $address = $get($company, 'address', 'Address');
        $fye = $get($company, 'fiscal_year_end', 'FiscalYearEnd');
        $latestQ = $get($company, 'latest_quarter', 'LatestQuarter');
        $eps = $get($company, 'eps_ttm', 'EPS');
        $ebitda = $get($company, 'ebitda', 'EBITDA');
        $revTtm = $get($company, 'revenue_ttm', 'RevenueTTM');
        $gpTtm = $get($company, 'gross_profit_ttm', 'GrossProfitTTM');
        $profitMrgn = $get($company, 'profit_margin', 'ProfitMargin');
        $opMrgnTtm = $get($company, 'operating_margin_ttm', 'OperatingMarginTTM');
        $roaTtm = $get($company, 'return_on_assets_ttm', 'ReturnOnAssetsTTM');
        $roeTtm = $get($company, 'return_on_equity_ttm', 'ReturnOnEquityTTM');
        $sharesOut = $get($company, 'shares_outstanding', 'SharesOutstanding');
        $targetPx = $get($company, 'analyst_target_price', 'AnalystTargetPrice');
        $fwdPE = $get($company, 'forward_pe', 'ForwardPE');
        $peg = $get($company, 'peg_ratio', 'PEGRatio');
        $bookValue = $get($company, 'book_value', 'BookValue');
        $divPerSh = $get($company, 'dividend_per_share', 'DividendPerShare');
        $divDate = $get($company, 'dividend_date', 'DividendDate');
        $exDivDate = $get($company, 'ex_dividend_date', 'ExDividendDate');
        $psTtm = $get($company, 'price_to_sales_ratio_ttm', 'PriceToSalesRatioTTM');
        $pb = $get($company, 'price_to_book_ratio', 'PriceToBookRatio');
        $ma50 = $get($company, 'ma_50_day', '50DayMovingAverage');
        $ma200 = $get($company, 'ma_200_day', '200DayMovingAverage');
        $beta = $get($company, 'beta', 'Beta');
        $cik = $get($company, 'cik', 'CIK');
        $ipo = $get($company, 'ipo_date', 'IPODate');
        $site = $get($company, 'official_site', 'OfficialSite');
        $activeTab = $activeTab ?? request('tab', 'advance-tool-overview');
    @endphp

    <div class="row">
        <div class="col-sm-12">
            {{-- Header --}}
            @if ($company)
                <div class="col-lg-12 mt-3 company-sticky" id="companySticky">
                    <div class="co-compact">
                        <x-company.nav :symbol="$symbol" :active="$activeTab" />
                    </div>
                </div>
            @endif

            <div class="row g-4">
                <div class="col-lg-12">
                    @if (!$company)
                        <div class="card">
                            <div class="card-body text-danger">
                                <strong>Couldn’t load overview for “{{ $symbol }}”.</strong><br>
                                No data returned. Try another symbol/ticker or wait a moment.
                            </div>
                        </div>
                    @else
                        {{-- OVERVIEW TAB --}}
                        @if ($activeTab === 'advance-tool-overview')
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                        <div><h1 class="h4 mb-1">Company Overview</h1></div>
                                    </div>
                                    <hr class="mb-4">

                                    <div class="row g-4">
                                        <div class="col-md-8">
                                            <h2 class="h5 mb-1">{{ $name }} <span class="co-muted">({{ $symbol }})</span></h2>
                                            <div class="co-muted">{{ $sector ?? '—' }} • {{ $industry ?? '—' }}</div>
                                            <p class="co-desc mt-3 mb-0">{{ $desc ?? '—' }}</p>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="co-kpi d-grid gap-2">
                                                <div class="pill"><div class="label">Market Cap</div><div class="value">{{ $fmtShort($marketCap) }}</div></div>
                                                <div class="pill"><div class="label">P/E (TTM)</div><div class="value">{{ $pe ?? '—' }}</div></div>
                                                <div class="pill"><div class="label">Dividend Yield</div><div class="value">{{ $fmtPct($divYield) }}</div></div>
                                                <div class="pill"><div class="label">52W High / Low</div><div class="value">{{ $hi52 ?? '—' }} / {{ $lo52 ?? '—' }}</div></div>
                                            </div>
                                        </div>

                                        {{-- Metadata Table --}}
                                        <div class="table-responsive">
                                            <table class="table co-meta">
                                                <tbody>
                                                    <tr><th>Exchange</th><td>{{ $exchange ?? '—' }}</td></tr>
                                                    <tr><th>Currency</th><td>{{ $currency ?? '—' }}</td></tr>
                                                    <tr><th>Country</th><td>{{ $country ?? '—' }}</td></tr>
                                                    <tr><th>CEO</th><td>{{ $ceo ?? '—' }}</td></tr>
                                                    <tr><th>Address</th><td>{{ $address ?? '—' }}</td></tr>
                                                    <tr><th>Fiscal Year End</th><td>{{ $fye ?? '—' }}</td></tr>
                                                    <tr><th>Latest Quarter</th><td>{{ $latestQ ?? '—' }}</td></tr>
                                                    <tr><th>EPS (TTM)</th><td>{{ $eps ?? '—' }}</td></tr>
                                                    <tr><th>EBITDA</th><td>{{ $fmtNum($ebitda) }}</td></tr>
                                                    <tr><th>Revenue TTM</th><td>{{ $fmtNum($revTtm) }}</td></tr>
                                                    <tr><th>Gross Profit TTM</th><td>{{ $fmtNum($gpTtm) }}</td></tr>
                                                    <tr><th>Profit Margin</th><td>{{ $fmtPct($profitMrgn) }}</td></tr>
                                                    <tr><th>Operating Margin TTM</th><td>{{ $fmtPct($opMrgnTtm) }}</td></tr>
                                                    <tr><th>Return on Assets TTM</th><td>{{ $fmtPct($roaTtm) }}</td></tr>
                                                    <tr><th>Return on Equity TTM</th><td>{{ $fmtPct($roeTtm) }}</td></tr>
                                                    <tr><th>Shares Outstanding</th><td>{{ $fmtNum($sharesOut) }}</td></tr>
                                                    <tr><th>Analyst Target Price</th><td>{{ $targetPx ?? '—' }}</td></tr>
                                                    <tr><th>Forward P/E</th><td>{{ $fwdPE ?? '—' }}</td></tr>
                                                    <tr><th>PEG Ratio</th><td>{{ $peg ?? '—' }}</td></tr>
                                                    <tr><th>Book Value</th><td>{{ $bookValue ?? '—' }}</td></tr>
                                                    <tr><th>Dividend Per Share</th><td>{{ $divPerSh ?? '—' }}</td></tr>
                                                    <tr><th>Dividend Date</th><td>{{ $divDate ?? '—' }}</td></tr>
                                                    <tr><th>Ex-Dividend Date</th><td>{{ $exDivDate ?? '—' }}</td></tr>
                                                    <tr><th>Price to Sales TTM</th><td>{{ $psTtm ?? '—' }}</td></tr>
                                                    <tr><th>Price to Book</th><td>{{ $pb ?? '—' }}</td></tr>
                                                    <tr><th>50/200 Day MA</th><td>50D: {{ $ma50 ?? '—' }} • 200D: {{ $ma200 ?? '—' }}</td></tr>
                                                    <tr><th>Beta</th><td>{{ $beta ?? '—' }}</td></tr>
                                                    <tr><th>CIK</th><td>{{ $cik ?? '—' }}</td></tr>
                                                    <tr><th>IPO Date</th><td>{{ $ipo ?? '—' }}</td></tr>
                                                    <tr>
                                                        <th>Official Website</th>
                                                        <td>
                                                            @if (!empty($site))
                                                                <a href="{{ $site }}" target="_blank" rel="noopener">{{ $site }}</a>
                                                            @else
                                                                —
                                                            @endif
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>

                                      <!-- ====================================== -->
                                        <!-- 🔥 OPEN INTEREST SECTION -->
                                        <!-- ====================================== -->
                                        <div class="card mt-4 shadow-sm">
                                          <div class="card-body">
                                            <h5 class="mb-4 fw-bold">Open Interest</h5>
                                        
                                            <div id="oi-loading" class="text-muted">Loading data...</div>
                                            <div id="oi-content" class="col-lg-12">
                                              <div class="row g-4">
                                                <!-- Gauges -->
                                                <div class="col-md-6 text-center gauge-container" style="height:275px !important">
                                                  <canvas id="oiGaugeChart" height="200"></canvas>
                                                </div>
                                                <div class="col-md-6 text-center gauge-container" style="height:275px !important">
                                                  <canvas id="pcrGaugeChart" height="200"></canvas>
                                                </div>
                                              </div>
                                        
                                              <!-- Stats Summary -->
                                                <br>
                                                <br>
                                                <br>
                                              <div class="row g-3 mt-4 small text-muted">
                                                <div class="col-md-4"><strong>Today's Open Interest:</strong> <div id="oi-today"></div></div>
                                                <div class="col-md-4"><strong>Put Open Interest:</strong> <div id="oi-put"></div></div>
                                                <div class="col-md-4"><strong>Call Open Interest:</strong> <div id="oi-call"></div></div>
                                                <div class="col-md-4"><strong>Put-Call Ratio:</strong> <div id="oi-pcr"></div></div>
                                                <div class="col-md-4"><strong>Open Interest Avg (30D):</strong> <div id="oi-avg"></div></div>
                                                <div class="col-md-4"><strong>Today vs Avg (30D):</strong> <div id="oi-vs-avg"></div></div>
                                              </div>
                                            </div>
                                          </div>
                                        </div>
                                        
                                        <style>
                                        .gauge-container {
                                          position: relative;
                                          display: inline-block;
                                        }
                                         .gauge-container canvas {
                                          width: 45% !important;   /* sedikit lebih kecil dari lebar kolom */
                                          height: auto !important; /* proporsional */
                                          margin-top: -20px !important;
                                          margin: 0 auto;          /* pusatkan */
                                          display: block;
                                        }
                                        </style>
                                        
                                        <script src="{{ asset('js/npmchart.js') }}"></script>
                                        <script>
                                        document.addEventListener("DOMContentLoaded", function () {
                                          const symbol = @json($symbol);
                                          const endpoint = `/companyoverview/${symbol}/open-interest`;
                                          const loading = document.getElementById('oi-loading');
                                          const content = document.getElementById('oi-content');
                                        
                                          let oiGauge, pcrGauge;
                                        
                                          function formatNumber(n) {
                                            return n?.toLocaleString() ?? '—';
                                          }
                                        
                                          function getPcrSentiment(pcr) {
                                            if (pcr < 0.7) return 'Bullish';
                                            if (pcr > 1.0) return 'Bearish';
                                            return 'Neutral';
                                          }
                                        
                                          function getPcrColor(pcr) {
                                            if (pcr < 0.7) return '#2ecc71';
                                            if (pcr > 1.0) return '#e74c3c';
                                            return '#f39c12';
                                          }
                                        
                                          // Plugin custom berdasarkan referensi BillDou
                                          const gaugeNeedle = {
                                            id: "gaugeNeedle",
                                            afterDatasetDraw(chart, args, options) {
                                              const { ctx, data } = chart;
                                              // dataset utama
                                              const ds = data.datasets[0];
                                              if (!ds.needleValue) return;
                                        
                                              const needleValue = ds.needleValue;
                                              const meterValue = ds.meterValue;
                                        
                                              const total = ds.data.reduce((a, b) => a + b, 0);
                                              // hitung sudut jarum (dari -90° ke 90° = 180°)
                                              const angle = Math.PI + (needleValue / total) * Math.PI;
                                        
                                              // Dapatkan posisi pusat chart
                                              // Note: cara akses ini tergantung versi Chart.js
                                              const meta = chart._metasets[0].data[0];
                                              const cx = meta.x;
                                              const cy = meta.y;
                                              const outerRadius = meta.outerRadius;
                                              const innerRadius = meta.innerRadius;
                                        
                                              // Gambar jarum
                                              ctx.save();
                                              ctx.translate(cx, cy);
                                              ctx.rotate(angle);
                                              ctx.beginPath();
                                              ctx.fillStyle = options.needleColor || '#444';
                                              // panjang jarum = innerRadius - sedikit margin
                                              ctx.fillRect(0, -2, innerRadius - 5, 4);
                                              ctx.restore();
                                        
                                              // Gambar titik di pusat
                                              ctx.beginPath();
                                              ctx.arc(cx, cy, 5, 0, 2 * Math.PI);
                                              ctx.fillStyle = options.needleColor || '#444';
                                              ctx.fill();
                                        
                                              // Gambar angka meterValue di bawah jarum
                                              if (meterValue != null) {
                                                ctx.font = options.valueFont || "bold 20px sans-serif";
                                                ctx.fillStyle = options.valueColor || '#000';
                                                ctx.textAlign = "center";
                                                ctx.fillText(meterValue, cx, cy + (innerRadius * 0.5));
                                              }
                                            }
                                          };
                                        
                                          async function fetchOI() {
                                            try {
                                              const res = await fetch(endpoint);
                                              const json = await res.json();
                                              const data = json?.data?.payload;
                                              if (!data) throw new Error("Invalid payload");
                                        
                                              const stats = data.option_open_interest_stats || {};
                                              const totalOI = stats.total || 0;
                                              const avgOI = stats.avg_30d || 0;
                                              const pcr = parseFloat(stats.put_call_ratio || 0).toFixed(2);
                                              const put = stats.put || 0;
                                              const call = stats.call || 0;
                                        
                                              // Update teks di luar canvas
                                              document.getElementById('oi-today').textContent = formatNumber(totalOI);
                                              document.getElementById('oi-put').textContent = formatNumber(put);
                                              document.getElementById('oi-call').textContent = formatNumber(call);
                                              document.getElementById('oi-pcr').textContent = pcr;
                                              document.getElementById('oi-avg').textContent = formatNumber(avgOI);
                                              document.getElementById('oi-vs-avg').textContent =
                                                avgOI ? ((totalOI / avgOI) * 100).toFixed(2) + '%' : '—';
                                        
                                              // Siapkan nilai untuk gauge
                                              const oiMax = Math.max(avgOI * 1.5, totalOI * 1.2, 1);  // menghindari nol
                                              const oiPercentage = Math.min((totalOI / oiMax) * 100, 100);
                                              const oiColor = totalOI > avgOI ? '#27ae60' : '#f39c12';
                                        
                                              if (oiGauge) oiGauge.destroy();
                                              const oiCtx = document.getElementById('oiGaugeChart').getContext('2d');
                                              oiGauge = new Chart(oiCtx, {
                                                type: 'doughnut',
                                                data: {
                                                  datasets: [{
                                                    data: [oiPercentage, 100 - oiPercentage],
                                                    backgroundColor: [oiColor, '#e0e0e0'],
                                                    borderWidth: 0,
                                                    cutout: '70%',
                                                    rotation: -90,
                                                    circumference: 180,
                                                    needleValue: oiPercentage,
                                                    meterValue: totalOI  // angka yang ingin ditampilkan
                                                  }]
                                                },
                                                options: {
                                                  responsive: true,
                                                  maintainAspectRatio: false,
                                                  plugins: {
                                                    legend: { display: false }
                                                  },
                                                  animation: {
                                                    animateRotate: true,
                                                    animateScale: true
                                                  }
                                                },
                                                plugins: [gaugeNeedle]
                                              });
                                        
                                              // === PCR Gauge ===
                                              const pcrVal = Math.min(parseFloat(pcr), 2);
                                              const pcrPercentage = (pcrVal / 2) * 100;
                                              const pcrColor = getPcrColor(pcrVal);
                                        
                                              if (pcrGauge) pcrGauge.destroy();
                                              const pcrCtx = document.getElementById('pcrGaugeChart').getContext('2d');
                                              pcrGauge = new Chart(pcrCtx, {
                                                type: 'doughnut',
                                                data: {
                                                  datasets: [{
                                                    data: [pcrPercentage, 100 - pcrPercentage],
                                                    backgroundColor: [pcrColor, '#e0e0e0'],
                                                    borderWidth: 0,
                                                    cutout: '70%',
                                                    rotation: -90,
                                                    circumference: 180,
                                                    needleValue: pcrPercentage,
                                                    meterValue: Number(pcr)  // angka PCR
                                                  }]
                                                },
                                                options: {
                                                  responsive: true,
                                                  maintainAspectRatio: false,
                                                  plugins: {
                                                    legend: { display: false }
                                                  },
                                                  animation: {
                                                    animateRotate: true,
                                                    animateScale: true
                                                  }
                                                },
                                                plugins: [gaugeNeedle]
                                              });
                                        
                                              loading.classList.add('d-none');
                                              content.classList.remove('d-none');
                                        
                                            } catch (err) {
                                              console.error(err);
                                              loading.textContent = 'Failed to load data.';
                                            }
                                          }
                                        
                                          fetchOI();
                                        });
                                        </script>
                                        
                                    </div>

                                     <!-- ====================================== -->
                                        <!-- 🔥 OPTION VOLUME SECTION -->
                                        <!-- ====================================== -->
                                        <div class="card mt-4 shadow-sm">
                                          <div class="card-body">
                                            <h5 class="mb-4 fw-bold">Option Volume</h5>
                                        
                                            <div id="ov-loading" class="text-muted">Loading data...</div>
                                            <div id="ov-content" class="col-lg-12 d-none">
                                              <div class="row g-4">
                                                <!-- Gauges -->
                                                <div class="col-md-6 text-center gauge-container" style="height:275px !important">
                                                  <canvas id="ovGaugeChart" ></canvas>
                                                </div>
                                                <div class="col-md-6 text-center gauge-container" style="height:275px !important">
                                                  <canvas id="ovPcrGaugeChart" ></canvas>
                                                </div>
                                              </div>
                                        
                                              <!-- Stats Summary -->
                                              <br><br><br>
                                              <div class="row g-3 mt-4 small text-muted">
                                                <div class="col-md-4"><strong>Today's Volume:</strong> <div id="ov-today"></div></div>
                                                <div class="col-md-4"><strong>Put Volume:</strong> <div id="ov-put"></div></div>
                                                <div class="col-md-4"><strong>Call Volume:</strong> <div id="ov-call"></div></div>
                                                <div class="col-md-4"><strong>Put-Call Ratio:</strong> <div id="ov-pcr"></div></div>
                                                <div class="col-md-4"><strong>Sentiment:</strong> <div id="ov-sentiment"></div></div>
                                                <div class="col-md-4"><strong>Today vs Avg (30D):</strong> <div id="ov-vs-avg"></div></div>
                                              </div>
                                            </div>
                                          </div>
                                        </div>
                                        
                                        <style>
                                        .gauge-container {
                                          position: relative;
                                          display: inline-block;
                                        }
                                        .gauge-container canvas {
                                          width: 45% !important;
                                          height: auto !important;
                                          margin: 0 auto;
                                          display: block;
                                        }
                                        </style>
                                        
                                        <script src="{{ asset('js/npmchart.js') }}"></script>
                                        <script>
                                        document.addEventListener("DOMContentLoaded", function () {
                                          const symbol = @json($symbol);
                                          const endpointOV = `/companyoverview/${symbol}/option-volume`;
                                          const loadingOV = document.getElementById('ov-loading');
                                          const contentOV = document.getElementById('ov-content');
                                        
                                          let ovGauge, ovPcrGauge;
                                        
                                          function formatNumber(n) {
                                            return n?.toLocaleString() ?? '—';
                                          }
                                        
                                          function getPcrColor(pcr) {
                                            if (pcr < 0.7) return '#2ecc71';
                                            if (pcr > 1.0) return '#e74c3c';
                                            return '#f39c12';
                                          }
                                        
                                          // Reuse needle plugin
                                          const gaugeNeedle = {
                                            id: "gaugeNeedle",
                                            afterDatasetDraw(chart, args, options) {
                                              const { ctx, data } = chart;
                                              const ds = data.datasets[0];
                                              if (!ds.needleValue) return;
                                        
                                              const needleValue = ds.needleValue;
                                              const meterValue = ds.meterValue;
                                              const total = ds.data.reduce((a, b) => a + b, 0);
                                              const angle = Math.PI + (needleValue / total) * Math.PI;
                                        
                                              const meta = chart._metasets[0].data[0];
                                              const cx = meta.x;
                                              const cy = meta.y;
                                              const innerRadius = meta.innerRadius;
                                        
                                              ctx.save();
                                              ctx.translate(cx, cy);
                                              ctx.rotate(angle);
                                              ctx.beginPath();
                                              ctx.fillStyle = options.needleColor || '#444';
                                              ctx.fillRect(0, -2, innerRadius - 5, 4);
                                              ctx.restore();
                                        
                                              ctx.beginPath();
                                              ctx.arc(cx, cy, 5, 0, 2 * Math.PI);
                                              ctx.fillStyle = options.needleColor || '#444';
                                              ctx.fill();
                                        
                                              if (meterValue != null) {
                                                ctx.font = options.valueFont || "bold 20px sans-serif";
                                                ctx.fillStyle = options.valueColor || '#000';
                                                ctx.textAlign = "center";
                                                ctx.fillText(meterValue, cx, cy + (innerRadius * 0.5));
                                              }
                                            }
                                          };
                                        
                                          async function fetchOV() {
                                            try {
                                              const res = await fetch(endpointOV);
                                              const json = await res.json();
                                              console.log("OPTION VOLUME DATA:", json);
                                        
                                              // ✅ perbaikan struktur data
                                              const payload = json?.data?.payload ?? {};
                                              const stats = payload.option_volume_stats || {};
                                        
                                              const totalVol = stats.total || 0;
                                              const avgVol = stats.avg_30d || 0;
                                              const pcr = parseFloat(stats.put_call_ratio || 0).toFixed(2);
                                              const put = stats.put || 0;
                                              const call = stats.call || 0;
                                              const sentiment = stats.sentiment || '—';
                                        
                                              // Update text info
                                              document.getElementById('ov-today').textContent = formatNumber(totalVol);
                                              document.getElementById('ov-put').textContent = formatNumber(put);
                                              document.getElementById('ov-call').textContent = formatNumber(call);
                                              document.getElementById('ov-pcr').textContent = pcr;
                                              document.getElementById('ov-sentiment').textContent = sentiment;
                                              document.getElementById('ov-vs-avg').textContent =
                                                avgVol ? ((totalVol / avgVol) * 100).toFixed(2) + '%' : '—';
                                        
                                              // === Gauge untuk Volume ===
                                              const volMax = Math.max(avgVol * 1.5, totalVol * 1.2, 1);
                                              const volPct = Math.min((totalVol / volMax) * 100, 100);
                                              const volColor = totalVol > avgVol ? '#27ae60' : '#f39c12';
                                        
                                              if (ovGauge) ovGauge.destroy();
                                              const ovCtx = document.getElementById('ovGaugeChart').getContext('2d');
                                              ovGauge = new Chart(ovCtx, {
                                                type: 'doughnut',
                                                data: {
                                                  datasets: [{
                                                    data: [volPct, 100 - volPct],
                                                    backgroundColor: [volColor, '#e0e0e0'],
                                                    borderWidth: 0,
                                                    cutout: '70%',
                                                    rotation: -90,
                                                    circumference: 180,
                                                    needleValue: volPct,
                                                    meterValue: totalVol.toLocaleString()
                                                  }]
                                                },
                                                options: {
                                                  responsive: true,
                                                  maintainAspectRatio: false,
                                                  plugins: { legend: { display: false } }
                                                },
                                                plugins: [gaugeNeedle]
                                              });
                                        
                                              // === Gauge untuk PCR ===
                                              const pcrVal = Math.min(parseFloat(pcr), 2);
                                              const pcrPct = (pcrVal / 2) * 100;
                                              const pcrColor = getPcrColor(pcrVal);
                                        
                                              if (ovPcrGauge) ovPcrGauge.destroy();
                                              const ovPcrCtx = document.getElementById('ovPcrGaugeChart').getContext('2d');
                                              ovPcrGauge = new Chart(ovPcrCtx, {
                                                type: 'doughnut',
                                                data: {
                                                  datasets: [{
                                                    data: [pcrPct, 100 - pcrPct],
                                                    backgroundColor: [pcrColor, '#e0e0e0'],
                                                    borderWidth: 0,
                                                    cutout: '70%',
                                                    rotation: -90,
                                                    circumference: 180,
                                                    needleValue: pcrPct,
                                                    meterValue: pcr
                                                  }]
                                                },
                                                options: {
                                                  responsive: true,
                                                  maintainAspectRatio: false,
                                                  plugins: { legend: { display: false } }
                                                },
                                                plugins: [gaugeNeedle]
                                              });
                                        
                                              loadingOV.classList.add('d-none');
                                              contentOV.classList.remove('d-none');
                                        
                                            } catch (err) {
                                              console.error('Option Volume Fetch Error:', err);
                                              loadingOV.textContent = 'Failed to load data.';
                                            }
                                          }
                                        
                                          fetchOV();
                                        });
                                        </script>


                                    
                                </div>
                            </div>
                        @endif {{-- end overview --}}
                    @endif {{-- end company --}}
                </div>
            </div>
        </div>
    </div>
@endsection

{{-- Submit form → redirect ke /companyoverview/{symbol} --}}
<script>
document.getElementById('coForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    var sym = (document.getElementById('coSymbolInput').value || '').trim();
    if (!sym) return;
    var url = @json(route('companyoverview.show', ['symbol' => '___']));
    window.location.href = url.replace('___', encodeURIComponent(sym));
});
</script>
