
@php
    $users = \Auth::user();
    $languages = \App\Models\Custom::languages();
    $userLang = \Auth::user()->lang;
    $profile = asset(Storage::url('upload/profile'));
@endphp

<style>
    @media (min-width: 992px) {
        .navbar-nav .dropdown>.dropdown-menu {
            display: none;
        }

        .navbar-nav .dropdown:hover>.dropdown-menu {
            display: block;
            width: 800px;
        }



        .navbar-nav .dropdown-toggle::after {
            display: none;
        }

    }
</style>

<header class="pc-header">
    <div class="header-wrapper"><!-- [Mobile Media Block] start -->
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



                {{-- <li class="dropdown pc-h-item d-md-none" data-bs-toggle="tooltip" title="Market & Stocks"
                    data-bs-placement="bottom">
                    <a class="pc-head-link head-link-primary dropdown-toggle arrow-none me-0" data-bs-toggle="dropdown"
                        href="#" role="button" aria-haspopup="false" aria-expanded="false">
                        <i data-feather="command"></i>
                    </a>
                    <div class="dropdown-menu dropdown-menu-start pc-h-dropdown">
                        <a href="{{ route('last-price-stock.index') }}"
                            class="dropdown-item">{{ __('Last Price Stock') }}</a>
                        <a href="{{ route('historical-earnings.index') }}"
                            class="dropdown-item">{{ __('Top Score') }}</a>
                        <a href="{{ route('market.status') }}" class="dropdown-item">{{ __('Market Status') }}</a>
                        <a href="{{ route('tradingsimulasi.index') }}"
                            class="dropdown-item">{{ __('Trading Simulation') }}</a>
                        <a href="{{ route('prediksi.index') }}" class="dropdown-item">{{ __('AI Prediction') }}</a>
                        <a href="{{ route('ai.chat.api') }}" class="dropdown-item">{{ __('AI Chat') }}</a>
                        <a href="{{ route('fullai.index') }}" class="dropdown-item">{{ __('AI Analys') }}</a>
                        <a href="{{ route('screener.index') }}" class="dropdown-item">{{ __('Stock Screener') }}</a>
                    </div>
                </li> --}}
            </ul>
        </div>







        <div class="ms-auto">




            <ul class="list-unstyled">
                {{-- <li class="container d-none d-md-flex flex-wrap">
                    <ul class="nav me-auto">
                        <li class="nav-item pc-h-item">
                            <a href="{{ route('last-price-stock.index') }}"
                                class="nav-link px-2 {{ request()->routeIs('last-price-stock.*') ? 'pc-head-link-active head-link-secondary' : '' }}">
                                {{ __('Last Price Stock') }}
                            </a>
                        </li>
                        <li class="nav-item pc-h-item">
                            <a href="{{ route('historical-earnings.index') }}"
                                class="nav-link px-2 {{ request()->routeIs('historical-earnings.*') ? 'pc-head-link-active head-link-secondary' : '' }}">
                                {{ __('Top Score') }}
                            </a>
                        </li>
                        <li class="nav-item pc-h-item">
                            <a href="{{ route('market.status') }}"
                                class="nav-link px-2 {{ request()->routeIs('market.*') ? 'pc-head-link-active head-link-secondary' : '' }}">
                                {{ __('Market Status') }}
                            </a>
                        </li>
                        <li class="nav-item pc-h-item">
                            <a href="{{ route('tradingsimulasi.index') }}"
                                class="nav-link px-2 {{ request()->routeIs('tradingsimulasi.*') ? 'pc-head-link-active head-link-secondary' : '' }}">
                                {{ __('Trading Simulation') }}
                            </a>
                        </li>
                        <li class="nav-item pc-h-item">
                            <a href="{{ route('prediksi.index') }}"
                                class="nav-link px-2 {{ request()->routeIs('prediksi.*') ? 'pc-head-link-active head-link-secondary' : '' }}">
                                {{ __('AI Prediction') }}
                            </a>
                        </li>
                        <li class="nav-item pc-h-item">
                            <a href="{{ route('ai.chat.api') }}"
                                class="nav-link px-2 {{ request()->routeIs('ai.chat.*') ? 'pc-head-link-active head-link-secondary' : '' }}">
                                {{ __('AI Chat') }}
                            </a>
                        </li>
                        <li class="nav-item pc-h-item">
                            <a href="{{ route('fullai.index') }}"
                                class="nav-link px-2 {{ request()->routeIs('fullai.*') ? 'pc-head-link-active head-link-secondary' : '' }}">
                                {{ __('AI Analys') }}
                            </a>
                        </li>
                        <li class="nav-item pc-h-item">
                            <a href="{{ route('screener.index') }}"
                                class="nav-link px-2 {{ request()->routeIs('screener.*') ? 'pc-head-link-active head-link-secondary' : '' }}">
                                {{ __('Stock Screener') }}
                            </a>
                        </li>
                    </ul>
                </li> --}}


                <nav class="navbar navbar-expand-lg text-left">
                    <div class="container">


                        <div class="collapse navbar-collapse" id="navbarMenu">
                            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                                <!-- Home dengan submenu -->
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle" href="#" id="megaDropdown" role="button"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                        Ideas
                                    </a>
                                    <div class="dropdown-menu p-4" aria-labelledby="megaDropdown">
                                        <div class="row">
                                            <!-- Kolom 1 -->
                                            <div class="col-lg-4">
                                                <h6 class="dropdown-header">Stocks</h6>
                                                <a class="dropdown-item" href="#">Top Analyst Stocks <span
                                                        class="badge bg-secondary">Popular</span></a>
                                                <a class="dropdown-item" href="#">Top Smart Score Stocks <span
                                                        class="badge bg-secondary">Popular</span></a>
                                                <a class="dropdown-item" href="#">AI Analyst Top Stocks <span
                                                        class="badge bg-success">New</span></a>
                                                <a class="dropdown-item" href="#">Top Insiders Stocks</a>
                                                <a class="dropdown-item" href="#">Market Movers</a>
                                                <a class="dropdown-item" href="#">TipRanks 50 Index</a>
                                                <a class="dropdown-item" href="#">AI Stocks</a>
                                                <a class="dropdown-item" href="#">Largest Companies by Market
                                                    Cap</a>
                                            </div>

                                            <!-- Kolom 2 -->
                                            <div class="col-lg-4">
                                                <h6 class="dropdown-header">ETFs</h6>
                                                <a class="dropdown-item" href="#">Top ETFs by Upside</a>
                                                <a class="dropdown-item" href="#">Top ETFs by Smart Score</a>
                                                <a class="dropdown-item" href="#">Top Gainers / Losers / Active
                                                    ETFs</a>

                                                <h6 class="dropdown-header mt-3">Crypto</h6>
                                                <a class="dropdown-item" href="#">Bitcoin <span
                                                        class="badge bg-secondary">Popular</span></a>
                                                <a class="dropdown-item" href="#">Ethereum</a>

                                                <h6 class="dropdown-header mt-3">Commodities</h6>
                                                <a class="dropdown-item" href="#">Gold</a>
                                            </div>

                                            <!-- Kolom 3 -->
                                            <div class="col-lg-4">
                                                <h6 class="dropdown-header">Options</h6>
                                                <a class="dropdown-item" href="#">Unusual Options Activity <span
                                                        class="badge bg-secondary">Popular</span></a>

                                                <h6 class="dropdown-header mt-3">Currency</h6>
                                                <a class="dropdown-item" href="#">EUR/USD</a>

                                                <h6 class="dropdown-header mt-3">Pro Newsletters</h6>
                                                <a class="dropdown-item" href="#">Smart Investor <span
                                                        class="badge bg-secondary">Popular</span></a>
                                                <a class="dropdown-item" href="#">Smart Dividend</a>
                                                <a class="dropdown-item" href="#">Smart Growth <span
                                                        class="badge bg-success">New</span></a>
                                                <a class="dropdown-item" href="#">Smart Value <span
                                                        class="badge bg-success">New</span></a>
                                            </div>
                                        </div>
                                    </div>
                                </li>


                                <!-- Shop dengan submenu -->
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle" href="#" id="shopDropdown" role="button"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                        Tool
                                    </a>
                                    <ul class="dropdown-menu" aria-labelledby="shopDropdown">
                                        <li><a class="dropdown-item" href="#">Fresh Food</a></li>
                                        <li><a class="dropdown-item" href="#">Mixed Fruits</a></li>
                                        <li><a class="dropdown-item" href="#">Bananas & Plantains</a></li>
                                    </ul>
                                </li>

                                <li class="nav-item">
                                    <a class="nav-link" href="#">Screener</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#">Blogs</a>
                                </li>
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle" href="#" id="pagesDropdown"
                                        role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        Pages
                                    </a>
                                    <ul class="dropdown-menu" aria-labelledby="pagesDropdown">
                                        <li><a class="dropdown-item" href="#">About Us</a></li>
                                        <li><a class="dropdown-item" href="#">Contact Us</a></li>
                                        <li><a class="dropdown-item" href="#">FAQ</a></li>
                                    </ul>
                                </li>

                                <li class="nav-item">
                                    <a class="nav-link text-danger" href="#">Buy Vegist <span
                                            class="badge bg-danger">HOT</span></a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </nav>









                <li class="dropdown pc-h-item" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Language') }}"
                    data-bs-placement="bottom">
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
                    <a href="#" class="pc-head-link head-link-secondary dropdown-toggle arrow-none me-0"
                        data-bs-toggle="offcanvas" data-bs-target="#offcanvas_pc_layout">
                        <i class="ti ti-settings"></i>
                    </a>
                </li>
                <li class="dropdown pc-h-item header-user-profile">
                    <a class="pc-head-link head-link-primary dropdown-toggle arrow-none me-0"
                        data-bs-toggle="dropdown" href="#" role="button" aria-haspopup="false"
                        aria-expanded="false">
                        <img src="{{ !empty(auth()->user()->memberProfile->image) ? asset('storage/' . auth()->user()->memberProfile->image) : $profile . '/avatar.png' }}"
                            alt="user-image" class="user-avtar" />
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

                            <div class="profile-notification-scroll position-relative"
                                style="max-height: calc(100vh - 280px)">
                                <hr />
                                {!! Form::open(['method' => 'DELETE', 'route' => ['setting.account.delete']]) !!}
                                <a href="#" class="dropdown-item common_confirm_dialog" data-actions="Account">
                                    <i class="ti ti-user-x"></i>
                                    <span>{{ __('Account Delete') }}</span>
                                </a>
                                {!! Form::close() !!}
                                @impersonating()
                                    <a href="{{ route('impersonate.leave') }}" class="dropdown-item"
                                        data-actions="Account">
                                        <i class="ti ti-transfer-out"></i>
                                        <span>{{ __('Leave') }}</span>
                                    </a>
                                @endImpersonating
                                <a href="{{ route('logout') }}" class="dropdown-item"
                                    onclick="event.preventDefault(); document.getElementById('frm-logout').submit();">
                                    <i class="ti ti-logout"></i>
                                    <span>{{ __('Logout') }}</span>
                                    <form id="frm-logout" action="{{ route('logout') }}" method="POST"
                                        class="d-none">
                                        {{ csrf_field() }}
                                    </form>
                                </a>
                            </div>
                        </div>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</header>
