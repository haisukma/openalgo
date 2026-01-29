@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Dividend Calculator') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Dividend Calculator') }}</li>
@endsection

@section('content')
<div class="container" style="padding-top:30px;">
    <form id="dividendForm" class="no-loading">
        @csrf
        <div class="mb-3 position-relative">
            <label for="symbolSelect">Symbol</label>
            <input type="text" id="symbolSelect" name="symbol" class="form-control" placeholder="Insert symbol..." autocomplete="off" />
            <div id="symbolSuggestions" class="list-group position-absolute" style="z-index: 1050; max-height: 200px; overflow-y: auto; display: none; width: 100%;"></div>
        </div>

        <div class="row">
            <div class="col-md-3 mb-3">
                <label>Share Price (USD)</label>
                <input type="number" step="0.01" class="form-control" name="share_price" value="100" min="0" id="share_price" />
            </div>
            <div class="col-md-3 mb-3">
                <label>Number of Shares</label>
                <input type="number" class="form-control" name="shares" value="100" min="0" id="shares" />
            </div>
            <div class="col-md-3 mb-3">
                <label>Investment Amount (USD)</label>
                <input type="text" class="form-control" name="investment_amount" value="0" min="0" id="investment_amount" data-raw-value="0" />
                <small class="text-muted">Auto-calculated: Share Price × Shares</small>
            </div>
            <div class="col-md-3 mb-3">
                <label>Holding Period (years)</label>
                <input type="number" class="form-control" name="years" value="10" min="1" max="100" />
            </div>
        </div>

        <div class="row">
            <div class="col-md-3 mb-3">
                <label>Expected Dividend Yield (%)</label>
                <div class="input-group">
                    <input type="number" step="0.01" class="form-control" name="yield" value="5" min="0" max="100" id="dividend_yield" />
                    <button type="button" class="btn btn-outline-secondary" id="refreshYield" title="Refresh from stock data">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
                <div id="yieldSourceInfo" class="mt-1">
                    <small class="text-muted">Enter expected yield or select a symbol to auto-fill</small>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <label>Distribution Frequency</label>
                <select class="form-control" name="frequency">
                    <option value="1">Annually</option>
                    <option value="4">Quarterly</option>
                    <option value="12">Monthly</option>
                </select>
            </div>
            <div class="col-md-3 mb-3">
                <label>Annual Contribution (USD)</label>
                <input type="text" step="0.01" class="form-control" name="annual_contribution" value="0" min="0" id="annual_contribution" />
            </div>
            <div class="col-md-3 mb-3">
                <label>Dividend Tax Rate (%)</label>
                <input type="number" step="0.01" class="form-control" name="tax_rate" value="0" min="0" max="100" />
            </div>
        </div>

        <div class="row">
            <div class="col-md-3 mb-3">
                <label>Expected Annual Dividend Increase (%)</label>
                <input type="number" step="0.01" class="form-control" name="dividend_increase" value="0" min="0" max="100" />
            </div>
            <div class="col-md-3 mb-3">
                <label>Expected Annual Share Price Increase (%)</label>
                <input type="number" step="0.01" class="form-control" name="price_increase" value="0" min="0" max="100" />
            </div>
            <div class="col-md-3 mb-3">
                <label>Dividend Reinvestment (DRIP)</label>
                <select class="form-control" name="drip">
                    <option value="0">Without DRIP</option>
                    <option value="1">With DRIP</option>
                </select>
            </div>
            <div class="col-md-3 mb-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100" id="submitBtn">
                    <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                    Calculate Dividend
                </button>
            </div>
        </div>
    </form>

    <div id="result" class="mt-4" style="display:none;"></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const symbolInput = document.getElementById('symbolSelect');
    const suggestionBox = document.getElementById('symbolSuggestions');
    const form = document.getElementById('dividendForm');
    const resultDiv = document.getElementById('result');
    const submitBtn = document.getElementById('submitBtn');
    const spinner = submitBtn.querySelector('.spinner-border');
    const refreshYieldBtn = document.getElementById('refreshYield');
    const yieldSourceInfo = document.getElementById('yieldSourceInfo');
    
    const sharePriceInput = document.getElementById('share_price');
    const sharesInput = document.getElementById('shares');
    const investmentInput = document.getElementById('investment_amount');
    const annualContributionInput = document.getElementById('annual_contribution');
    const yieldInput = document.getElementById('dividend_yield');

    // ==================== FUNGSI FORMAT ANGKA ====================
    function formatNumberWithCommas(number, decimals = 2) {
        if (number === null || number === undefined || isNaN(number)) return '0.00';
        
        const num = parseFloat(number);
        if (num === 0) return '0.00';
        
        return num.toFixed(decimals).replace(/\d(?=(\d{3})+\.)/g, '$&,');
    }

    function parseNumberWithCommas(formattedString) {
        if (!formattedString) return 0;
        return parseFloat(formattedString.replace(/,/g, '')) || 0;
    }

    function formatCurrency(value, decimals = 2) {
        return '$' + formatNumberWithCommas(value, decimals);
    }

    // ==================== AUTO-CALCULATE INVESTMENT AMOUNT ====================
    function calculateInvestmentAmount() {
        const sharePrice = parseFloat(sharePriceInput.value) || 0;
        const shares = parseFloat(sharesInput.value) || 0;
        const currentInvestment = parseNumberWithCommas(investmentInput.value) || 0;
        
        // Hitung investment amount
        const calculatedInvestment = sharePrice * shares;
        
        // Update hanya jika investment input kosong atau 0 (belum diisi manual)
        if ((currentInvestment <= 0 || Math.abs(currentInvestment - calculatedInvestment) < 0.01) && 
            !investmentInput.hasAttribute('data-manual')) {
            investmentInput.value = formatNumberWithCommas(calculatedInvestment);
            investmentInput.dataset.rawValue = calculatedInvestment;
        }
    }
    
    // Event listeners untuk auto-calculate investment
    sharePriceInput.addEventListener('input', calculateInvestmentAmount);
    sharesInput.addEventListener('input', calculateInvestmentAmount);
    
    // Tandai jika user mengisi manual
    investmentInput.addEventListener('input', function() {
        const manualValue = parseNumberWithCommas(this.value) || 0;
        const calculatedValue = (parseFloat(sharePriceInput.value) || 0) * (parseFloat(sharesInput.value) || 0);
        
        // Jika nilai berbeda > $0.01 dari calculated, anggap manual input
        if (manualValue > 0 && Math.abs(manualValue - calculatedValue) > 0.01) {
            this.setAttribute('data-manual', 'true');
        } else {
            this.removeAttribute('data-manual');
        }
        
        // Format ulang saat user selesai mengetik
        if (this.value !== formatNumberWithCommas(manualValue)) {
            setTimeout(() => {
                this.value = formatNumberWithCommas(manualValue);
                this.dataset.rawValue = manualValue;
            }, 1000);
        }
    });

    // Format annual contribution input
    annualContributionInput.addEventListener('blur', function() {
        const value = parseNumberWithCommas(this.value) || 0;
        this.value = formatNumberWithCommas(value);
    });

    annualContributionInput.addEventListener('focus', function() {
        this.value = this.value.replace(/,/g, '');
    });
    
    // Hitung awal saat page load
    calculateInvestmentAmount();

    // ==================== SYMBOL SEARCH & AUTO-FILL ====================
    function debounce(func, delay) {
        let timeoutId;
        return function(...args) {
            if (timeoutId) clearTimeout(timeoutId);
            timeoutId = setTimeout(() => func.apply(this, args), delay);
        };
    }

    async function fetchSymbols(query) {
        if (!query || query.length < 1) {
            suggestionBox.style.display = 'none';
            suggestionBox.innerHTML = '';
            return;
        }
        try {
            const url = new URL("{{ route('dividend.symbols.search') }}", window.location.origin);
            url.searchParams.set('q', query);
            const res = await fetch(url);
            if (!res.ok) throw new Error('Failed to fetch symbols');
            const data = await res.json();

            if (!Array.isArray(data) || data.length === 0) {
                suggestionBox.style.display = 'none';
                suggestionBox.innerHTML = '';
                return;
            }

            suggestionBox.innerHTML = '';
            data.forEach(item => {
                const option = document.createElement('button');
                option.type = 'button';
                option.className = 'list-group-item list-group-item-action';
                option.textContent = `${item.symbol} - ${item.name}`;
                option.dataset.value = item.symbol;
                option.dataset.name = item.name;

                option.addEventListener('click', () => {
                    handleSymbolSelection(option.dataset.value, option.dataset.name);
                });
                suggestionBox.appendChild(option);
            });
            suggestionBox.style.display = 'block';
        } catch (error) {
            console.error('Error fetching symbols:', error);
            suggestionBox.style.display = 'none';
            suggestionBox.innerHTML = '';
        }
    }

    // ==================== HANDLE SYMBOL SELECTION ====================
    async function handleSymbolSelection(symbol, symbolName) {
        console.log('🎯 Selected symbol:', symbol, '-', symbolName);
        
        symbolInput.value = symbol;
        suggestionBox.style.display = 'none';

        // Set loading state
        sharePriceInput.value = '';
        sharePriceInput.placeholder = 'Loading price...';
        yieldInput.value = '';
        yieldInput.placeholder = 'Calculating yield...';
        updateYieldSourceInfo('⏳ Fetching stock data from Finnhub...', 'info');
        
        if (!investmentInput.hasAttribute('data-manual')) {
            investmentInput.value = '';
            investmentInput.placeholder = 'Calculating...';
        }

        try {
            console.log('📡 Calling stock-snapshot endpoint for:', symbol);
            
            const response = await fetch(`/dividend/stock-snapshot?ticker=${encodeURIComponent(symbol)}`);
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const data = await response.json();
            console.log('📊 Snapshot API Response:', data);
            
            if (data.success && data.data) {
                const snapshot = data.data;
                const yieldValue = snapshot.dividend_yield;
                const source = snapshot.yield_source || 'unknown';
                const hasDividendData = snapshot.has_dividend_data || false;
                
                console.log('📈 Yield Analysis:', {
                    value: yieldValue,
                    source: source,
                    hasDividendData: hasDividendData,
                    price: snapshot.price
                });
                
                // 1. Fill Share Price
                if (snapshot.price && snapshot.price > 0) {
                    sharePriceInput.value = parseFloat(snapshot.price).toFixed(2);
                    console.log('✅ Price filled:', snapshot.price, 'USD');
                } else {
                    console.warn('⚠️ Invalid price:', snapshot.price);
                    sharePriceInput.value = '';
                    sharePriceInput.placeholder = 'Enter price manually';
                }
                
                // 2. Fill Dividend Yield dengan logika yang komprehensif
                if (yieldValue !== null && yieldValue !== undefined && !isNaN(yieldValue)) {
                    // Finnhub return dalam persen (0.55 untuk 0.55%)
                    // Historical calculation juga dalam persen
                    const displayYield = parseFloat(yieldValue);
                    yieldInput.value = displayYield.toFixed(2);
                    
                    // Set styling dan info berdasarkan source
                    const sourceConfig = {
                        'finnhub': {
                            badge: 'bg-success',
                            text: 'Official data from Finnhub',
                            note: hasDividendData ? 'Real-time dividend yield' : 'Stock pays no dividend (0%)',
                            color: 'success'
                        },
                        'historical_calculation': {
                            badge: 'bg-info',
                            text: 'Calculated from dividend history',
                            note: 'Based on 12-month dividend payments',
                            color: 'info'
                        },
                        'database': {
                            badge: 'bg-secondary',
                            text: 'Data from database',
                            note: 'Stored company information',
                            color: 'secondary'
                        },
                        'smart_default': {
                            badge: 'bg-warning',
                            text: 'Estimated yield',
                            note: 'Based on stock sector analysis',
                            color: 'warning'
                        },
                        'default': {
                            badge: 'bg-warning',
                            text: 'Default value',
                            note: 'No dividend data available',
                            color: 'warning'
                        }
                    };
                    
                    const config = sourceConfig[source] || sourceConfig['default'];
                    
                    // Update input attributes dan styling
                    yieldInput.setAttribute('data-source', source);
                    
                    if (source === 'smart_default' || source === 'default') {
                        yieldInput.setAttribute('data-estimated', 'true');
                    } else {
                        yieldInput.removeAttribute('data-estimated');
                    }
                    
                    // Apply styling berdasarkan source
                    applyYieldInputStyle(source, yieldValue);
                    
                    // Update info display
                    updateYieldSourceInfo(
                        `<span class="badge ${config.badge} me-2">${source}</span>
                         <span class="text-${config.color}">
                             ${config.text}: <strong>${displayYield.toFixed(2)}%</strong>
                         </span>
                         ${config.note ? `<br><small class="text-muted">${config.note}</small>` : ''}`,
                        config.color
                    );
                    
                    console.log(`✅ Yield filled (${source}):`, displayYield, '%');
                    
                } else {
                    console.error('❌ Invalid yield value:', yieldValue);
                    setFallbackYield('Invalid yield data received from API');
                }
                
                // 3. Auto-calculate Investment Amount
                if (snapshot.price && snapshot.price > 0) {
                    const shares = parseFloat(sharesInput.value) || 100;
                    const investment = snapshot.price * shares;
                    
                    if (!investmentInput.hasAttribute('data-manual')) {
                        investmentInput.value = formatNumberWithCommas(investment);
                        investmentInput.dataset.rawValue = investment;
                        investmentInput.removeAttribute('data-manual');
                    }
                    console.log('💰 Investment calculated:', investment.toFixed(2), 'USD');
                }
                
            } else {
                console.error('❌ API not successful:', data.message);
                throw new Error(data.message || 'Failed to fetch stock data');
            }
            
        } catch (error) {
            console.error('💥 Error in handleSymbolSelection:', error);
            
            // Fallback: try to get just the price
            try {
                const priceResponse = await fetch(`/dividend/stock-price?ticker=${encodeURIComponent(symbol)}`);
                const priceData = await priceResponse.json();
                
                if (priceData.success && priceData.price) {
                    sharePriceInput.value = priceData.price.toFixed(2);
                    calculateInvestmentAmount();
                }
            } catch (priceError) {
                console.error('Price fallback also failed:', priceError);
            }
            
            setFallbackYield('Error: ' + error.message);
            
        } finally {
            // Clear placeholders
            sharePriceInput.placeholder = '';
            yieldInput.placeholder = '';
            investmentInput.placeholder = '';
        }
    }

    // ==================== HELPER FUNCTIONS ====================
    function updateYieldSourceInfo(message, type = 'secondary') {
        yieldSourceInfo.innerHTML = message;
        yieldSourceInfo.className = `mt-1 text-${type}`;
    }

    function setFallbackYield(reason) {
        console.warn('🔄 Setting fallback yield:', reason);
        yieldInput.value = '3.00';
        yieldInput.setAttribute('data-source', 'error_fallback');
        yieldInput.setAttribute('data-estimated', 'true');
        applyYieldInputStyle('error_fallback', 3.00);
        
        updateYieldSourceInfo(
            `<span class="badge bg-danger me-2">Error</span>
             <span class="text-danger">${reason}</span>
             <br><small class="text-muted">Using default 3% yield. Adjust manually if needed.</small>`,
            'danger'
        );
    }

    function applyYieldInputStyle(source, value) {
        // Reset semua styles
        yieldInput.classList.remove(
            'border-success', 'bg-success-subtle',
            'border-info', 'bg-info-subtle',
            'border-warning', 'bg-warning-subtle',
            'border-danger', 'bg-danger-subtle'
        );
        
        // Apply style berdasarkan source dan value
        if (value === 0 || value === '0') {
            yieldInput.classList.add('border-secondary', 'bg-secondary-subtle');
        } else if (source === 'finnhub') {
            yieldInput.classList.add('border-success', 'bg-success-subtle');
        } else if (source === 'historical_calculation') {
            yieldInput.classList.add('border-info', 'bg-info-subtle');
        } else if (source === 'smart_default' || source === 'default') {
            yieldInput.classList.add('border-warning', 'bg-warning-subtle');
        } else if (source === 'error_fallback') {
            yieldInput.classList.add('border-danger', 'bg-danger-subtle');
        }
    }

    // ==================== REFRESH YIELD BUTTON ====================
    refreshYieldBtn.addEventListener('click', async function() {
        if (!symbolInput.value) {
            alert('Please select a symbol first');
            return;
        }
        
        this.disabled = true;
        const originalIcon = this.innerHTML;
        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        
        try {
            // Cari nama simbol dari suggestion jika ada
            const symbolName = document.querySelector(`#symbolSuggestions button[data-value="${symbolInput.value}"]`)?.dataset.name || symbolInput.value;
            await handleSymbolSelection(symbolInput.value, symbolName);
        } finally {
            this.disabled = false;
            this.innerHTML = originalIcon;
        }
    });

    // ==================== EVENT LISTENERS ====================
    symbolInput.addEventListener('input', debounce(function(e) {
        fetchSymbols(e.target.value);
    }, 300));

    document.addEventListener('click', function(e) {
        if (!symbolInput.contains(e.target) && !suggestionBox.contains(e.target)) {
            suggestionBox.style.display = 'none';
        }
    });

    // ==================== CALCULATE DIVIDEND ====================
    async function calculateDividend() {
        submitBtn.disabled = true;
        spinner.classList.remove('d-none');
        
        const formData = new FormData(form);
        const bodyData = {};
        formData.forEach((value, key) => {
            // Parse nilai dengan koma untuk input yang relevan
            if (key === 'investment_amount' || key === 'annual_contribution') {
                bodyData[key] = parseNumberWithCommas(value);
            } else {
                bodyData[key] = value;
            }
        });

        try {
            const res = await fetch("{{ route('dividend.calculate') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify(bodyData),
            });

            if (!res.ok) throw new Error(`Server error: ${res.status}`);

            const data = await res.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Calculation failed');
            }

            // Build result HTML dengan informasi lengkap
            const investmentAmount = parseFloat(data.investment_amount || 0);
            const totalShares = parseFloat(bodyData.shares || 0);
            
            let html = `
                <div class="card mb-4">
                    <div class="card-header text-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><i class="fas fa-chart-line me-2"></i>Dividend Calculation Results</h4>
                        <span class="badge bg-light text-primary fs-6">${bodyData.symbol || 'No Symbol'}</span>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="card border-info h-100">
                                    <div class="card-body text-center">
                                        <h6 class="text-muted mb-2"><i class="fas fa-dollar-sign me-1"></i>Investment Amount</h6>
                                        <h3 class="text-info fw-bold">${formatCurrency(investmentAmount)}</h3>
                                        <small class="text-muted">Initial investment value</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card border-success h-100">
                                    <div class="card-body text-center">
                                        <h6 class="text-muted mb-2"><i class="fas fa-coins me-1"></i>Annual Dividend/Share</h6>
                                        <h3 class="text-success fw-bold">${formatCurrency(data.annual_dividend_per_share || 0)}</h3>
                                        <small class="text-muted">Based on current share price</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card ${bodyData.yield == 0 ? 'border-secondary' : 'border-warning'} h-100">
                                    <div class="card-body text-center">
                                        <h6 class="text-muted mb-2"><i class="fas fa-percentage me-1"></i>Dividend Yield</h6>
                                        <h3 class="${bodyData.yield == 0 ? 'text-secondary' : 'text-warning'} fw-bold">${bodyData.yield || '0.00'}%</h3>
                                        <small class="text-muted">
                                            ${yieldInput.getAttribute('data-source') ? 'Source: ' + yieldInput.getAttribute('data-source') : 'Manual input'}
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card border-primary h-100">
                                    <div class="card-body text-center">
                                        <h6 class="text-muted mb-2"><i class="fas fa-chart-bar me-1"></i>Total Shares</h6>
                                        <h3 class="text-primary fw-bold">${formatNumberWithCommas(totalShares, 0)}</h3>
                                        <small class="text-muted">Number of shares owned</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h6 class="text-muted">Frequency</h6>
                                        <h5 class="fw-bold">${data.frequency == 1 ? 'Annual' : data.frequency == 4 ? 'Quarterly' : 'Monthly'}</h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h6 class="text-muted">Holding Period</h6>
                                        <h5 class="fw-bold">${bodyData.years || 0} years</h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h6 class="text-muted">DRIP</h6>
                                        <h5 class="fw-bold">${bodyData.drip == 1 ? 'Enabled' : 'Disabled'}</h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h6 class="text-muted">Tax Rate</h6>
                                        <h5 class="fw-bold">${bodyData.tax_rate || 0}%</h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header text-white">
                        <h4 class="mb-0"><i class="fas fa-table me-2"></i>Yearly Projection</h4>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center">Year</th>
                                        <th class="text-end">Share Price</th>
                                        <th class="text-end">Shares Owned</th>
                                        <th class="text-end">Dividend/Share<br><small class="text-muted">(Annual)</small></th>
                                        ${data.frequency > 1 ? 
                                            `<th class="text-end">Dividend/Share<br><small class="text-muted">(Per Period)</small></th>` : 
                                            ''
                                        }
                                        <th class="text-end">Total Dividend<br><small class="text-muted">(Gross)</small></th>
                                        <th class="text-end">Total Dividend<br><small class="text-muted">(Net)</small></th>
                                        ${data.frequency > 1 ? 
                                            `<th class="text-end">Per Period<br><small class="text-muted">(Net)</small></th>` : 
                                            ''
                                        }
                                    </tr>
                                </thead>
                                <tbody>
            `;

            (data.table || []).forEach(row => {
                html += `
                    <tr>
                        <td class="text-center fw-bold">${row.year ?? ''}</td>
                        <td class="text-end">${formatCurrency(row.share_price || 0)}</td>
                        <td class="text-end">${formatNumberWithCommas(row.shares_owned || 0, 2)}</td>
                        <td class="text-end">${formatCurrency(row.annual_dividend_per_share || 0)}</td>
                        ${data.frequency > 1 ? 
                            `<td class="text-end">${formatCurrency(row.period_dividend_per_share || 0, 4)}</td>` : 
                            ''
                        }
                        <td class="text-end">${formatCurrency(row.annual_dividend_total_gross || 0)}</td>
                        <td class="text-end text-success fw-bold">${formatCurrency(row.annual_dividend_total_net || 0)}</td>
                        ${data.frequency > 1 ? 
                            `<td class="text-end">${formatCurrency(row.period_dividend_total_net || 0)}</td>` : 
                            ''
                        }
                    </tr>
                `;
            });

            // Calculate totals
            const totalDividendNet = (data.table || []).reduce((sum, row) => {
                const amount = parseFloat((row.annual_dividend_total_net || '0').replace('$', '').replace(/,/g, '')) || 0;
                return sum + amount;
            }, 0);

            const totalDividendGross = (data.table || []).reduce((sum, row) => {
                const amount = parseFloat((row.annual_dividend_total_gross || '0').replace('$', '').replace(/,/g, '')) || 0;
                return sum + amount;
            }, 0);

            const colspanMain = data.frequency > 1 ? '5' : '4';
            
            html += `
                                </tbody>
                                <tfoot class="table-active">
                                    <tr>
                                        <td colspan="${colspanMain}" class="text-end fw-bold">Total Investment:</td>
                                        <td class="text-end fw-bold">${formatCurrency(investmentAmount)}</td>
                                        <td colspan="2" class="text-end fw-bold">Summary:</td>
                                    </tr>
                                    <tr>
                                        <td colspan="${colspanMain}" class="text-end">Total Dividends (Gross):</td>
                                        <td class="text-end">${formatCurrency(totalDividendGross)}</td>
                                        <td colspan="2" class="text-end"></td>
                                    </tr>
                                    <tr>
                                        <td colspan="${colspanMain}" class="text-end">Total Dividends (Net):</td>
                                        <td class="text-end text-success fw-bold">${formatCurrency(totalDividendNet)}</td>
                                        <td colspan="2" class="text-end">
                                            <span class="badge ${totalDividendNet > investmentAmount ? 'bg-success' : 'bg-info'}">
                                                Return: ${((totalDividendNet / investmentAmount) * 100).toFixed(1)}%
                                            </span>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        
                        <div class="p-3 border-top">
                            <div class="alert alert-light mb-0">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6><i class="fas fa-info-circle me-2"></i>Calculation Notes</h6>
                                        <ul class="mb-0">
                                            <li>Values are projected estimates. Actual results may vary.</li>
                                            ${bodyData.tax_rate > 0 ? 
                                                `<li>Tax rate applied: <strong>${bodyData.tax_rate}%</strong></li>` : 
                                                '<li>No tax applied to dividends</li>'
                                            }
                                            ${bodyData.dividend_increase > 0 ? 
                                                `<li>Dividend growth: <strong>${bodyData.dividend_increase}% annually</strong></li>` : 
                                                ''
                                            }
                                            ${bodyData.price_increase > 0 ? 
                                                `<li>Share price growth: <strong>${bodyData.price_increase}% annually</strong></li>` : 
                                                ''
                                            }
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <h6><i class="fas fa-calculator me-2"></i>Assumptions</h6>
                                        <ul class="mb-0">
                                            ${bodyData.annual_contribution > 0 ? 
                                                `<li>Annual contribution: <strong>${formatCurrency(bodyData.annual_contribution)}</strong></li>` : 
                                                '<li>No additional contributions</li>'
                                            }
                                            <li>DRIP: <strong>${bodyData.drip == 1 ? 'Enabled' : 'Disabled'}</strong></li>
                                            <li>Frequency: <strong>${data.frequency == 1 ? 'Annual' : data.frequency == 4 ? 'Quarterly' : 'Monthly'}</strong></li>
                                            <li>All calculations in USD</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            resultDiv.innerHTML = html;
            resultDiv.style.display = 'block';
            
            // Scroll ke hasil
            resultDiv.scrollIntoView({ behavior: 'smooth', block: 'start' });
            
        } catch (err) {
            resultDiv.innerHTML = `
                <div class="alert alert-danger">
                    <h5><i class="fas fa-exclamation-triangle me-2"></i>Calculation Error</h5>
                    <p>${err.message || 'An unexpected error occurred. Please try again.'}</p>
                    <small class="text-muted">Check console for more details.</small>
                </div>
            `;
            resultDiv.style.display = 'block';
            console.error('Dividend calculation error:', err);
        } finally {
            submitBtn.disabled = false;
            spinner.classList.add('d-none');
        }
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        calculateDividend();
    });
    
    // Clear manual flag saat form di-reset
    form.addEventListener('reset', function() {
        investmentInput.removeAttribute('data-manual');
        setTimeout(calculateInvestmentAmount, 100);
    });
});
</script>

<style>
/* Additional Styles */
#symbolSuggestions {
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    background-color: white;
}

#symbolSuggestions button:hover {
    background-color: #f8f9fa;
    color: #0d6efd;
}

/* Table styling */
#result .table {
    font-size: 0.9rem;
}

#result .table thead th {
    background-color: #f8f9fa;
    font-weight: 600;
    vertical-align: middle;
    white-space: nowrap;
}

#result .table tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
}

#result .table tfoot td {
    font-weight: 600;
    background-color: #f8f9fa;
}

#result .card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border: none;
    border-radius: 0.5rem;
}

/* Styling untuk yield input berdasarkan source */
#dividend_yield.border-success {
    border: 2px solid #198754 !important;
}

#dividend_yield.bg-success-subtle {
    background-color: rgba(25, 135, 84, 0.1) !important;
}

#dividend_yield.border-info {
    border: 2px solid #0dcaf0 !important;
}

#dividend_yield.bg-info-subtle {
    background-color: rgba(13, 202, 240, 0.1) !important;
}

#dividend_yield.border-warning {
    border: 2px solid #ffc107 !important;
}

#dividend_yield.bg-warning-subtle {
    background-color: rgba(255, 193, 7, 0.1) !important;
}

#dividend_yield.border-danger {
    border: 2px solid #dc3545 !important;
}

#dividend_yield.bg-danger-subtle {
    background-color: rgba(220, 53, 69, 0.1) !important;
}

#dividend_yield.border-secondary {
    border: 2px solid #6c757d !important;
}

#dividend_yield.bg-secondary-subtle {
    background-color: rgba(108, 117, 125, 0.1) !important;
}

/* Badge styling */
.badge {
    font-size: 0.7em;
    padding: 0.3em 0.6em;
    font-weight: 600;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    #yieldSourceInfo {
        font-size: 0.8rem;
    }
    
    #result .card h3 {
        font-size: 1.5rem;
    }
    
    #result .table {
        font-size: 0.8rem;
    }
    
    #result .table th,
    #result .table td {
        padding: 0.5rem;
    }
}

/* Loading animation */
.fa-spinner {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Input formatting */
#investment_amount.formatted,
#annual_contribution.formatted {
    text-align: right;
    font-family: monospace;
    font-weight: 500;
}
</style>
@endsection