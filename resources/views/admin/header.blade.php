@php
    $users = \Auth::user();
    $languages = \App\Models\Custom::languages();
    $userLang = \Auth::user()->lang;
    $profile = asset(Storage::url('upload/profile'));
    $overview = \App\Models\CompanyOverview::popular();
@endphp
<header class="pc-header">
    <div class="header-wrapper">
        <div class="me-auto pc-mob-drp">
            <ul class="list-unstyled">
                <li class="pc-h-item header-mobile-collapse">
                    <a href="#" class="pc-head-link head-link-secondary ms-0" id="sidebar-hide">
                        <i class="ti ti-menu-2"></i>
                    </a>
                </li>
                <li class="pc-h-item pc-sidebar-popup">
                    <a href="#" class="pc-head-link head-link-secondary ms-0" id="mobile-collapse">
                        <i class="ti ti-menu-2"></i>
                    </a>
                </li>
                <nav class="navbar navbar-expand-lg text-left">
                    <div class="container-fluid">
                        <div class="collapse navbar-collapse" id="navbarMenu">
                            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                                <!-- <li class="nav-item dropdown mx-1" data-bs-auto-close="outside">
                                    <a class="nav-link dropdown-toggle" href="#" id="searchDropdown"
                                        role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i data-feather="search" width="28" height="28"></i>
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-lg p-4" aria-labelledby="searchDropdown">
                                        <div class="">
                                            <input type="text" class="form-control" id="searchTicker" placeholder="Type Expert, Ticker, or Keyword">
                                        </div>

                                        <div class="mt-3 d-flex align-items-center justify-content-between">
                                            <span class="fw-semibold">Recent Searches</span>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnClearRecent">
                                                Clear history
                                            </button>
                                        </div>
                                        
                                        <div class="row mt-2" id="recentWrap">
                                            <div class="col-lg-12">
                                                <table class="table table-sm" id="recentTable"></table>
                                            </div>
                                        </div>

                                        <div class="mt-3">
                                            <span>Popular Search</span>
                                        </div>

                                        <div class="row mt-3" id="popularWrap">
                                            <div class="col-lg-12">
                                                <table class="table" id="overviewTable">
                                                    @foreach ($overview as $item)
                                                        <tr data-symbol="{{ $item->symbol }}" class="js-row"
                                                            style="cursor:pointer">
                                                            <td class="text-nowrap fw-semibold">
                                                                <a href="{{ route('companyoverview.show', $item->symbol) }}">{{ $item->symbol }}</a>
                                                            </td>
                                                            <td class="fw-bold">{{ $item->name }}</td>
                                                            <td class="fw-bold text-nowrap">{{ $item->exchange }}</td>
                                                            <td>
                                                                @if (!empty($item['market_capitalization']))
                                                                    {{ format_marketcap($item['market_capitalization']) }}
                                                                @else
                                                                    —
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </table>
                                            </div>
                                        </div>
                                        <div class="mt-2 small text-muted d-none" id="searchSpinner">Searching…</div>
                                    </ul>
                                </li> -->

                                @canany(['last-price-stock', 'historical-earnings', 'market-status', 'trading-simulation', 'screener', 'market-mover', 'penny-stock', 'top-insider-stock', 'top-etf-gainers', 'largest-companies'])
                                    <li class="nav-item dropdown mx-1">
                                        <a class="nav-link dropdown-toggle" href="#" id="megaDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            {{ __('Ideas') }}
                                        </a>
                                        <div class="dropdown-menu dropdown-menu-lg p-4" aria-labelledby="megaDropdown">
                                                <div class="row">
                                                    @canany(['last-price-stock', 'historical-earnings', 'market-status', 'trading-simulation', 'screener', 'market-mover', 'top-insider-stock', 'top-etf-gainers', 'largest-companies'])
                                                        <div class="col-lg-4">
                                                            <h6 class="fw-bold text-dark dropdown-header d-flex align-items-center">
                                                                <i data-feather="star" class="me-2"></i>
                                                                {{ __('Stocks') }}
                                                            </h6>

                                                            @can('last-price-stock')
                                                                <a class="dropdown-item" href="{{ route('last-price-stock.index') }}">
                                                                    {{ __('Last Price Stock') }}
                                                                    <span class="badge bg-secondary rounded-pill ms-1">{{ __('Popular') }}</span>
                                                                </a>
                                                            @endcan
                                                            @can('historical-earnings')
                                                                <!-- <a class="dropdown-item" href="{{ route('historical-earnings.index') }}">
                                                                    {{ __('Top Score Stocks') }} -->
                                                                    <a class="dropdown-item" href="{{ route('smart-score') }}">
                                                                        {{ __('Top Score Stocks') }}
                                                                    </a>
                                                                    <!-- <span class="badge bg-secondary rounded-pill ms-1">{{ __('Popular') }}</span> -->
                                                                </a>
                                                            @endcan
                                                            @can('market-status')
                                                                <a class="dropdown-item" href="{{ route('market.status') }}">
                                                                    {{ __('Market Status') }}
                                                                    <span class="badge bg-success rounded-pill ms-1">{{ __('New') }}</span>
                                                                </a>
                                                            @endcan
                                                            @can('trading-simulation')
                                                                <a class="dropdown-item" href="{{ route('tradingsimulasi.index') }}">
                                                                    {{ __('Trading Simulation') }}
                                                                </a>
                                                            @endcan                                                          
                                                            @can('market-mover')
                                                                <a class="dropdown-item" href="{{ route('market.movers') }}">
                                                                    {{ __('Market Movers') }}
                                                                </a>
                                                            @endcan
                                                            @can('top-insider-stock')
                                                                <a class="dropdown-item" href="{{ route('insider.index') }}">
                                                                    {{ __('Top Insider Stock') }}
                                                                </a>
                                                            @endcan
                                                            @can('top-etf-gainers')
                                                                <a class="dropdown-item" href="{{ route('etf.index') }}">
                                                                    {{ __('Top ETF Gainers') }}
                                                                </a>
                                                            @endcan
                                                            @can('largest-companies')
                                                                <a class="dropdown-item" href="{{ route('largest-companies.index') }}">
                                                                    {{ __('Company by Market Cap') }}
                                                                </a>
                                                            @endcan
                                                        </div>
                                                    @endcanany

                                                    @canany(['top-etfs-by-upside', 'top-etfs-by-smart-score', 'top-gainers-losers-active-etfs', 'bitcoin', 'ethereum', 'gold'])
                                                        <div class="col-lg-4">
                                                            @canany(['top-etfs-by-upside', 'top-etfs-by-smart-score', 'top-gainers-losers-active-etfs'])
                                                                <h6 class="fw-bold text-dark dropdown-header d-flex align-items-center">
                                                                    <i data-feather="trending-up" class="me-2"></i>
                                                                    {{ __('ETFs') }}
                                                                </h6>

                                                                @can('top-etfs-by-upside')      
                                                                    <a class="dropdown-item fw-bold" href="#">
                                                                        {{ __('Top ETFs by Upside') }}
                                                                    </a>
                                                                @endcan
                                                                @can('top-etfs-by-smart-score')                                                            
                                                                    <a class="dropdown-item fw-bold" href="#">
                                                                        {{ __('Top ETFs by Smart Score') }}
                                                                    </a>
                                                                @endcan
                                                                @can('top-gainers-losers-active-etfs')
                                                                    <a class="dropdown-item fw-bold" href="#">
                                                                        {{ __('Top Gainers / Losers / Active ETFs') }}
                                                                    </a>
                                                                @endcan
                                                            @endcanany

                                                            @canany(['bitcoin', 'ethereum'])
                                                                <h6 class="fw-bold text-dark dropdown-header mt-3 d-flex align-items-center">
                                                                    <i data-feather="cpu" class="me-2"></i>
                                                                    {{ __('Crypto') }}
                                                                </h6>

                                                                @can('bitcoin')
                                                                    <a class="dropdown-item fw-bold" href="#">
                                                                        {{ __('Bitcoin') }}
                                                                        <span class="badge bg-secondary rounded-pill ms-1">{{ __('Popular') }}</span>
                                                                    </a>
                                                                @endcan
                                                                @can('ethereum')                                                            
                                                                    <a class="dropdown-item fw-bold" href="#">
                                                                        {{ __('Ethereum') }}
                                                                    </a>
                                                                @endcan
                                                            @endcanany

                                                            @canany(['gold'])
                                                                <h6 class="fw-bold text-dark dropdown-header mt-3 d-flex align-items-center">
                                                                    <i data-feather="box" class="me-2"></i>
                                                                    {{ __('Commodities') }}
                                                                </h6>

                                                                @can('gold')                                                            
                                                                    <a class="dropdown-item fw-bold" href="#">
                                                                        {{ __('Gold') }}
                                                                    </a>
                                                                @endcan
                                                            @endcanany
                                                        </div>
                                                    @endcanany

                                                    @canany(['unusual-options-activity', 'eur-usd', 'smart-investor', 'smart-dividend', 'smart-growth', 'smart-value'])
                                                        <div class="col-lg-4">
                                                            @canany(['unusual-options-activity'])
                                                                <h6 class="fw-bold text-dark dropdown-header d-flex align-items-center">
                                                                    <i data-feather="filter" class="me-2"></i>
                                                                    {{ __('Options') }}
                                                                </h6>
                                                                    @can('unusual-options-activity')                                                                
                                                                        <a class="dropdown-item" href="{{ route('airtable.index') }}">
                                                                            {{ __('Unusual Options Activity') }}
                                                                            <span class="badge bg-secondary rounded-pill ms-1">{{ __('Popular') }}</span>
                                                                        </a>
                                                                    @endcan
                                                            @endcanany

                                                            @canany(['eur-usd'])
                                                                <h6 class="fw-bold text-dark dropdown-header mt-3 d-flex align-items-center">
                                                                    <i data-feather="globe" class="me-2"></i>
                                                                    {{ __('Currency') }}
                                                                </h6>
                                                                    @can('eur-usd')                                                                
                                                                        <a class="dropdown-item fw-bold" href="#">
                                                                            {{ __('EUR/USD') }}
                                                                        </a>
                                                                    @endcan
                                                            @endcanany

                                                            @canany(['smart-investor', 'smart-dividend', 'smart-growth', 'smart-value'])
                                                                <h6 class="fw-bold text-dark dropdown-header d-flex align-items-center">
                                                                    <i data-feather="mail" class="me-2"></i>
                                                                    {{ __('Pro Newsletters') }}
                                                                </h6>
                                                                    @can('smart-investor')                                                                
                                                                        <a class="dropdown-item fw-bold" href="#">
                                                                            {{ __('Smart Investor') }}
                                                                            <span class="badge bg-secondary rounded-pill ms-1">{{ __('Popular') }}</span>
                                                                        </a>
                                                                    @endcan
                                                                    @can('smart-dividend')
                                                                        <a class="dropdown-item fw-bold" href="#">
                                                                            {{ __('Smart Dividend') }}
                                                                        </a>
                                                                    @endcan
                                                                    @can('smart-growth')                                                                
                                                                        <a class="dropdown-item fw-bold" href="#">
                                                                            {{ __('Smart Growth') }}
                                                                            <span class="badge bg-success rounded-pill ms-1">{{ __('New') }}</span>
                                                                        </a>
                                                                    @endcan
                                                                    @can('smart-value')
                                                                        <a class="dropdown-item fw-bold" href="#">
                                                                            {{ __('Smart Value') }}
                                                                            <span class="badge bg-success rounded-pill ms-1">{{ __('New') }}</span>
                                                                        </a>
                                                                    @endcan
                                                            @endcanany
                                                        </div>
                                                    @endcanany
                                                </div>
                                        </div>
                                    </li>
                                @endcanany

                                @canany(['trending-stocks', 'compare-stocks', 'compare-etfs', 'trump-dashboard', 'daily-analyst-ratings', 'daily-insider-trading-tracker', 'earnings-calendar', 'dividend-calendar', 'economic-calendar', 'ipo-calendar', 'stock-splits', 'stock-buybacks', 'market-holidays', 'dividend-calculator', 'dividend-yield-calculator', 'options-profit-calculator', 'economic-indicators', 'inflation-rate', 'unemployment-rate'])
                                    <li class="nav-item dropdown mx-auto">
                                        <a class="nav-link dropdown-toggle" href="#" id="toolDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            {{ __('Tool') }}
                                        </a>
                                        <div class="dropdown-menu dropdown-menu-lg p-4" aria-labelledby="toolDropdown">
                                            <div class="row">
                                                @canany(['trending-stocks', 'compare-stocks', 'compare-etfs', 'trump-dashboard', 'daily-analyst-ratings', 'daily-insider-trading-tracker'])
                                                    <div class="col-lg-4">
                                                        @canany(['trending-stocks', 'compare-stocks', 'compare-etfs', 'trump-dashboard'])
                                                            <h6 class="fw-bold text-dark dropdown-header d-flex align-items-center">
                                                                <i data-feather="tool" class="me-2"></i>
                                                                {{ __('Research Tools') }}
                                                            </h6>

                                                            @can('trending-stocks')
                                                                <a class="dropdown-item" href="{{ route('trending_stock.index') }}">
                                                                    {{ __('Trending Stocks') }}
                                                                </a>
                                                            @endcan

                                                            @can('compare-stocks')
                                                                <a class="dropdown-item" href="{{ route('stock.compare') }}">
                                                                    {{ __('Compare Stocks') }}
                                                                </a>
                                                            @endcan

                                                            @can('compare-etfs')
                                                                <a class="dropdown-item" href="{{ url('/comparetfs') }}">
                                                                    {{ __('Compare ETFs') }}
                                                                </a>
                                                            @endcan

                                                            @can('trump-dashboard')
                                                                <a class="dropdown-item" href="#">
                                                                    {{ __('Trump Dashboard') }}
                                                                    <span class="badge bg-success rounded-pill ms-1">New</span>
                                                                </a>
                                                            @endcan
                                                        @endcanany

                                                        @canany(['daily-analyst-ratings', 'daily-insider-trading-tracker'])
                                                            <h6 class="fw-bold text-dark dropdown-header d-flex align-items-center mt-2">
                                                                <i data-feather="calendar" class="me-2"></i>
                                                                {{ __('Daily Feeds') }}
                                                            </h6>

                                                            @can('daily-analyst-ratings')
                                                                <a class="dropdown-item" href="{{ route('daily-analis-rating.index') }}">
                                                                    {{ __('Daily Analyst Ratings') }}
                                                                </a>
                                                            @endcan

                                                            @can('daily-insider-trading-tracker')
                                                                <a class="dropdown-item" href="{{ route('sec.forms.index') }}">
                                                                    {{ __('Daily Insider Trading Tracker') }}
                                                                </a>
                                                            @endcan
                                                        @endcanany
                                                    </div>
                                                @endcanany

                                                @canany(['earnings-calendar', 'dividend-calendar', 'economic-calendar', 'ipo-calendar', 'stock-splits', 'stock-buybacks', 'market-holidays'])
                                                    <div class="col-lg-4">
                                                        <h6 class="fw-bold text-dark dropdown-header d-flex align-items-center">
                                                            <i data-feather="calendar" class="me-2"></i>
                                                            {{ __('Calendars') }}
                                                        </h6>
                                                            @can('earnings-calendar')                                                            
                                                                <a class="dropdown-item" href="{{ route('earnings.calendar.lokal') }}">
                                                                    {{ __('Earnings Calendar') }}
                                                                </a>
                                                            @endcan
                                                            @can('dividend-calendar')
                                                                <a class="dropdown-item" href="{{ route('market.dividend_calendar', ['horizon' => '3month']) }}">
                                                                    {{ __('Dividend Calendar') }}
                                                                </a>
                                                            @endcan
                                                            @can('economic-calendar')
                                                                <a class="dropdown-item" href="{{ route('economic.calendar') }}">
                                                                    {{ __('Economic Calendar') }}
                                                                </a>
                                                            @endcan
                                                            @can('ipo-calendar')
                                                                <a class="dropdown-item" href="{{ route('pos.index') }}">
                                                                    {{ __('IPO Calendar') }}
                                                                </a>
                                                            @endcan
                                                            @can('stock-splits')
                                                                <a class="dropdown-item" href="{{ route('stocksplits.index') }}">
                                                                    {{ __('Stock Splits') }}
                                                                </a>
                                                            @endcan
                                                            @can('stock-buybacks')
                                                                <a class="dropdown-item" href="{{ route('stockbuyback.index') }}">
                                                                    {{ __('Stock Buybacks') }}
                                                                </a>
                                                            @endcan
                                                            @can('market-holidays')
                                                                <a class="dropdown-item" href="{{ route('market.holidays') }}">
                                                                    {{ __('Market Holidays') }}
                                                                </a>
                                                            @endcan
                                                    </div>
                                                @endcanany

                                                @canany(['dividend-calculator', 'dividend-yield-calculator', 'options-profit-calculator', 'economic-indicators', 'inflation-rate', 'unemployment-rate'])
                                                    <div class="col-lg-4">
                                                        <h6 class="fw-bold text-dark dropdown-header d-flex align-items-center">
                                                            <i class="fas fa-calculator me-2"></i>
                                                            {{ __('Calculators') }}
                                                        </h6>
                                                            @can('dividend-calculator')
                                                                <a class="dropdown-item"href="{{ route('dividend.index') }}">
                                                                    {{ __('Dividend Calculator') }}
                                                                </a>
                                                            @endcan
                                                            @can('dividend-yield-calculator')
                                                                <a class="dropdown-item"href="{{ route('dividendyield.index') }}">
                                                                    {{ __('Dividend Yield Calculator') }}
                                                                </a>
                                                            @endcan
                                                            @can('options-profit-calculator')
                                                                <a class="dropdown-item"href="{{ route('options.calculator') }}">
                                                                    {{ __('Options Profit Calculator') }}
                                                                </a>
                                                            @endcan
                                                            @can('economic-indicators')
                                                                <a class="dropdown-item d-flex align-items-center" href="{{ route('economic.dashboard') }}">
                                                                    <i data-feather="activity" class="me-2"></i>
                                                                    {{ __('Economic Indicators') }}
                                                                </a>
                                                            @endcan
                                                            @can('inflation-rate')
                                                                <a class="dropdown-item " href="{{ url('/inflation') }}">
                                                                    {{ __('Inflation Rate') }}
                                                                </a>
                                                            @endcan
                                                            @can('unemployment-rate')
                                                                <a class="dropdown-item "href="{{ route('unem.chart') }}">
                                                                    {{ __('Unemployment Rate') }}
                                                                </a>
                                                            @endcan
                                                    </div>
                                                @endcanany
                                            </div>
                                        </div>
                                    </li>
                                @endcanany

                                @canany(['stock-screener', 'etf-screener', 'penny-stock-screener', 'technical-analysis-screener'])
                                    <li class="nav-item dropdown mx-1">
                                        <a class="nav-link dropdown-toggle" href="#" id="screenerDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            {{ __('Screeners') }}
                                        </a>
                                        <ul class="dropdown-menu" aria-labelledby="screenerDropdown">
                                            @can('stock-screener')
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('screener.index') }}">
                                                    {{ __('Stock Screener') }}
                                                    </a>
                                                </li>
                                            @endcan
                                            @can('etf-screener')                                            
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('etfscreen.index') }}">
                                                        {{ __('ETF Screener') }}
                                                        <span class="badge bg-secondary rounded-pill ms-1">{{ __('Popular') }}</span>
                                                    </a>
                                                </li>
                                            @endcan
                                            @can('penny-stock-screener')                                            
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('penniesstock.index') }}">
                                                            {{ __('Penny Stock Screener') }}
                                                        </a>
                                                    </li>
                                            @endcan
                                            @can('technical-analysis-screener')                                            
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('tas.technical-analysis-screener.index') }}">
                                                        {{ __('Technical Analysis Screener') }}
                                                    </a>
                                                </li>
                                            @endcan
                                        </ul>
                                    </li>
                                @endcanany

                                @canany(['dividend-center', 'best-dividend-stocks', 'best-high-yield-dividend-stocks', 'dividend-aristocrats', 'dividend-stock-comparison', 'dividend-returns-comparison'])
                                    <li class="nav-item dropdown mx-1">
                                        <a class="nav-link dropdown-toggle" href="#" id="dividendDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            {{ __('Dividends') }}
                                        </a>
                                        <div class="dropdown-menu" aria-labelledby="dividendDropdown">
                                                    @can('dividend-center')
                                                        <a class="dropdown-item fw-bold" href="#">
                                                            {{ __('Dividend Center') }}
                                                        </a>
                                                    @endcan
                                                    @can('best-dividend-stocks')
                                                        <a class="dropdown-item fw-bold" href="#">
                                                            {{ __('Best Dividend Stocks') }}
                                                            <span class="badge bg-secondary rounded-pill ms-1">{{ __('Popular') }}</span>
                                                        </a>
                                                    @endcan
                                                    @can('best-high-yield-dividend-stocks')
                                                        <a class="dropdown-item fw-bold" href="#">
                                                            {{ __('Best High Yield Dividend Stocks') }}
                                                        </a>
                                                    @endcan
                                                    @can('dividend-aristocrats')
                                                        <a class="dropdown-item fw-bold" href="#">
                                                            {{ __('Dividend Aristocrats') }}
                                                        </a>
                                                    @endcan
                                                    @can('dividend-stock-comparison')
                                                        <a class="dropdown-item fw-bold" href="#">
                                                            {{ __('Dividend Stock Comparison') }}
                                                            <span class="badge bg-success rounded-pill ms-1">{{ __('New') }}</span>
                                                        </a>
                                                    @endcan
                                                    @can('dividend-returns-comparison')
                                                        <a class="dropdown-item fw-bold" href="#">
                                                            {{ __('Dividend Returns Comparison') }}
                                                        </a>
                                                    @endcan
                                        </div>
                                    </li>
                                @endcanany

                                @canany(['my-experts', 'top-analysts', 'top-financial-bloggers', 'top-performing-corporate-insiders', 'top-hedge-fund-managers', 'top-research-firms', 'top-individual-investors'])
                                    <li class="nav-item dropdown mx-1">
                                        <a class="nav-link dropdown-toggle" href="#" id="expertsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            {{ __('Top Experts') }}
                                        </a>
                                        <ul class="dropdown-menu" aria-labelledby="expertsDropdown">
                                            @can('my-experts')
                                                <li>
                                                    <a class="dropdown-item fw-bold" href="#">
                                                        {{ __('My Experts') }}
                                                    </a>
                                                </li>
                                            @endcan
                                            @can('top-analysts')                                                
                                                <li>
                                                    <a class="dropdown-item fw-bold" href="#">
                                                        {{ __('Top Analysts') }}
                                                    </a>
                                                </li>
                                            @endcan
                                            @can('top-financial-bloggers')
                                                <li>
                                                    <a class="dropdown-item fw-bold" href="#">
                                                        {{ __('Top Financial Bloggers') }}
                                                    </a>
                                                </li>
                                            @endcan
                                            @can('top-performing-corporate-insiders')                                                
                                                <li>
                                                    <a class="dropdown-item fw-bold" href="#">
                                                        {{ __('Top-Performing Corporate Insiders') }}
                                                    </a>
                                                </li>
                                            @endcan
                                            @can('top-hedge-fund-managers')                                                
                                                <li>
                                                    <a class="dropdown-item fw-bold" href="#">
                                                        {{ __('Top Hedge Fund Managers') }}
                                                    </a>
                                                </li>
                                            @endcan
                                            @can('top-research-firms')
                                                <li>
                                                    <a class="dropdown-item fw-bold" href="#">
                                                        {{ __('Top Research Firms') }}
                                                    </a>
                                                </li>
                                            @endcan
                                            @can('top-individual-investors')
                                                <li>
                                                    <a class="dropdown-item fw-bold" href="#">
                                                        {{ __('Top Individual Investors') }}
                                                    </a>
                                                </li>
                                            @endcan
                                        </ul>
                                    </li>
                                @endcanany

                                @canany(['ai-prediction', 'ai-chat', 'ai-analysis'])
                                    <li class="nav-item dropdown mx-1">
                                        <a class="nav-link dropdown-toggle" href="#" id="aiDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            {{ __('AI Assistant') }}
                                        </a>
                                        <div class="dropdown-menu p-3" aria-labelledby="aiDropdown" style="min-width: 250px;">
                                            <div class="row">
                                                <div class="col-lg-12">
                                                    @can('ai-prediction')
                                                        <a class="dropdown-item d-flex align-items-center" href="{{ route('prediksi.index') }}">
                                                            <i class="fas fa-chart-line text-primary me-2"></i>
                                                            {{ __('AI Prediction') }}
                                                        </a>
                                                    @endcan
                                                    @can('ai-chat')
                                                        <a class="dropdown-item d-flex align-items-center" href="{{ route('ai.chat.form')}}">
                                                            <i class="fas fa-comments text-success me-2"></i>
                                                            {{ __('AI Chat') }}
                                                        </a>
                                                    @endcan
                                                    @can('ai-analysis')
                                                        <a class="dropdown-item d-flex align-items-center" href="{{ route('full-ai-analys.fullai.index') }}">
                                                            <i class="fas fa-brain text-warning me-2"></i>
                                                            {{ __('AI Analysis') }}
                                                        </a>
                                                    @endcan
                                                </div>
                                            </div>
                                        </div>
                                    </li>
                                @endcanany

                                @canany(['advance-tool-overview','advance-tool-analyst-forecasts','advance-tool-ai-stock-analysis','advance-tool-dividends','advance-tool-earnings','advance-tool-financials','advance-tool-statistic','advance-tool-technical-analysis'])
                                    <li class="nav-item dropdown mx-1" data-bs-auto-close="outside">
                                        <a class="nav-link dropdown-toggle" href="#" id="marketSearchDropdown"
                                            role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            {{ __('Advance Tool') }}
                                        </a>
                                            <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-start p-4" aria-labelledby="marketSearchDropdown" style="min-width: 450px;margin-left: -236px;">
                                            <!-- Search Input -->
                                            <div class="">
                                                <input type="text" class="form-control" id="searchTicker" placeholder="Type Expert, Ticker, or Keyword">
                                            </div>
                                
                                            <!-- Recent Searches Section -->
                                            <div class="mt-3 d-flex align-items-center justify-content-between">
                                                <span class="fw-semibold">Recent Searches</span>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnClearRecent">
                                                    Clear history
                                                </button>
                                            </div>
                                            
                                            <div class="row mt-2" id="recentWrap">
                                                <div class="col-lg-12">
                                                    <table class="table table-sm" id="recentTable"></table>
                                                </div>
                                            </div>
                                
                                            <!-- Popular Search Section -->
                                            <div class="mt-3">
                                                <span class="fw-semibold">Popular Search</span>
                                            </div>
                                
                                            <div class="row mt-3" id="popularWrap">
                                                <div class="col-lg-12">
                                                    <table class="table table-hover table-sm" id="overviewTable">
                                                        @foreach ($overview as $item)
                                                            <tr data-symbol="{{ $item->symbol }}" class="js-row" style="cursor:pointer">
                                                                <td class="text-nowrap fw-semibold">
                                                                    <a href="{{ route('companyoverview.show', $item->symbol) }}" class="text-decoration-none">
                                                                        {{ $item->symbol }}
                                                                    </a>
                                                                </td>
                                                                <td class="fw-bold small">{{ Str::limit($item->name, 20) }}</td>
                                                                <td class="text-nowrap small text-muted">{{ $item->exchange }}</td>
                                                                <td class="text-end">
                                                                    @if (!empty($item['market_capitalization']))
                                                                        <span class="badge bg-light text-dark">
                                                                            {{ format_marketcap($item['market_capitalization']) }}
                                                                        </span>
                                                                    @else
                                                                        <span class="text-muted">—</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </table>
                                                </div>
                                            </div>
                                            
                                            <!-- Search Spinner -->
                                            <div class="mt-2 small text-muted d-none" id="searchSpinner">Searching…</div>
                                        </ul>
                                    </li>
                                @endcanany

                                @can('portfolio')
                                    <li class="nav-item mx-2">
                                        <a class="nav-link" href="#">
                                            {{ __('Portfolio') }}
                                        </a>
                                    </li>
                                @endcan

                                @canany(['trending-news'])
                                    <li class="nav-item dropdown mx-1">
                                        <a class="nav-link dropdown-toggle" href="#" id="newsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            {{ __('Trending News') }}
                                        </a>
                                        <div class="dropdown-menu p-3 dropdown-menu-start" aria-labelledby="newsDropdown" style="min-width: 400px;">
                                            <div class="mb-3 border rounded pb-2">
                                                <a class="dropdown-item fw-bold text-wrap" href="#" style="white-space: normal;">
                                                    {{ __('U.S. Stock Futures Rise as Investors Await Nvidia’s (NVDA) Q2 Earnings') }}
                                                </a>
                                                <div class="row text-muted small">
                                                    <div class="col-6">
                                                        {{ __('7h ago') }}
                                                    </div>
                                                    <div class="col-6 text-end">
                                                        {{ __('NDX, SPX') }}
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="mb-3 border rounded pb-2">
                                                <a class="dropdown-item fw-bold text-wrap" href="#" style="white-space: normal;">
                                                    {{ __('Market Wrap: U.S. Stocks Rise as Investors Look Past Fed Governor’s Firing') }}
                                                </a>
                                                <div class="row text-muted small">
                                                    <div class="col-6">
                                                        {{ __('11h ago') }}
                                                    </div>
                                                    <div class="col-6 text-end">
                                                        {{ __('SPY, NDAQ') }}
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="mb-3 border rounded pb-2">
                                                <a class="dropdown-item fw-bold text-wrap" href="#" style="white-space: normal;">
                                                    {{ __('Alibaba’s (BABA) AI Bet Yet to Pay Off as Investors Eye Q1 Earnings Results') }}
                                                </a>
                                                <div class="row text-muted small">
                                                    <div class="col-6">
                                                        {{ __('50m ago') }}
                                                    </div>
                                                    <div class="col-6 text-end">
                                                        {{ __('BABA') }}
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="text-end">
                                                <a class="dropdown-item text-primary fw-semibold" href="#">
                                                    {{ __('More News >') }}
                                                </a>
                                            </div>
                                        </div>
                                    </li>
                                @endcanany

                                @canany(['personal-finance', 'how-to-use-tipranks', 'tipranks-labs', 'webinar-center', 'glossary', 'faqs', 'about-openalgo', 'contact-us', 'careers', 'reviews', 'mobile-app', 'enterprise-solutions', 'advertise-with-us', 'top-online-brokers', 'become-an-affiliate', 'openalgo-news-wire'])
                                    <li class="nav-item dropdown mx-1">
                                        <a class="nav-link dropdown-toggle" href="#" id="moreDropdown" role="button"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                            {{ __('More') }}
                                        </a>
                                        <div class="dropdown-menu dropdown-menu-start p-4" aria-labelledby="moreDropdown" style="min-width: 600px;">
                                            <div class="row">
                                                @canany(['personal-finance', 'how-to-use-tipranks', 'tipranks-labs', 'webinar-center', 'glossary', 'faqs'])
                                                    <div class="col-lg-4 border-end">
                                                        <h6 class="fw-bold text-dark dropdown-header d-flex align-items-center">
                                                            <i class="fas fa-graduation-cap me-2"></i>
                                                            {{ __('Education') }}
                                                        </h6>
                                                            @can('personal-finance')
                                                                <a class="dropdown-item" href="#">{{ __('Personal Finance') }}</a>
                                                            @endcan
                                                            @can('how-to-use-tipranks')
                                                                <a class="dropdown-item" href="#">{{ __('How To Use TipRanks') }}</a>
                                                            @endcan
                                                            @can('tipranks-labs')
                                                                <a class="dropdown-item" href="#">{{ __('TipRanks Labs') }}</a>
                                                            @endcan
                                                            @can('webinar-center')
                                                                <a class="dropdown-item" href="#">{{ __('Webinar Center') }}</a>
                                                            @endcan
                                                            @can('glossary')
                                                                <a class="dropdown-item" href="#">{{ __('Glossary') }}</a>
                                                            @endcan
                                                            @can('faqs')
                                                                <a class="dropdown-item" href="#">{{ __('FAQs') }}</a>
                                                            @endcan
                                                    </div>
                                                @endcanany

                                                @canany(['about-openalgo', 'contact-us', 'careers', 'reviews', 'mobile-app'])
                                                    <div class="col-lg-4 border-end">
                                                        <h6 class="fw-bold text-dark dropdown-header d-flex align-items-center">
                                                            <i class="far fa-address-card me-2"></i>
                                                            {{ __('About Us') }}
                                                        </h6>
                                                            @can('about-openalgo')
                                                                <a class="dropdown-item" href="#">{{ __('About OpenAlgo') }}</a>
                                                            @endcan
                                                            @can('contact-us')
                                                                <a class="dropdown-item" href="#">{{ __('Contact Us') }}</a>
                                                            @endcan
                                                            @can('careers')
                                                                <a class="dropdown-item" href="#">{{ __('Careers') }}</a>
                                                            @endcan
                                                            @can('reviews')
                                                                <a class="dropdown-item" href="#">{{ __('Reviews') }}</a>
                                                            @endcan
                                                            @can('mobile-app')
                                                                <a class="dropdown-item" href="#">{{ __('Mobile App') }}</a>
                                                            @endcan
                                                    </div>
                                                @endcanany

                                                @canany(['enterprise-solutions', 'advertise-with-us', 'top-online-brokers', 'become-an-affiliate', 'openalgo-news-wire'])
                                                    <div class="col-lg-4">
                                                        <h6 class="fw-bold text-dark dropdown-header d-flex align-items-center">
                                                            <i data-feather="briefcase" class="me-2"></i>
                                                            {{ __('Working With') }}
                                                        </h6>
                                                            @can('enterprise-solutions')
                                                                <a class="dropdown-item" href="#">{{ __('Enterprise Solutions') }}</a>
                                                            @endcan
                                                            @can('advertise-with-us')
                                                                <a class="dropdown-item" href="#">{{ __('Advertise With Us') }}</a>
                                                            @endcan
                                                            @can('top-online-brokers')
                                                                <a class="dropdown-item" href="#">{{ __('Top Online Brokers') }}</a>
                                                            @endcan
                                                            @can('become-an-affiliate')
                                                                <a class="dropdown-item" href="#">{{ __('Become an Affiliate') }}</a>
                                                            @endcan
                                                            @can('openalgo-news-wire')
                                                                <a class="dropdown-item" href="#">{{ __('OpenAlgo News Wire') }}</a>
                                                            @endcan
                                                    </div>
                                                @endcanany
                                            </div>

                                            <div class="row mt-3 pt-3 border-top">
                                                <div class="col-12">
                                                    <div class="fw-semibold mb-2">
                                                        {{ __('Follow Us') }}
                                                    </div>
                                                    <div class="d-flex gap-3">
                                                        <a href="#" class="text-dark"><i class="bi bi-facebook fs-5"></i></a>
                                                        <a href="#" class="text-dark"><i class="bi bi-twitter-x fs-5"></i></a>
                                                        <a href="#" class="text-dark"><i class="bi bi-linkedin fs-5"></i></a>
                                                        <a href="#" class="text-dark"><i class="bi bi-youtube fs-5"></i></a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </li>
                                @endcanany
                            </ul>
                        </div>
                    </div>
                </nav>
            </ul>
        </div>
        
        <div class="ms-auto">
            <ul class="list-unstyled">
                <li class="dropdown pc-h-item" data-bs-toggle="tooltip"
                    data-bs-original-title="{{ __('Language') }}" data-bs-placement="bottom">
                    <a class="pc-head-link head-link-primary dropdown-toggle arrow-none me-0"
                        data-bs-toggle="dropdown" href="#" role="button" aria-haspopup="false"
                        aria-expanded="false">
                        <i class="ti ti-language"></i>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end pc-h-dropdown">
                        @foreach ($languages as $language)
                            @if ($language != 'en')
                                <a href="{{ route('language.change', $language) }}"
                                    class="dropdown-item {{ $userLang == $language ? 'active' : '' }}">
                                    <span class="align-middle">{{ ucfirst($language) }}</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </li>
                <li class="dropdown pc-h-item pc-mega-menu d-none d-md-flex flex-wrap" data-bs-toggle="tooltip"
                    data-bs-original-title="{{ __('Theme Settings') }}" data-bs-placement="bottom">
                    <a href="#" class="pc-head-link head-link-secondary dropdown-toggle arrow-none me-0" data-bs-toggle="offcanvas" data-bs-target="#offcanvas_pc_layout">
                        <i class="ti ti-settings"></i>
                    </a>
                </li>
                <li class="dropdown pc-h-item header-user-profile">
                    <a class="pc-head-link head-link-primary dropdown-toggle arrow-none me-0" data-bs-toggle="dropdown" href="#" role="button" aria-haspopup="false" aria-expanded="false">
                        <img src="{{ auth()->user()->profile === 'avatar.png' || auth()->user()->profile === null ?  asset('assets/images/dummy/avatar.png') : asset('storage/' . auth()->user()->profile) }}" alt="user-image" class="user-avtar" />
                        <span>
                            <i class="ti ti-user-check"></i>
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown">
                        <div class="dropdown-header">
                            <h4>
                                {{ __('Welcome') }},
                                <span class="small text-muted">{{ \Auth::user()->name }}</span>
                            </h4>
                            <p class="text-muted">{{ \Auth::user()->type }}</p>
                            <div class="profile-notification-scroll position-relative" style="max-height: calc(100vh - 280px)">
                                <hr/>
                                @impersonating
                                    <a href="{{ route('impersonate.leave') }}" class="dropdown-item" data-actions="Account">
                                        <i class="ti ti-transfer-out"></i>
                                        <span>{{ __('Leave') }}</span>
                                    </a>
                                @else
                                    <a href="{{ route('logout') }}" class="dropdown-item"
                                    onclick="event.preventDefault(); document.getElementById('frm-logout').submit();">
                                        <i class="ti ti-logout"></i>
                                        <span>{{ __('Logout') }}</span>
                                    </a>

                                    <form id="frm-logout" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                @endImpersonating
                            </div>
                        </div>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</header>
<!-- Floating Menu untuk Mobile - DENGAN SEMUA KONTEN LENGKAP -->
<div class="mobile-floating-menu">
    <div class="floating-menu-container">
        <div class="floating-menu-items">
            <!-- Ideas Menu -->
            <div class="floating-menu-item" data-bs-toggle="collapse" data-bs-target="#ideasCollapse" aria-expanded="false" aria-controls="ideasCollapse">
                <div class="floating-menu-icon">
                    <i class="ti ti-bulb"></i>
                </div>
                <span class="floating-menu-text">Ideas</span>
            </div>

            <!-- Tool Menu -->
            <div class="floating-menu-item" data-bs-toggle="collapse" data-bs-target="#toolCollapse" aria-expanded="false" aria-controls="toolCollapse">
                <div class="floating-menu-icon">
                    <i class="ti ti-tool"></i>
                </div>
                <span class="floating-menu-text">Tool</span>
            </div>

            <!-- Screeners Menu -->
            <div class="floating-menu-item" data-bs-toggle="collapse" data-bs-target="#screenerCollapse" aria-expanded="false" aria-controls="screenerCollapse">
                <div class="floating-menu-icon">
                    <i class="ti ti-filter"></i>
                </div>
                <span class="floating-menu-text">Screeners</span>
            </div>

            <!-- AI Assistant Menu -->
            <div class="floating-menu-item" data-bs-toggle="collapse" data-bs-target="#aiCollapse" aria-expanded="false" aria-controls="aiCollapse">
                <div class="floating-menu-icon">
                    <i class="ti ti-star"></i>
                </div>
                <span class="floating-menu-text">AI</span>
            </div>

            <!-- Advance Tool Menu -->
            <div class="floating-menu-item" data-bs-toggle="collapse" data-bs-target="#advanceCollapse" aria-expanded="false" aria-controls="advanceCollapse">
                <div class="floating-menu-icon">
                    <i class="ti ti-settings"></i>
                </div>
                <span class="floating-menu-text">Advance</span>
            </div>
        </div>
    </div>

    <!-- Collapse Contents - SEMUA KONTEN LENGKAP -->
    <div class="collapse-container">
        
        <!-- Ideas Collapse - LENGKAP -->
        <div class="collapse collapse-content" id="ideasCollapse" data-bs-parent=".collapse-container">
            <div class="collapse-header">
                <h6 class="fw-bold mb-0">Ideas</h6>
                <button type="button" class="btn-close" data-bs-toggle="collapse" data-bs-target="#ideasCollapse" aria-label="Close"></button>
            </div>
            <div class="collapse-body">
                <!-- Stocks Section -->
                <h6 class="fw-bold text-dark dropdown-header d-flex align-items-center">
                    <i data-feather="star" class="me-2"></i>
                    {{ __('Stocks') }}
                </h6>
                @can('last-price-stock')
                    <a class="collapse-item" href="{{ route('last-price-stock.index') }}">
                        {{ __('Last Price Stock') }}
                        <span class="badge bg-secondary rounded-pill ms-1">{{ __('Popular') }}</span>
                    </a>
                @endcan
                @can('historical-earnings')
                    <a class="collapse-item" href="{{ route('historical-earnings.index') }}">
                        {{ __('Top Score Stocks') }}
                        <span class="badge bg-secondary rounded-pill ms-1">{{ __('Popular') }}</span>
                    </a>
                @endcan
                @can('market-status')
                    <a class="collapse-item" href="{{ route('market.status') }}">
                        {{ __('Market Status') }}
                        <span class="badge bg-success rounded-pill ms-1">{{ __('New') }}</span>
                    </a>
                @endcan
                @can('trading-simulation')
                    <a class="collapse-item" href="{{ route('tradingsimulasi.index') }}">
                        {{ __('Trading Simulation') }}
                    </a>
                @endcan
                @can('market-mover')
                    <a class="collapse-item" href="{{ route('market.movers') }}">
                        {{ __('Market Movers') }}
                    </a>
                @endcan
                @can('top-insider-stock')
                    <a class="collapse-item" href="{{ route('insider.index') }}">
                        {{ __('Top Insider Stock') }}
                    </a>
                @endcan
                @can('largest-companies')
                    <a class="collapse-item" href="{{ route('largest-companies.index') }}">
                        {{ __('Company by Market Cap') }}
                    </a>
                @endcan

                <!-- ETFs Section -->
                <h6 class="fw-bold text-dark dropdown-header mt-3 d-flex align-items-center">
                    <i data-feather="trending-up" class="me-2"></i>
                    {{ __('ETFs') }}
                </h6>
                @can('top-etfs-by-upside')
                    <a class="collapse-item fw-bold" href="#">
                        {{ __('Top ETFs by Upside') }}
                    </a>
                @endcan
                @can('top-etfs-by-smart-score')
                    <a class="collapse-item fw-bold" href="#">
                        {{ __('Top ETFs by Smart Score') }}
                    </a>
                @endcan
                @can('top-gainers-losers-active-etfs')
                    <a class="collapse-item fw-bold" href="#">
                        {{ __('Top Gainers / Losers / Active ETFs') }}
                    </a>
                @endcan

                <!-- Crypto Section -->
                <h6 class="fw-bold text-dark dropdown-header mt-3 d-flex align-items-center">
                    <i data-feather="cpu" class="me-2"></i>
                    {{ __('Crypto') }}
                </h6>
                @can('bitcoin')
                    <a class="collapse-item fw-bold" href="#">
                        {{ __('Bitcoin') }}
                        <span class="badge bg-secondary rounded-pill ms-1">{{ __('Popular') }}</span>
                    </a>
                @endcan
                @can('ethereum')
                    <a class="collapse-item fw-bold" href="#">
                        {{ __('Ethereum') }}
                    </a>
                @endcan

                <!-- Commodities Section -->
                <h6 class="fw-bold text-dark dropdown-header mt-3 d-flex align-items-center">
                    <i data-feather="box" class="me-2"></i>
                    {{ __('Commodities') }}
                </h6>
                @can('gold')
                    <a class="collapse-item fw-bold" href="#">
                        {{ __('Gold') }}
                    </a>
                @endcan

                <!-- Options Section -->
                <h6 class="fw-bold text-dark dropdown-header mt-3 d-flex align-items-center">
                    <i data-feather="filter" class="me-2"></i>
                    {{ __('Options') }}
                </h6>
                @can('unusual-options-activity')
                    <a class="collapse-item" href="{{ route('airtable.index') }}">
                        {{ __('Unusual Options Activity') }}
                        <span class="badge bg-secondary rounded-pill ms-1">{{ __('Popular') }}</span>
                    </a>
                @endcan

                <!-- Currency Section -->
                <h6 class="fw-bold text-dark dropdown-header mt-3 d-flex align-items-center">
                    <i data-feather="globe" class="me-2"></i>
                    {{ __('Currency') }}
                </h6>
                @can('eur-usd')
                    <a class="collapse-item fw-bold" href="#">
                        {{ __('EUR/USD') }}
                    </a>
                @endcan

                <!-- Pro Newsletters Section -->
                <h6 class="fw-bold text-dark dropdown-header mt-3 d-flex align-items-center">
                    <i data-feather="mail" class="me-2"></i>
                    {{ __('Pro Newsletters') }}
                </h6>
                @can('smart-investor')
                    <a class="collapse-item fw-bold" href="#">
                        {{ __('Smart Investor') }}
                        <span class="badge bg-secondary rounded-pill ms-1">{{ __('Popular') }}</span>
                    </a>
                @endcan
                @can('smart-dividend')
                    <a class="collapse-item fw-bold" href="#">
                        {{ __('Smart Dividend') }}
                    </a>
                @endcan
                @can('smart-growth')
                    <a class="collapse-item fw-bold" href="#">
                        {{ __('Smart Growth') }}
                        <span class="badge bg-success rounded-pill ms-1">{{ __('New') }}</span>
                    </a>
                @endcan
                @can('smart-value')
                    <a class="collapse-item fw-bold" href="#">
                        {{ __('Smart Value') }}
                        <span class="badge bg-success rounded-pill ms-1">{{ __('New') }}</span>
                    </a>
                @endcan
            </div>
        </div>

        <!-- Tool Collapse - LENGKAP -->
        <div class="collapse collapse-content" id="toolCollapse" data-bs-parent=".collapse-container">
            <div class="collapse-header">
                <h6 class="fw-bold mb-0">Tools</h6>
                <button type="button" class="btn-close" data-bs-toggle="collapse" data-bs-target="#toolCollapse" aria-label="Close"></button>
            </div>
            <div class="collapse-body">
                <!-- Research Tools -->
                <h6 class="fw-bold text-dark dropdown-header d-flex align-items-center">
                    <i data-feather="tool" class="me-2"></i>
                    {{ __('Research Tools') }}
                </h6>
                @can('trending-stocks')
                    <a class="collapse-item" href="{{ route('trending_stock.index') }}">
                        {{ __('Trending Stocks') }}
                    </a>
                @endcan
                @can('compare-stocks')
                    <a class="collapse-item" href="{{ route('stock.compare') }}">
                        {{ __('Compare Stocks') }}
                    </a>
                @endcan
                @can('compare-etfs')
                    <a class="collapse-item" href="{{ url('/comparetfs') }}">
                        {{ __('Compare ETFs') }}
                    </a>
                @endcan
                @can('trump-dashboard')
                    <a class="collapse-item" href="#">
                        {{ __('Trump Dashboard') }}
                        <span class="badge bg-success rounded-pill ms-1">New</span>
                    </a>
                @endcan

                <!-- Daily Feeds -->
                <h6 class="fw-bold text-dark dropdown-header mt-3 d-flex align-items-center">
                    <i data-feather="calendar" class="me-2"></i>
                    {{ __('Daily Feeds') }}
                </h6>
                @can('daily-analyst-ratings')
                    <a class="collapse-item" href="{{ route('daily-analis-rating.index') }}">
                        {{ __('Daily Analyst Ratings') }}
                    </a>
                @endcan
                @can('daily-insider-trading-tracker')
                    <a class="collapse-item" href="{{ route('sec.forms.index') }}">
                        {{ __('Daily Insider Trading Tracker') }}
                    </a>
                @endcan

                <!-- Calendars -->
                <h6 class="fw-bold text-dark dropdown-header mt-3 d-flex align-items-center">
                    <i data-feather="calendar" class="me-2"></i>
                    {{ __('Calendars') }}
                </h6>
                @can('earnings-calendar')
                    <a class="collapse-item" href="{{ route('earnings.calendar.lokal') }}">
                        {{ __('Earnings Calendar') }}
                    </a>
                @endcan
                @can('dividend-calendar')
                    <a class="collapse-item" href="{{ route('market.dividend_calendar', ['horizon' => '3month']) }}">
                        {{ __('Dividend Calendar') }}
                    </a>
                @endcan
                @can('economic-calendar')
                    <a class="collapse-item" href="{{ route('economic.calendar') }}">
                        {{ __('Economic Calendar') }}
                    </a>
                @endcan
                @can('ipo-calendar')
                    <a class="collapse-item" href="{{ route('pos.index') }}">
                        {{ __('IPO Calendar') }}
                    </a>
                @endcan
                @can('stock-splits')
                    <a class="collapse-item" href="{{ route('stocksplits.index') }}">
                        {{ __('Stock Splits') }}
                    </a>
                @endcan
                @can('stock-buybacks')
                    <a class="collapse-item" href="{{ route('stockbuyback.index') }}">
                        {{ __('Stock Buybacks') }}
                    </a>
                @endcan
                @can('market-holidays')
                    <a class="collapse-item" href="{{ route('market.holidays') }}">
                        {{ __('Market Holidays') }}
                    </a>
                @endcan

                <!-- Calculators -->
                <h6 class="fw-bold text-dark dropdown-header mt-3 d-flex align-items-center">
                    <i class="fas fa-calculator me-2"></i>
                    {{ __('Calculators') }}
                </h6>
                @can('dividend-calculator')
                    <a class="collapse-item" href="{{ route('dividend.index') }}">
                        {{ __('Dividend Calculator') }}
                    </a>
                @endcan
                @can('dividend-yield-calculator')
                    <a class="collapse-item" href="{{ route('dividendyield.index') }}">
                        {{ __('Dividend Yield Calculator') }}
                    </a>
                @endcan
                @can('options-profit-calculator')
                    <a class="collapse-item" href="{{ route('options.calculator') }}">
                        {{ __('Options Profit Calculator') }}
                    </a>
                @endcan
                @can('economic-indicators')
                    <a class="collapse-item d-flex align-items-center" href="{{ route('economic.dashboard') }}">
                        <i data-feather="activity" class="me-2"></i>
                        {{ __('Economic Indicators') }}
                    </a>
                @endcan
                @can('inflation-rate')
                    <a class="collapse-item fw-bold" href="#">
                        {{ __('Inflation Rate') }}
                    </a>
                @endcan
                @can('unemployment-rate')
                    <a class="collapse-item" href="{{ route('unem.chart') }}">
                        {{ __('Unemployment Rate') }}
                    </a>
                @endcan
            </div>
        </div>

        <!-- Screeners Collapse - LENGKAP -->
        <div class="collapse collapse-content" id="screenerCollapse" data-bs-parent=".collapse-container">
            <div class="collapse-header">
                <h6 class="fw-bold mb-0">Screeners</h6>
                <button type="button" class="btn-close" data-bs-toggle="collapse" data-bs-target="#screenerCollapse" aria-label="Close"></button>
            </div>
            <div class="collapse-body">
                @can('stock-screener')
                    <a class="collapse-item" href="{{ route('screener.index') }}">
                        {{ __('Stock Screener') }}
                    </a>
                @endcan
                @can('etf-screener')
                    <a class="collapse-item" href="#">
                        {{ __('ETF Screener') }}
                        <span class="badge bg-secondary rounded-pill ms-1">{{ __('Popular') }}</span>
                    </a>
                @endcan
                @can('penny-stock-screener')
                    <a class="collapse-item" href="{{ route('pennystock.index') }}">
                        {{ __('Penny Stock Screener') }}
                    </a>
                @endcan
                @can('technical-analysis-screener')
                    <a class="collapse-item" href="{{ route('tas.technical-analysis-screener.index') }}">
                        {{ __('Technical Analysis Screener') }}
                    </a>
                @endcan
            </div>
        </div>

        <!-- AI Collapse - LENGKAP -->
        <div class="collapse collapse-content" id="aiCollapse" data-bs-parent=".collapse-container">
            <div class="collapse-header">
                <h6 class="fw-bold mb-0">AI Assistant</h6>
                <button type="button" class="btn-close" data-bs-toggle="collapse" data-bs-target="#aiCollapse" aria-label="Close"></button>
            </div>
            <div class="collapse-body">
                @can('ai-prediction')
                    <a class="collapse-item d-flex align-items-center" href="{{ route('prediksi.index') }}">
                        <i class="fas fa-chart-line text-primary me-2"></i>
                        {{ __('AI Prediction') }}
                    </a>
                @endcan
                @can('ai-chat')
                    <a class="collapse-item d-flex align-items-center" href="{{ route('ai.chat.form')}}">
                        <i class="fas fa-comments text-success me-2"></i>
                        {{ __('AI Chat') }}
                    </a>
                @endcan
                @can('ai-analysis')
                    <a class="collapse-item d-flex align-items-center" href="{{ route('full-ai-analys.fullai.index') }}">
                        <i class="fas fa-brain text-warning me-2"></i>
                        {{ __('AI Analysis') }}
                    </a>
                @endcan
            </div>
        </div>

        <!-- Advance Tool Collapse - LENGKAP -->
        <div class="collapse collapse-content" id="advanceCollapse" data-bs-parent=".collapse-container">
            <div class="collapse-header">
                <h6 class="fw-bold mb-0">Advance Tool</h6>
                <button type="button" class="btn-close" data-bs-toggle="collapse" data-bs-target="#advanceCollapse" aria-label="Close"></button>
            </div>
            <div class="collapse-body">
                <!-- Search Input -->
                <div class="mb-3">
                    <input type="text" class="form-control form-control-sm" id="mobileSearchTicker" placeholder="Search ticker...">
                </div>
                
                <!-- Recent Searches Section -->
                <div class="mt-3 d-flex align-items-center justify-content-between">
                    <span class="fw-semibold">Recent Searches</span>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnClearRecentMobile">
                        Clear history
                    </button>
                </div>
                
                <div class="row mt-2" id="mobileRecentWrap">
                    <div class="col-12">
                        <table class="table table-sm" id="mobileRecentTable"></table>
                    </div>
                </div>

                <!-- Popular Search Section -->
                <div class="mt-3">
                    <span class="fw-semibold">Popular Search</span>
                </div>
                
                <div class="row mt-2" id="mobilePopularWrap">
                    <div class="col-12">
                        <table class="table table-sm" id="mobileOverviewTable">
                            @foreach ($overview as $item)
                                <tr data-symbol="{{ $item->symbol }}" class="js-row" style="cursor:pointer">
                                    <td class="text-nowrap fw-semibold">
                                        <a href="{{ route('companyoverview.show', $item->symbol) }}">{{ $item->symbol }}</a>
                                    </td>
                                    <td class="fw-bold">{{ Str::limit($item->name, 15) }}</td>
                                    <td class="text-nowrap text-muted">{{ $item->exchange }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- CSS untuk Floating Menu -->
<style>
.mobile-floating-menu {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    z-index: 1030;
    background: white;
    border-top: 1px solid #e9ecef;
    box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
    display: none;
}

.floating-menu-container {
    max-width: 100%;
    margin: 0 auto;
}

.floating-menu-items {
    display: flex;
    justify-content: space-around;
    align-items: center;
    padding: 8px 0;
}

.floating-menu-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    cursor: pointer;
    padding: 5px 8px;
    border-radius: 8px;
    transition: all 0.3s ease;
    flex: 1;
    max-width: 20%;
    border: none;
    background: none;
}

.floating-menu-item:hover {
    background-color: #f8f9fa;
}

.floating-menu-item[aria-expanded="true"] {
    background-color: #e7f1ff;
}

.floating-menu-icon {
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 4px;
    color: #6c757d;
}

.floating-menu-item[aria-expanded="true"] .floating-menu-icon {
    color: #0d6efd;
}

.floating-menu-text {
    font-size: 10px;
    font-weight: 500;
    color: #6c757d;
    text-align: center;
    line-height: 1.2;
}

.floating-menu-item[aria-expanded="true"] .floating-menu-text {
    color: #0d6efd;
}

.collapse-container {
    position: fixed;
    bottom: 60px;
    left: 0;
    right: 0;
    z-index: 1031;
    display: none;
}

.collapse-content {
    background: white;
    border-radius: 12px 12px 0 0;
    box-shadow: 0 -4px 20px rgba(0,0,0,0.15);
    max-height: 75vh;
    overflow-y: auto;
    margin: 0 10px;
    border: 1px solid #e9ecef;
}

.collapse-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    border-bottom: 1px solid #e9ecef;
    background: white;
    position: sticky;
    top: 0;
    z-index: 1;
    border-radius: 12px 12px 0 0;
}

.collapse-body {
    padding: 1rem;
}

.collapse-item {
    display: block;
    padding: 0.75rem 0;
    color: #495057;
    text-decoration: none;
    border-bottom: 1px solid #f8f9fa;
    transition: all 0.2s ease;
    width: 100%;
    text-align: left;
    background: none;
    border: none;
}

.collapse-item:hover {
    color: #0d6efd;
    background-color: #f8f9fa;
}

/* MEDIA QUERY: Tampil hanya di mobile */
@media (max-width: 991.98px) {
    .mobile-floating-menu {
        display: block !important;
    }
    .collapse-container {
        display: block;
    }
}

@media (min-width: 992px) {
    .mobile-floating-menu {
        display: none !important;
    }
    .collapse-container {
        display: none !important;
    }
}
@media (max-width: 575.98px) {
    .pc-header .pc-h-item .pc-h-dropdown {
        left: -114px !important;
        /* right: 12px !important; */
        /* min-width: calc(100vw - 24px); */
        /* max-width: calc(100vw - 24px); */
    }
}
</style>

<!-- JavaScript untuk Floating Menu -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Inisialisasi collapse Bootstrap
    const collapseElements = document.querySelectorAll('.collapse');
    
    collapseElements.forEach(collapse => {
        collapse.addEventListener('show.bs.collapse', function() {
            const targetId = this.id;
            const menuItem = document.querySelector(`[data-bs-target="#${targetId}"]`);
            if (menuItem) {
                menuItem.setAttribute('aria-expanded', 'true');
            }
        });
        
        collapse.addEventListener('hide.bs.collapse', function() {
            const targetId = this.id;
            const menuItem = document.querySelector(`[data-bs-target="#${targetId}"]`);
            if (menuItem) {
                menuItem.setAttribute('aria-expanded', 'false');
            }
        });
    });
    
    // Close collapse ketika klik di luar
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.mobile-floating-menu') && 
            !e.target.closest('.collapse-content')) {
            const openCollapses = document.querySelectorAll('.collapse.show');
            openCollapses.forEach(collapse => {
                const bsCollapse = bootstrap.Collapse.getInstance(collapse);
                if (bsCollapse) {
                    bsCollapse.hide();
                }
            });
        }
    });
});
</script>