@extends('layouts.app')

@section('page-title')
    <h2>{{ __('Dividend Yield Calculator') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Dividend Yield Calculator') }}</li>
@endsection

@section('content')
<div class="container py-4" style="padding-top:30px;">
    <!-- Premium Banner -->
    <!-- <div class="alert alert-success mb-4" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none; color: white;">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-1"><i class="fas fa-crown me-2"></i> Confident Investing Starts with Premium</h4>
                <p class="mb-0">Get 70% OFF on premium features</p>
            </div>
            <button class="btn btn-light btn-sm">Upgrade Now</button>
        </div>
    </div> -->

    <!-- Calculator Description -->
    <p class="text-muted mb-4">
        Companies pay dividends on a per-share basis. Dividend yield is a percentage
        that shows annual dividend payout relative to the share price as a percentage.
        It offers a way to understand dividends as a proportion of your investment and
        to compare dividend stocks.
    </p>

    <div class="row">
    <div class="cf-turnstile"
     data-sitekey="{{ config('services.turnstile.site_key') }}">
</div>
        <!-- LEFT: Calculator Form -->
        <div class="col-md-7">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Calculator</h5>
                    <!-- <span class="badge bg-success">70% OFF</span> -->
                </div>
                <div class="card-body">
                    <form id="dividendForm" class="no-loading" autocomplete="off">
                        @csrf
                        
                        <!-- Symbol Input with Auto-fill -->
                        <div class="mb-4 position-relative">
                            <label for="symbolInput" class="form-label fw-bold">
                                <i class="fas fa-search me-1"></i> Search Stock Symbol
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-chart-line"></i></span>
                                <input type="text" id="symbolInput" name="symbol" 
                                       class="form-control form-control-lg" 
                                       placeholder="Enter stock symbol (e.g., AAPL, MSFT, TSLA)" 
                                       required>
                                <button type="button" id="quickCalculateBtn" class="btn btn-primary">
                                    <i class="fas fa-bolt me-1"></i> Auto Fill
                                </button>
                            </div>
                            <small class="text-muted mt-1 d-block">
                                <i class="fas fa-info-circle me-1"></i> Enter symbol to auto-fill dividend data and share price
                            </small>
                            
                            <!-- Company Name Display -->
                            <div id="companyInfo" class="mt-2" style="display: none;">
                                <div class="alert alert-light border d-flex align-items-center py-2">
                                    <i class="fas fa-building text-primary me-2"></i>
                                    <span id="companyName" class="fw-bold"></span>
                                    <span id="companyCurrency" class="ms-2 badge bg-info"></span>
                                </div>
                            </div>
                            
                            <!-- Symbol Suggestions -->
                            <div id="symbolSuggestions" class="list-group position-absolute w-100" 
                                 style="z-index:1050; max-height:300px; overflow-y:auto; display:none; margin-top:2px;"></div>
                        </div>

                        <!-- Dividend Amount (Auto-filled) -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                <i class="fas fa-money-bill-wave me-1"></i> Dividend Amount
                                <span id="dividendStatus" class="badge bg-secondary ms-2">Auto-fill</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" id="currencySymbol">$</span>
                                <input type="number" step="0.0001" class="form-control" 
                                       id="dividendAmount" name="dividend_amount" 
                                       placeholder="Will auto-fill from API" required>
                                <button type="button" id="refreshDividendBtn" class="btn btn-outline-secondary" 
                                        title="Refresh dividend data">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                            <div class="mt-1">
                                <small id="dividendInfo" class="text-muted">
                                    <i class="far fa-calendar me-1"></i>
                                    Last dividend: <span id="lastDividendDate">N/A</span>
                                </small>
                            </div>
                        </div>

                        <!-- Distribution Frequency -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                <i class="fas fa-calendar-alt me-1"></i> Distribution Frequency
                                <span id="frequencyStatus" class="badge bg-info ms-2">Auto-detected</span>
                            </label>
                            <select class="form-select" id="dividendFrequency" name="dividend_frequency" required>
                                <option value="1">Annually (1x per year)</option>
                                <option value="2">Semi-Annually (2x per year)</option>
                                <option value="4" selected>Quarterly (4x per year)</option>
                                <option value="12">Monthly (12x per year)</option>
                            </select>
                            <small class="text-muted mt-1 d-block">
                                <i class="fas fa-lightbulb me-1"></i> Frequency is auto-detected from dividend history
                            </small>
                        </div>

                        <!-- Share Price (Auto-filled) -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                <i class="fas fa-chart-line me-1"></i> Current Share Price
                                <span id="priceStatus" class="badge bg-success ms-2">Live</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" id="priceCurrency">$</span>
                                <input type="number" step="0.01" class="form-control" 
                                       id="sharePrice" name="share_price" 
                                       placeholder="Will auto-fill with real-time price" required>
                                <button type="button" id="refreshPriceBtn" class="btn btn-outline-secondary" 
                                        title="Refresh price">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                            <div class="mt-1">
                                <small id="priceInfo" class="text-muted">
                                    <i class="fas fa-clock me-1"></i>
                                    Updated: <span id="priceTimestamp">Just now</span>
                                </small>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-grid gap-2 d-md-flex justify-content-md-between">
                            <button type="submit" class="btn btn-primary btn-lg px-5">
                                <i class="fas fa-calculator me-2"></i> Calculate Dividend Yield
                            </button>
                            <button type="button" id="resetBtn" class="btn btn-outline-secondary">
                                <i class="fas fa-redo me-1"></i> Reset Calculator
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Auto-calculation Preview -->
            <div id="autoCalculationPreview" class="card border-primary mb-4" style="display: none;">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-robot me-2"></i> Auto-calculation Preview
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-6 mb-3">
                            <div class="p-3 bg-light rounded">
                                <small class="text-muted d-block">Annual Dividend</small>
                                <h4 id="previewAnnualDividend" class="fw-bold text-primary mb-0">$0.00</h4>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="p-3 bg-light rounded">
                                <small class="text-muted d-block">Dividend Yield</small>
                                <h4 id="previewDividendYield" class="fw-bold text-success mb-0">0.00%</h4>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        This is an auto-calculation based on the latest available data.
                        Click "Calculate Dividend Yield" for detailed results.
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT: Formula and Info -->
        <div class="col-md-5">
            <!-- Formula Box -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 text-orange">
                        <i class="fas fa-calculator me-2"></i> Dividend Yield Formula
                    </h5>
                </div>
                <div class="card-body">
                    <p class="mb-3">
                        Dividend Yield is calculated by multiplying the dividend amount by
                        distribution frequency, divided by share price.
                    </p>
                    <div class="text-center p-3 bg-light rounded">
                        <div class="mb-2">
                            <span class="h5"><u><strong>Dividend Amount × Frequency</strong></u></span>
                        </div>
                        <div class="mb-2">
                            <span class="h5"><strong>Share Price</strong></span>
                        </div>
                        <div class="h3 text-primary mt-3">= <strong>Dividend Yield</strong></div>
                        <div class="mt-4 text-muted">
                            <i class="fas fa-percentage"></i> Expressed as percentage
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Tips -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-lightbulb me-2"></i> Quick Tips
                    </h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex">
                            <i class="fas fa-check text-success me-2 mt-1"></i>
                            <span>Higher dividend yield doesn't always mean better investment</span>
                        </li>
                        <li class="list-group-item d-flex">
                            <i class="fas fa-check text-success me-2 mt-1"></i>
                            <span>Check dividend history for consistency</span>
                        </li>
                        <li class="list-group-item d-flex">
                            <i class="fas fa-check text-success me-2 mt-1"></i>
                            <span>Consider dividend growth rate over time</span>
                        </li>
                        <li class="list-group-item d-flex">
                            <i class="fas fa-check text-success me-2 mt-1"></i>
                            <span>Look for sustainable payout ratios</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Loading Indicator -->
            <div id="loadingIndicator" class="text-center" style="display: none;">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2 text-muted">Fetching stock data...</p>
            </div>
        </div>
    </div>

    <!-- Results Section -->
    <div id="resultSection" class="mt-4" style="display: none;">
        <div class="card shadow-sm border-primary">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i> Calculation Results</h5>
                <button type="button" class="btn btn-sm btn-light" onclick="window.print()">
                    <i class="fas fa-print me-1"></i> Print
                </button>
            </div>
            <div class="card-body">
                <div id="resultContent"></div>
            </div>
        </div>
    </div>

    <!-- Error Alert -->
    <div id="errorAlert" class="alert alert-danger mt-3" style="display: none;">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <span id="errorMessage"></span>
    </div>
</div>

<!-- Success Modal -->
<div class="modal fade" id="successModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-check-circle me-2"></i> Calculation Complete</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3">
                    <i class="fas fa-chart-line fa-3x text-success mb-3"></i>
                    <h4 id="modalSymbol" class="mb-2"></h4>
                    <p class="text-muted">Dividend Yield Calculation Result</p>
                </div>
                <div id="modalContent"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .text-orange { color: #f97316 !important; }
    .card-header { border-bottom: 2px solid #f0f0f0; }
    .form-control-lg { border-radius: 10px !important; }
    .input-group-text { background-color: #f8f9fa; }
    
    #symbolSuggestions {
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        border-radius: 8px;
        border: 1px solid #dee2e6;
    }
    
    #symbolSuggestions .list-group-item {
        border: none;
        border-bottom: 1px solid #f0f0f0;
        padding: 10px 15px;
        cursor: pointer;
    }
    
    #symbolSuggestions .list-group-item:hover {
        background-color: #f8f9fa;
    }
    
    #symbolSuggestions .list-group-item:last-child {
        border-bottom: none;
    }
    
    .badge {
        font-size: 0.7em;
        padding: 4px 8px;
    }
    
    .form-label {
        font-weight: 600;
        margin-bottom: 8px;
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Dividend Yield Calculator Initialized');
    
    // ============================================
    // ELEMENT REFERENCES
    // ============================================
    const symbolInput = document.getElementById('symbolInput');
    const suggestionBox = document.getElementById('symbolSuggestions');
    const form = document.getElementById('dividendForm');
    const resultSection = document.getElementById('resultSection');
    const resultContent = document.getElementById('resultContent');
    const errorAlert = document.getElementById('errorAlert');
    const errorMessage = document.getElementById('errorMessage');
    const loadingIndicator = document.getElementById('loadingIndicator');
    const companyInfo = document.getElementById('companyInfo');
    const companyName = document.getElementById('companyName');
    const companyCurrency = document.getElementById('companyCurrency');
    const autoCalculationPreview = document.getElementById('autoCalculationPreview');
    const quickCalculateBtn = document.getElementById('quickCalculateBtn');
    const refreshDividendBtn = document.getElementById('refreshDividendBtn');
    const refreshPriceBtn = document.getElementById('refreshPriceBtn');
    const resetBtn = document.getElementById('resetBtn');
    
    // Input fields
    const dividendAmount = document.getElementById('dividendAmount');
    const sharePrice = document.getElementById('sharePrice');
    const dividendFrequency = document.getElementById('dividendFrequency');
    
    // Info displays
    const dividendStatus = document.getElementById('dividendStatus');
    const frequencyStatus = document.getElementById('frequencyStatus');
    const priceStatus = document.getElementById('priceStatus');
    const lastDividendDate = document.getElementById('lastDividendDate');
    const priceTimestamp = document.getElementById('priceTimestamp');
    const dividendInfo = document.getElementById('dividendInfo');
    const priceInfo = document.getElementById('priceInfo');
    const currencySymbol = document.getElementById('currencySymbol');
    const priceCurrency = document.getElementById('priceCurrency');
    
    // Preview elements
    const previewAnnualDividend = document.getElementById('previewAnnualDividend');
    const previewDividendYield = document.getElementById('previewDividendYield');
    
    // ============================================
    // STATE MANAGEMENT
    // ============================================
    let currentSymbol = '';
    let previousSymbol = '';
    let isFetching = false;
    
    // CSRF Token
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    
    // ============================================
    // CORE FUNCTIONS - CLEAR CACHE SYSTEM
    // ============================================
    
    /**
     * 1. CLEAR DIVIDEND CACHE - Fungsi utama untuk membersihkan cache
     */
    function clearDividendCache() {
        console.log('🗑️ CLEARING DIVIDEND CACHE...');
        
        // 1. Reset dividend amount field
        dividendAmount.value = '';
        dividendAmount.placeholder = 'Enter stock symbol first';
        
        // 2. Reset dividend status indicator
        dividendStatus.className = 'badge bg-secondary ms-2';
        dividendStatus.textContent = 'Auto-fill';
        
        // 3. Reset dividend info
        lastDividendDate.textContent = 'N/A';
        dividendInfo.style.opacity = '0.6';
        
        // 4. Reset frequency to default
        dividendFrequency.value = '4';
        frequencyStatus.className = 'badge bg-secondary ms-2';
        frequencyStatus.textContent = 'Select symbol';
        
        // 5. Reset share price
        sharePrice.value = '';
        sharePrice.placeholder = 'Enter stock symbol first';
        priceStatus.className = 'badge bg-secondary ms-2';
        priceStatus.textContent = 'Live';
        priceTimestamp.textContent = 'Waiting...';
        priceInfo.style.opacity = '0.6';
        
        // 6. Reset currency symbols
        currencySymbol.textContent = '$';
        priceCurrency.textContent = '$';
        
        // 7. Hide auto-calculation preview
        autoCalculationPreview.style.display = 'none';
        previewAnnualDividend.textContent = '$0.00';
        previewDividendYield.textContent = '0.00%';
        
        // 8. Hide company info
        companyInfo.style.display = 'none';
        companyName.textContent = '';
        companyCurrency.textContent = '';
        
        // 9. Hide previous results
        resultSection.style.display = 'none';
        resultContent.innerHTML = '';
        
        console.log('✅ DIVIDEND CACHE CLEARED');
    }
    
    /**
     * 2. CHECK SYMBOL CHANGE - Deteksi perubahan symbol
     */
    function checkSymbolChange(newSymbol) {
        const normalizedNewSymbol = newSymbol.trim().toUpperCase();
        
        // Jika input dikosongkan
        if (!normalizedNewSymbol || normalizedNewSymbol === '') {
            console.log('📝 Input cleared, clearing all cache');
            clearDividendCache();
            previousSymbol = '';
            currentSymbol = '';
            return true;
        }
        
        // Jika symbol benar-benar berubah (bukan hanya diketik)
        if (previousSymbol && previousSymbol !== normalizedNewSymbol) {
            console.log(`🔄 SYMBOL CHANGED: ${previousSymbol} → ${normalizedNewSymbol}`);
            console.log('Clearing cache for previous symbol...');
            
            // Clear cache untuk symbol sebelumnya
            clearDividendCache();
            
            // Update status untuk menunjukkan loading
            dividendStatus.className = 'badge bg-warning ms-2';
            dividendStatus.textContent = 'Loading...';
            frequencyStatus.className = 'badge bg-warning ms-2';
            frequencyStatus.textContent = 'Detecting...';
            priceStatus.className = 'badge bg-warning ms-2';
            priceStatus.textContent = 'Fetching...';
            
            return true;
        }
        
        // Jika symbol sama, tidak perlu clear cache
        return false;
    }
    
    /**
     * 3. RESET FORM COMPLETELY - Untuk reset button
     */
    function resetFormCompletely() {
        console.log('🔄 RESETTING ENTIRE FORM...');
        
        // Reset form inputs
        form.reset();
        
        // Clear all cache
        clearDividendCache();
        
        // Clear suggestion box
        suggestionBox.style.display = 'none';
        suggestionBox.innerHTML = '';
        
        // Reset symbol tracking
        previousSymbol = '';
        currentSymbol = '';
        symbolInput.value = '';
        symbolInput.placeholder = 'Enter stock symbol (e.g., AAPL, MSFT, TSLA)';
        symbolInput.focus();
        
        // Reset auto-fill indicators
        dividendStatus.textContent = 'Auto-fill';
        frequencyStatus.textContent = 'Auto-detected';
        priceStatus.textContent = 'Live';
        
        // Show placeholder text
        dividendAmount.placeholder = 'Will auto-fill from API';
        sharePrice.placeholder = 'Will auto-fill with real-time price';
        
        console.log('✅ FORM COMPLETELY RESET');
    }
    
    /**
     * 4. UPDATE FORM FOR NEW SYMBOL - Setelah symbol berubah
     */
    function updateFormForNewSymbol(symbol) {
        console.log(`🆕 UPDATING FORM FOR NEW SYMBOL: ${symbol}`);
        
        // Update current symbol
        currentSymbol = symbol.toUpperCase();
        symbolInput.value = symbol;
        
        // Update status indicators
        dividendStatus.className = 'badge bg-warning ms-2';
        dividendStatus.textContent = 'Fetching...';
        frequencyStatus.className = 'badge bg-warning ms-2';
        frequencyStatus.textContent = 'Detecting...';
        priceStatus.className = 'badge bg-warning ms-2';
        priceStatus.textContent = 'Loading...';
        
        // Clear any existing values
        dividendAmount.value = '';
        sharePrice.value = '';
        
        // Update placeholders
        dividendAmount.placeholder = `Loading data for ${symbol}...`;
        sharePrice.placeholder = `Fetching price for ${symbol}...`;
        
        // Hide previous results
        resultSection.style.display = 'none';
    }
    
    // ============================================
    // UTILITY FUNCTIONS
    // ============================================
    
    // Debounce helper
    function debounce(fn, delay) {
        let timer;
        return function(...args) {
            clearTimeout(timer);
            timer = setTimeout(() => fn.apply(this, args), delay);
        };
    }
    
    // Show/Hide loading
    function showLoading(show) {
        loadingIndicator.style.display = show ? 'block' : 'none';
        isFetching = show;
    }
    
    // Show error
    function showError(message) {
        errorMessage.textContent = message;
        errorAlert.style.display = 'block';
        setTimeout(() => errorAlert.style.display = 'none', 5000);
    }
    
    // Show success message (untuk modal jika diperlukan)
    function showSuccess(message) {
        console.log('✅ ' + message);
        // Bisa ditambahkan toast notification di sini
    }
    
    // Hide auto-calculation preview
    function hideAutoCalculation() {
        autoCalculationPreview.style.display = 'none';
    }
    
    // Get frequency text
    function getFrequencyText(frequency) {
        switch(parseInt(frequency)) {
            case 1: return 'Annually';
            case 2: return 'Semi-Annually';
            case 4: return 'Quarterly';
            case 12: return 'Monthly';
            default: return 'Custom';
        }
    }
    
    // ============================================
    // SYMBOL SEARCH FUNCTIONS
    // ============================================
    
    async function fetchSymbols(query) {
        console.log('🔍 Searching symbols for:', query);
        
        // Check symbol change dan clear cache jika perlu
        checkSymbolChange(query);
        
        if (!query || query.length < 1) {
            suggestionBox.style.display = 'none';
            suggestionBox.innerHTML = '';
            return;
        }
        
        try {
            const url = `{{ url('/dividendyield/symbols/search') }}?q=${encodeURIComponent(query)}`;
            console.log('📤 Fetching from:', url);
            
            const res = await fetch(url);
            console.log('📥 Response status:', res.status, res.statusText);
            
            if (!res.ok) {
                const altUrl = `/dividendyield/symbols/search?q=${encodeURIComponent(query)}`;
                const altRes = await fetch(altUrl);
                
                if (altRes.ok) {
                    const data = await altRes.json();
                    processSymbols(data);
                    return;
                }
                
                throw new Error(`HTTP ${res.status}`);
            }
            
            const data = await res.json();
            processSymbols(data);
            
        } catch (error) {
            console.error('❌ Symbol search error:', error);
            suggestionBox.style.display = 'none';
            suggestionBox.innerHTML = '';
        }
    }
    
    function processSymbols(data) {
        console.log('📦 Raw response data:', data);
        
        let symbols = [];
        
        if (Array.isArray(data)) {
            symbols = data;
        } else if (data && Array.isArray(data.results)) {
            symbols = data.results;
        } else if (data && Array.isArray(data.data)) {
            symbols = data.data;
        } else if (data && data.symbol) {
            symbols = [data];
        } else if (data && data.data && Array.isArray(data.data)) {
            symbols = data.data;
        } else {
            console.warn('⚠️ Unknown response format:', data);
        }
        
        console.log('📊 Processed symbols:', symbols.length);
        
        if (symbols.length === 0) {
            suggestionBox.style.display = 'none';
            suggestionBox.innerHTML = '';
            return;
        }
        
        displaySuggestions(symbols);
    }
    
    function displaySuggestions(symbols) {
        suggestionBox.innerHTML = '';
        
        symbols.forEach(item => {
            const symbol = item.symbol || item.code || item.ticker || item.id || '';
            const name = item.name || item.company || item.description || '';
            
            if (!symbol) return;
            
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center';
            option.innerHTML = `
                <div>
                    <strong class="text-primary">${symbol}</strong>
                    <small class="text-muted ms-2">${name}</small>
                </div>
                <i class="fas fa-chevron-right text-muted"></i>
            `;
            option.dataset.symbol = symbol;
            option.dataset.name = name;
            
            option.addEventListener('click', () => {
                console.log('🎯 Selected symbol:', symbol);
                suggestionBox.style.display = 'none';
                
                // Update form untuk symbol baru
                updateFormForNewSymbol(symbol);
                
                // Simpan previous symbol
                previousSymbol = currentSymbol;
                currentSymbol = symbol;
                
                // Auto-fill data
                autoFillStockData(symbol);
            });
            
            suggestionBox.appendChild(option);
        });
        
        suggestionBox.style.display = 'block';
        console.log('📋 Displayed', symbols.length, 'suggestions');
    }
    
    // ============================================
    // AUTO-FILL STOCK DATA (WITH CACHE MANAGEMENT)
    // ============================================
    
    async function autoFillStockData(symbol) {
        if (!symbol || isFetching) return;
        
        console.log(`📡 AUTO-FILLING DATA FOR: ${symbol}`);
        
        // Update status
        dividendStatus.className = 'badge bg-warning ms-2';
        dividendStatus.textContent = 'Fetching dividend...';
        priceStatus.className = 'badge bg-warning ms-2';
        priceStatus.textContent = 'Fetching price...';
        
        showLoading(true);
        hideAutoCalculation();
        companyInfo.style.display = 'none';
        
        try {
            const stockDataUrl = `{{ url('/dividendyield/stock-data') }}?symbol=${encodeURIComponent(symbol)}`;
            console.log('📤 Stock data URL:', stockDataUrl);
            
            const stockDataRes = await fetch(stockDataUrl);
            
            if (!stockDataRes.ok) {
                throw new Error(`HTTP ${stockDataRes.status}: ${stockDataRes.statusText}`);
            }
            
            const stockData = await stockDataRes.json();
            console.log('📦 Stock data response:', stockData);
            
            if (!stockData.success) {
                throw new Error(stockData.error || 'Failed to fetch stock data');
            }
            
            // ==================== UPDATE FORM FIELDS ====================
            
            // 1. Share Price
            if (stockData.price_data && stockData.price_data.price > 0) {
                sharePrice.value = parseFloat(stockData.price_data.price).toFixed(2);
                priceStatus.className = 'badge bg-success ms-2';
                priceStatus.textContent = 'Live';
                priceTimestamp.textContent = 'Just now';
                priceInfo.style.opacity = '1';
            } else if (stockData.auto_fill && stockData.auto_fill.share_price > 0) {
                sharePrice.value = parseFloat(stockData.auto_fill.share_price).toFixed(2);
                priceStatus.className = 'badge bg-warning ms-2';
                priceStatus.textContent = 'From API';
                priceTimestamp.textContent = 'From API data';
                priceInfo.style.opacity = '1';
            } else {
                sharePrice.value = '';
                sharePrice.placeholder = 'Price not available';
                priceStatus.className = 'badge bg-danger ms-2';
                priceStatus.textContent = 'No price';
            }
            
            // 2. Dividend Amount
            if (stockData.auto_fill && stockData.auto_fill.dividend_amount > 0) {
                dividendAmount.value = parseFloat(stockData.auto_fill.dividend_amount).toFixed(4);
                dividendStatus.className = 'badge bg-success ms-2';
                dividendStatus.textContent = 'Auto-filled';
                dividendInfo.style.opacity = '1';
                
                if (stockData.auto_fill.last_dividend_date_formatted) {
                    lastDividendDate.textContent = stockData.auto_fill.last_dividend_date_formatted;
                }
            } else if (stockData.dividend_data && stockData.dividend_data.dividend_amount > 0) {
                dividendAmount.value = parseFloat(stockData.dividend_data.dividend_amount).toFixed(4);
                dividendStatus.className = 'badge bg-success ms-2';
                dividendStatus.textContent = 'Auto-filled';
                dividendInfo.style.opacity = '1';
                lastDividendDate.textContent = stockData.dividend_data.last_dividend_date_formatted || 'N/A';
            } else {
                dividendAmount.value = '';
                dividendAmount.placeholder = 'No dividend data';
                dividendStatus.className = 'badge bg-danger ms-2';
                dividendStatus.textContent = 'No dividend';
                lastDividendDate.textContent = 'N/A';
            }
            
            // 3. Dividend Frequency
            if (stockData.auto_fill && stockData.auto_fill.dividend_frequency) {
                dividendFrequency.value = stockData.auto_fill.dividend_frequency;
                frequencyStatus.className = 'badge bg-info ms-2';
                frequencyStatus.textContent = 'Auto-detected';
            } else if (stockData.dividend_data && stockData.dividend_data.frequency) {
                dividendFrequency.value = stockData.dividend_data.frequency;
                frequencyStatus.className = 'badge bg-info ms-2';
                frequencyStatus.textContent = 'Auto-detected';
            } else {
                dividendFrequency.value = '4';
                frequencyStatus.className = 'badge bg-secondary ms-2';
                frequencyStatus.textContent = 'Default (Quarterly)';
            }
            
            // 4. Company Info
            if (stockData.company_name) {
                companyName.textContent = stockData.company_name;
                companyCurrency.textContent = stockData.currency || 'USD';
                companyInfo.style.display = 'block';
            }
            
            // 5. Currency Symbols
            if (stockData.currency === 'USD') {
                currencySymbol.textContent = '$';
                priceCurrency.textContent = '$';
            } else if (stockData.currency === 'EUR') {
                currencySymbol.textContent = '€';
                priceCurrency.textContent = '€';
            } else if (stockData.currency === 'GBP') {
                currencySymbol.textContent = '£';
                priceCurrency.textContent = '£';
            } else if (stockData.currency === 'IDR') {
                currencySymbol.textContent = 'Rp';
                priceCurrency.textContent = 'Rp';
            } else {
                currencySymbol.textContent = '$';
                priceCurrency.textContent = '$';
            }
            
            // 6. Auto-calculation Preview
            if (stockData.auto_calculation) {
                showAutoCalculation(stockData.auto_calculation);
            } else if (dividendAmount.value && sharePrice.value) {
                const annualDividend = parseFloat(dividendAmount.value) * parseInt(dividendFrequency.value);
                const dividendYieldPercent = (annualDividend / parseFloat(sharePrice.value)) * 100;
                
                showAutoCalculation({
                    annual_dividend: annualDividend,
                    dividend_yield_percent: dividendYieldPercent,
                    formatted_yield: dividendYieldPercent.toFixed(4) + '%'
                });
            }
            
            console.log('✅ Form updated for:', symbol);
            showSuccess(`Data loaded for ${symbol}`);
            
        } catch (error) {
            console.error('❌ Auto-fill error:', error);
            showError('Could not fetch stock data: ' + error.message);
            
            // Reset status ke error state
            dividendStatus.className = 'badge bg-danger ms-2';
            dividendStatus.textContent = 'Error';
            dividendAmount.value = '';
            dividendAmount.placeholder = 'Error loading data';
            
            priceStatus.className = 'badge bg-danger ms-2';
            priceStatus.textContent = 'Error';
            sharePrice.value = '';
            sharePrice.placeholder = 'Error loading price';
            
            frequencyStatus.className = 'badge bg-secondary ms-2';
            frequencyStatus.textContent = 'Default';
            
        } finally {
            showLoading(false);
        }
    }
    
    // ============================================
    // AUTO-CALCULATION PREVIEW
    // ============================================
    
    function showAutoCalculation(calculation) {
        if (!calculation) return;
        
        if (calculation.annual_dividend) {
            const formattedAnnualDividend = parseFloat(calculation.annual_dividend).toFixed(4);
            previewAnnualDividend.textContent = `$${formattedAnnualDividend}`;
        }
        
        if (calculation.formatted_yield) {
            previewDividendYield.textContent = calculation.formatted_yield;
        } else if (calculation.dividend_yield_percent) {
            previewDividendYield.textContent = parseFloat(calculation.dividend_yield_percent).toFixed(4) + '%';
        }
        
        autoCalculationPreview.style.display = 'block';
    }
    
    // ============================================
    // CALCULATION FUNCTIONS
    // ============================================
    
    async function quickCalculate() {
        const symbol = symbolInput.value.trim().toUpperCase();
        if (!symbol) {
            showError('Please enter a stock symbol');
            return;
        }
        
        // Check symbol change
        if (checkSymbolChange(symbol)) {
            updateFormForNewSymbol(symbol);
        }
        
        await autoFillStockData(symbol);
    }
    
    function displayCalculationResult(data) {
        resultSection.style.display = 'block';
        
        const symbol = data.symbol || symbolInput.value;
        const annualDividend = data.annual_dividend_formatted || 
                              (data.annual_dividend ? parseFloat(data.annual_dividend).toFixed(4) : '0.0000');
        const dividendYield = data.dividend_yield_percent_formatted || 
                             (data.dividend_yield_percent ? parseFloat(data.dividend_yield_percent).toFixed(2) + '%' : '0.00%');
        const sharePriceVal = sharePrice.value || '0.00';
        const dividendAmt = dividendAmount.value || '0.0000';
        const freq = dividendFrequency.value;
        
        const resultHTML = `
            <div class="row">
                <div class="col-md-4 text-center mb-4">
                    <div class="p-4 bg-light rounded">
                        <small class="text-muted d-block">Annual Dividend</small>
                        <h2 class="fw-bold text-primary">$${annualDividend}</h2>
                        <small>Per share</small>
                    </div>
                </div>
                <div class="col-md-4 text-center mb-4">
                    <div class="p-3 bg-light rounded">
                        <small class="text-muted d-block">Dividend Yield</small>
                        <h2 class="fw-bold text-success">${dividendYield}</h2>
                        <small>Annual percentage</small>
                    </div>
                </div>
                <div class="col-md-4 text-center mb-4">
                    <div class="p-3 bg-light rounded">
                        <small class="text-muted d-block">Share Price</small>
                        <h2 class="fw-bold text-info">$${parseFloat(sharePriceVal).toFixed(2)}</h2>
                        <small>Current price</small>
                    </div>
                </div>
            </div>
            
            <div class="row mt-3">
                <div class="col-md-6">
                    <table class="table table-bordered">
                        <tr>
                            <th>Symbol</th>
                            <td>${symbol}</td>
                        </tr>
                        <tr>
                            <th>Dividend Amount</th>
                            <td>$${dividendAmt}</td>
                        </tr>
                        <tr>
                            <th>Frequency</th>
                            <td>${getFrequencyText(freq)} (${freq}x/year)</td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-bordered">
                        <tr>
                            <th>Calculation Method</th>
                            <td>${data.method === 'auto' ? 'Auto (API Data)' : 'Manual'}</td>
                        </tr>
                        <tr>
                            <th>Last Dividend</th>
                            <td>${data.last_dividend_date || lastDividendDate.textContent || 'N/A'}</td>
                        </tr>
                        <tr>
                            <th>Currency</th>
                            <td>${data.currency || 'USD'}</td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <div class="alert alert-info mt-3">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Formula:</strong> ($${dividendAmt} × ${freq}) ÷ $${parseFloat(sharePriceVal).toFixed(2)} × 100 = ${dividendYield}
            </div>
        `;
        
        resultContent.innerHTML = resultHTML;
        resultSection.scrollIntoView({ behavior: 'smooth' });
    }
    
    // ============================================
    // EVENT LISTENERS (WITH CACHE MANAGEMENT)
    // ============================================
    
    // Symbol input dengan debounce dan clear cache
    symbolInput.addEventListener('input', debounce(e => {
        const query = e.target.value.trim();
        console.log('⌨️ Symbol input:', query);
        
        // Check symbol change dan clear cache jika perlu
        checkSymbolChange(query);
        
        if (query && query.length > 0) {
            currentSymbol = query.toUpperCase();
            fetchSymbols(query);
        } else {
            // Jika input dikosongkan
            clearDividendCache();
            suggestionBox.style.display = 'none';
            currentSymbol = '';
        }
    }, 300));
    
    // Auto fill button
    quickCalculateBtn.addEventListener('click', quickCalculate);
    
    // Enter key in symbol input
    symbolInput.addEventListener('keypress', e => {
        if (e.key === 'Enter') {
            e.preventDefault();
            quickCalculate();
        }
    });
    
    // Refresh buttons dengan clear status
    refreshDividendBtn.addEventListener('click', () => {
        if (currentSymbol) {
            console.log('🔄 Refreshing dividend data for:', currentSymbol);
            
            // Clear hanya dividend data
            dividendAmount.value = '';
            dividendStatus.className = 'badge bg-warning ms-2';
            dividendStatus.textContent = 'Refreshing...';
            lastDividendDate.textContent = 'Updating...';
            
            autoFillStockData(currentSymbol);
        }
    });
    
    refreshPriceBtn.addEventListener('click', () => {
        if (currentSymbol) {
            console.log('🔄 Refreshing price data for:', currentSymbol);
            
            // Clear hanya price data
            sharePrice.value = '';
            priceStatus.className = 'badge bg-warning ms-2';
            priceStatus.textContent = 'Refreshing...';
            priceTimestamp.textContent = 'Updating...';
            
            autoFillStockData(currentSymbol);
        }
    });
    
    // Form submission dengan validasi
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = {
            symbol: symbolInput.value,
            dividend_amount: dividendAmount.value,
            dividend_frequency: dividendFrequency.value,
            share_price: sharePrice.value
        };
        
        // Validasi symbol
        if (!formData.symbol) {
            showError('Please enter a stock symbol');
            return;
        }
        
        // Validasi symbol tidak berubah selama proses
        if (currentSymbol && currentSymbol !== formData.symbol.toUpperCase()) {
            showError('Symbol changed. Please refresh data first.');
            return;
        }
        
        // Validasi dividend amount
        if (!formData.dividend_amount || parseFloat(formData.dividend_amount) <= 0) {
            showError('Please enter a valid dividend amount');
            return;
        }
        
        // Validasi share price
        if (!formData.share_price || parseFloat(formData.share_price) <= 0) {
            showError('Share price must be greater than 0');
            return;
        }
        
        showLoading(true);
        
        try {
            const url = `{{ url('/dividendyield/calculate') }}`;
            console.log('Submitting to:', url);
            
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(formData)
            });
            
            const data = await response.json();
            console.log('Calculation response:', data);
            
            if (data.annual_dividend && data.dividend_yield_percent) {
                displayCalculationResult({
                    ...data,
                    symbol: formData.symbol,
                    method: 'manual',
                    share_price: formData.share_price,
                    dividend_amount: formData.dividend_amount,
                    frequency: formData.dividend_frequency
                });
                showSuccess('Calculation completed!');
            } else if (data.error) {
                showError(data.error);
            } else {
                showError('Invalid response from server');
            }
        } catch (error) {
            console.error('Form submission error:', error);
            showError('Network error: Could not submit form');
        } finally {
            showLoading(false);
        }
    });
    
    // Reset button - reset semua
    resetBtn.addEventListener('click', function() {
        resetFormCompletely();
    });
    
    // Click outside to hide suggestions
    document.addEventListener('click', e => {
        if (!symbolInput.contains(e.target) && !suggestionBox.contains(e.target)) {
            suggestionBox.style.display = 'none';
        }
    });
    
    // ============================================
    // DEBUG FUNCTIONS
    // ============================================
    
    window.debugSymbolSearch = function(query = 'AAPL') {
        console.log('=== DEBUG SYMBOL SEARCH ===');
        console.log('Testing with query:', query);
        fetchSymbols(query);
    };
    
    window.testCacheClear = function() {
        console.log('=== TESTING CACHE CLEAR ===');
        clearDividendCache();
    };
    
    window.showCurrentState = function() {
        console.log('=== CURRENT STATE ===');
        console.log('Previous Symbol:', previousSymbol);
        console.log('Current Symbol:', currentSymbol);
        console.log('Is Fetching:', isFetching);
        console.log('Dividend Amount:', dividendAmount.value);
        console.log('Share Price:', sharePrice.value);
    };
    
    console.log('✅ Dividend Yield Calculator READY with Cache Management');
    console.log('💡 Debug commands:');
    console.log('   - debugSymbolSearch("AAPL")');
    console.log('   - testCacheClear()');
    console.log('   - showCurrentState()');
});
</script>
@endpush