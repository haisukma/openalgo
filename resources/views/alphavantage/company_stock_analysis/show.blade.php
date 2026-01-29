{{-- resources/views/company/ai.blade.php --}}
@extends('layouts.app')

@section('page-title')
    @php
        $sym = strtoupper($symbol ?? (request()->route('symbol') ?? ''));
    @endphp
    {{ $sym ? $sym . ' • ' : '' }} {{ __('AI Stock Analysis') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
    </li>
    <li class="breadcrumb-item"><a href="{{ route('companyoverview.show', ['symbol' => $symbol]) }}">{{ $symbol }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('AI Stock Analysis') }}</li>
@endsection

@section('content')
    @php
        // helpers…
        $fmtShort = function ($n) {
            if ($n === null || $n === '' || !is_numeric($n)) {
                return '—';
            }
            $n = (float) $n;
            $a = abs($n);
            if ($a >= 1e12) {
                return number_format($n / 1e12, 2) . 'T';
            }
            if ($a >= 1e9) {
                return number_format($n / 1e9, 2) . 'B';
            }
            if ($a >= 1e6) {
                return number_format($n / 1e6, 2) . 'M';
            }
            if ($a >= 1e3) {
                return number_format($n, 0);
            }
            return (string) $n;
        };
        $fmtNum = fn($n) => $n === null || $n === '' || !is_numeric($n) ? '—' : number_format((float) $n, 0);
        $fmtPct = function ($v) {
            if ($v === null || $v === '') {
                return '—';
            }
            if (!is_numeric($v)) {
                return e($v);
            }
            $v = (float) $v;
            $p = $v <= 1.2 ? $v * 100 : $v;
            return number_format($p, 2) . '%';
        };
        $get = fn($o, ...$ks) => collect($ks)
            ->map(fn($k) => data_get($o, $k))
            ->first(fn($x) => $x !== null && $x !== '');
        // overview
        $sym = $symbol ?? ($get($company, 'symbol', 'Symbol') ?? '');
        $name = $get($company, 'name', 'Name', 'company_name') ?? $sym;
        $sector = $get($company, 'sector', 'Sector');
        $industry = $get($company, 'industry', 'Industry');
        $desc = $get($company, 'description', 'Description');
        $marketCap = $get($company, 'market_capitalization', 'MarketCapitalization');
        $pe = $get($company, 'pe_ratio', 'PERatio', 'TrailingPE');
        $divYield = $get($company, 'dividend_yield', 'DividendYield');
        $hi52 = $get($company, 'fifty_two_week_high', '52WeekHigh');
        $lo52 = $get($company, 'fifty_two_week_low', '52WeekLow');
        // snapshot
        $vw = data_get($snapshot, 'vwap');
        $mc = data_get($snapshot, 'macd');
        $ri = data_get($snapshot, 'rsi');
        $bb = data_get($snapshot, 'bbands');
    @endphp


    <div class="row">
        <div class="col-sm-12">
            {{-- Top Nav --}}
            <div class="col-lg-12 mt-3 company-sticky" id="companySticky">
                <div class="co-compact">
                    <x-company.nav :symbol="$sym" active="advance-tool-ai-stock-analysis" />
                </div>
            </div>

            {{-- Header --}}
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h1 class="h4 mb-1">AI Stock Analysis</h1>
                        </div>
                        <!-- <form id="aiSymbolForm" class="d-flex gap-2">
                            <input id="aiSymbolInput" class="form-control form-control-sm" style="width:140px"
                                placeholder="Change symbol…" value="{{ $sym }}" />
                            <button class="btn btn-sm btn-primary" type="submit">Go</button>
                        </form> -->
                    </div>

                    {{-- Snapshot indikator --}}
                    <div class="table-responsive mt-3">
                        <table class="table table-sm">
                            @php
                                $show = fn($v) => isset($v) && trim((string) $v) !== '' ? (string) $v : '';
                                $showShort = function ($n) use ($fmtShort) {
                                    return isset($n) && $n !== '' && is_numeric($n) ? $fmtShort($n) : '';
                                };
                            @endphp

                            <tr>
                                <th>Company</th>
                                <td>{{ $show($name) }}</td>
                            </tr>
                            <tr>
                                <th>Sector</th>
                                <td>{{ $show($sector) }}</td>
                            </tr>
                            <tr>
                                <th>Market Cap</th>
                                <td>{{ $showShort($marketCap) }}</td>
                            </tr>
                            <tr>
                                <th>PE / EPS / Div Yield</th>
                                @php
                                    $eps = $eps ?? (data_get($company, 'eps_ttm') ?? data_get($company, 'EPS'));
                                    $peStr = $show($pe);
                                    $epsStr = $show($eps);
                                    $dyStr = $show($divYield);
                                    $triple =
                                        $peStr === '' && $epsStr === '' && $dyStr === ''
                                            ? ''
                                            : $peStr . ' / ' . $epsStr . ' / ' . $dyStr;
                                @endphp
                                <td>{{ $triple }}</td>
                            </tr>
                            <tr>
                                <th>52Wk High / Low</th>
                                <td>{{ $hi52 ?? '—' }} / {{ $lo52 ?? '—' }}</td>
                            </tr>

                            <tr>
                                <th style="width:220px;">VWAP (15m)</th>
                                <td>
                                    @if ($vw)
                                        {{ $vw['vwap'] ?? '—' }}
                                        <span class="text-muted"> @ {{ $vw['timestamp'] ?? '' }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>MACD (daily/open)</th>
                                <td>
                                    @if ($mc)
                                        @php $hist=(float)($mc['macd_hist'] ?? 0); @endphp
                                        <span class="{{ $hist >= 0 ? 'text-success' : 'text-danger' }}">MACD
                                            {{ $mc['macd'] ?? '—' }} | Signal {{ $mc['macd_signal'] ?? '—' }} | Hist
                                            {{ $mc['macd_hist'] ?? '—' }}</span>
                                        <span class="text-muted"> @ {{ $mc['timestamp'] ?? '' }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>RSI (weekly/10/open)</th>
                                <td>
                                    @if ($ri)
                                        {{ $ri['rsi'] ?? '—' }}
                                        <span class="text-muted"> @ {{ $ri['timestamp'] ?? '' }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>BBANDS (weekly/5/3σ)</th>
                                <td>
                                    @if ($bb)
                                        Upper {{ $bb['upper'] ?? '—' }} | Middle {{ $bb['middle'] ?? '—' }} | Lower
                                        {{ $bb['lower'] ?? '—' }}
                                        <span class="text-muted"> @ {{ $bb['timestamp'] ?? '' }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex flex-wrap align-items-end gap-2 mt-2">
                        <div>
                            <label class="form-label mb-1">Model</label>
                            <select id="model" class="form-select form-select-sm" style="min-width:200px;">
                                @php
                                    $models = array_values(
                                        array_unique(
                                            array_filter([
                                                $modelCfg ?? null,
                                                'gpt-4o-mini',
                                                'gpt-4o',
                                                'gpt-4.1-mini',
                                                'gpt-4.1',
                                            ]),
                                        ),
                                    );
                                @endphp
                                @foreach ($models as $m)
                                    <option value="{{ $m }}" {{ $m === ($modelCfg ?? '') ? 'selected' : '' }}>
                                        {{ $m }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="ms-auto">
                            <!-- <div class="btn-group">
                                <button type="button" class="btn btn-outline-secondary btn-sm"
                                    onclick="presetSymbol('NVDA')">NVDA</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm"
                                    onclick="presetSymbol('IBM')">IBM</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm"
                                    onclick="presetSymbol('AAPL')">AAPL</button>
                            </div> -->
                            <button id="analyzeBtn" class="btn btn-primary btn-sm ms-2" onclick="analyzeNow()">Analyze with
                                OpenAI</button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Hasil AI + overlay loading --}}
            <div id="resultCard" class="card mt-1 result-card">
                <div class="loading-overlay" id="resultOverlay" aria-hidden="true">
                    <div class="loader-box">
                        <div class="loader-ring"></div>
                        <div class="progress">
                            <div class="bar"></div>
                        </div>
                        <div class="faint">Generating analysis…</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="pill">Analysis Result (from OpenAI)</span>
                        <button class="btn btn-light btn-sm" onclick="clearResult()">Clear</button>
                    </div>
                    <textarea id="resultBox" class="form-control" rows="16" placeholder="Click “Analyze with OpenAI” to populate..."
                        readonly></textarea>

                   {{-- Extras: tampil SETELAH ada hasil AI --}}
                    <div id="analysisExtras" class="d-none mt-3">

                        {{-- 💹 Trading Plan Table --}}
                        <h6 class="mb-2">Trading Plan Table</h6>
                        <div id="tradingPlanWrapper" class="mb-4 d-none">
                            <div class="table-responsive">
                                <table class="table table-sm ai-trading-plan align-middle mb-3">
                                    <thead>
                                        <tr>
                                            <th>Trading Style</th>
                                            <th>Trend Outlook</th>
                                            <th>Buy/Entry Zone</th>
                                            <th>Target Profit</th>
                                            <th>Stop Loss</th>
                                            <th>Indicators Used</th>
                                            <th>Strategy</th>
                                            <th>Analyst Note</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tradingPlanBody">
                                        {{-- diisi via JS --}}
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- ✅ Summary Table --}}
                        <h6 class="mb-2">Summary Table</h6>
                        <div class="table-responsive">
                            <table class="table table-sm ai-summary align-middle mb-3">
                                <thead>
                                    <tr>
                                        <th>Trading Style</th>
                                        <th>Entry Zone</th>
                                        <th>Target Zone</th>
                                        <th>Stop Loss</th>
                                        <th>Strategy</th>
                                    </tr>
                                </thead>
                                <tbody id="summaryTableBody">
                                    {{-- diisi via JS --}}
                                </tbody>
                            </table>
                        </div>

                    </div>

                </div>
            </div>

        </div>
    </div>
@endsection


@push('scripts')
<script>
window.escapeHtml = s => String(s||'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

/* ---------- NAV ---------- */
document.getElementById('aiSymbolForm')?.addEventListener('submit',e=>{
    e.preventDefault();
    const sym=(document.getElementById('aiSymbolInput').value||'').trim().toUpperCase();
    if(!sym)return;
    const url=@json(route('company.stock_analysis.show',['symbol'=>'___']));
    window.location.href=url.replace('___',encodeURIComponent(sym));
});
function presetSymbol(t){document.getElementById('aiSymbolInput').value=t;document.getElementById('aiSymbolForm').dispatchEvent(new Event('submit'));}

/* ---------- STATE ---------- */
function clearResult(){
    document.getElementById('resultBox').value='';
    document.getElementById('analysisExtras')?.classList.add('d-none');
    document.getElementById('tradingPlanWrapper').innerHTML='';
}
function setLoading(on){
    const btn=document.getElementById('analyzeBtn'),overlay=document.getElementById('resultOverlay');
    if(on){btn.disabled=true;btn.innerHTML='Analyzing… <span class="spinner"></span>';overlay.style.display='flex';}
    else{btn.disabled=false;btn.innerHTML='Analyze with OpenAI';overlay.style.display='none';}
}

/* ---------- MAIN ANALYZE ---------- */
async function analyzeNow(){
    const model=document.getElementById('model').value;
    const box=document.getElementById('resultBox');
    setLoading(true);
    try{
        const fd=new FormData();
        fd.append('model',model);
        const res=await fetch(@json(route('company.stock_analysis.analyze',['symbol'=>$sym])),{
            method:'POST',headers:{'X-CSRF-TOKEN':@json(csrf_token())},body:fd
        });
        const json=await res.json().catch(()=>({}));
        if(!json.ok){box.value='Error: '+(json.error||'Unknown');return;}
        const text=json.result||'(No result)';
        box.value=text;

        // === render bullet tables ===
        const tables=extractBulletTables(text);
        renderBulletTables(tables);

        // === render summary (tetap) ===
        const summaryRows=extractSummaryRows(text);
        if(summaryRows.length)renderSummaryFromRows(summaryRows);
        if(tables.length||summaryRows.length)document.getElementById('analysisExtras').classList.remove('d-none');
    }catch(e){
        box.value='Error: '+e.message;
    }finally{setLoading(false);}
}

/* ---------- PARSER UNTUK BULLET STYLE ---------- */
function extractBulletTables(md){
    const blocks=[];
    // perbaikan: toleransi baris kosong dan spasi sebelum bullet
    const regex=/^####\s*\d+\.\s*([^\n]+)\s*\n+([\s\S]*?)(?=\n####|\Z)/gm;
    let m;
    while((m=regex.exec(md))!==null){
        const title=m[1].trim();
        const body=m[2].trim();
        const lines=body.split(/\r?\n/).filter(l=>l.trim().startsWith('-'));
        const rows=[];
        lines.forEach(line=>{
            // cocokkan - **Key:** Value atau - Key: Value
            const mm=line.match(/^\s*-\s*(?:\*\*([^*]+)\*\*|([^:]+))\s*:\s*(.*)$/);
            if(mm){
                const key=(mm[1]||mm[2]||'').trim();
                const val=(mm[3]||'').trim();
                rows.push({key,val});
            }
        });
        if(rows.length)blocks.push({title,rows});
    }
    return blocks;
}

/* ---------- RENDER TABEL DARI BULLET ---------- */
function renderBulletTables(blocks){
    const wrap = document.getElementById('tradingPlanWrapper');
    if (!wrap) return;
    wrap.innerHTML = '';
    if (!blocks.length){
        wrap.classList.add('d-none');
        return;
    }

    // fungsi hapus tanda ** atau * di markdown
    const cleanMd = txt => txt.replace(/\*\*(.*?)\*\*/g, '$1').replace(/\*(.*?)\*/g, '$1');

    // fungsi untuk memberi badge warna sesuai tipe
    const badgeFor = title => {
        const t = title.toLowerCase();
        if (t.includes('swing')) return '<span class="badge text-bg-success">Swing Trading</span>';
        if (t.includes('day')) return '<span class="badge text-bg-info text-dark">Day Trading</span>';
        if (t.includes('scalp')) return '<span class="badge text-bg-secondary">Scalping</span>';
        return `<span class="badge text-bg-light">${escapeHtml(title)}</span>`;
    };

    blocks.forEach(block=>{
        const title = cleanMd(block.title);
        let html = `
        <h6 class="mt-4 mb-2 fw-bold">
            ${badgeFor(title)} <small class="text-muted">${escapeHtml(title)}</small>
        </h6>
        <div class="table-responsive mb-3">
            <table class="table table-sm table-bordered align-middle ai-trading-plan">
                <tbody>`;

        block.rows.forEach(r=>{
            html += `
                <tr>
                    <th style="width:220px">${escapeHtml(cleanMd(r.key))}</th>
                    <td>${escapeHtml(cleanMd(r.val))}</td>
                </tr>`;
        });

        html += `
                </tbody>
            </table>
        </div>`;
        wrap.insertAdjacentHTML('beforeend', html);
    });

    wrap.classList.remove('d-none');
}

/* ---------- PARSER SUMMARY ---------- */
function extractSummaryRows(md){
    const lines=md.split(/\r?\n/);
    let start=-1;
    for(let i=0;i<lines.length;i++){
        if(lines[i].startsWith('|')&&/trading\s*style/i.test(lines[i])){start=i;break;}
    }
    if(start<0)return[];
    const isSep=l=>/^\s*\|?\s*[:\-\—│\s|.]+$/.test(l.trim());
    const tableLines=[];
    for(let i=start;i<lines.length;i++){
        const s=lines[i].trim();
        if(s.startsWith('|')||isSep(s))tableLines.push(lines[i]);else break;
    }
    const kept=tableLines.filter(l=>l.trim().startsWith('|')&&!isSep(l));
    if(kept.length<2)return[];
    const rows=kept.map(l=>{
        const arr=l.split('|').map(x=>x.trim()).filter(Boolean);
        return arr;
    });
    const header=rows[0].map(h=>h.toLowerCase());
    const data=rows.slice(1);
    const idx={style:header.findIndex(h=>/style/.test(h)),entry:header.findIndex(h=>/entry/.test(h)),target:header.findIndex(h=>/target/.test(h)),stop:header.findIndex(h=>/stop/.test(h)),strategy:header.findIndex(h=>/strategy/.test(h))};
    return data.map(r=>({style:r[idx.style]||'',entry:r[idx.entry]||'',target:r[idx.target]||'',stop:r[idx.stop]||'',strategy:r[idx.strategy]||''}));
}

/* ---------- RENDER SUMMARY ---------- */
function renderSummaryFromRows(rows){
    const tb=document.getElementById('summaryTableBody');
    if(!tb)return;tb.innerHTML='';
    const badge={swing:'<span class="badge text-bg-success">Swing</span>',day:'<span class="badge text-bg-info text-dark">Day</span>',scalp:'<span class="badge text-bg-secondary">Scalp</span>',other:'<span class="badge text-bg-light">Other</span>'};
    const styleKey=s=>{
        const t=(s||'').toLowerCase();
        if(t.includes('swing'))return'swing';
        if(t.includes('day'))return'day';
        if(t.includes('scalp'))return'scalp';
        return'other';
    };
    const map={};
    rows.forEach(r=>map[styleKey(r.style)]=r);
    ['swing','day','scalp'].forEach(k=>{
        const r=map[k]||{entry:'',target:'',stop:'',strategy:''};
        tb.insertAdjacentHTML('beforeend',`<tr>
          <td>${badge[k]}</td>
          <td>${escapeHtml(r.entry)}</td>
          <td>${escapeHtml(r.target)}</td>
          <td>${escapeHtml(r.stop)}</td>
          <td>${escapeHtml(r.strategy)}</td>
        </tr>`);
    });
}
</script>
@endpush



