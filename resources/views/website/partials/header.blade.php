<header class="header-section-33">
    <div id="header-sticky" class="header-1 header-3">
        <div class="container-fluid">
            <div class="mega-menu-wrapper">
                <div class="header-main">
                    <div class="header-left">
                        <div class="logo">
                            <a href="{{ route('website.home') }}" class="header-logo">
                                @if(settings()['company_logo'])
                                    <img src="{{ asset('storage/' . settings()['company_logo']) }}" alt="logo-img">
                                @else
                                    <img src="{{ asset('assets/images/dummy/logo.png') }}" alt="logo-img">
                                @endif
                            </a>
                        </div>
                    </div>
                    <div class="header-middle">
                        <div class="mean__menu-wrapper">
                            <div class="main-menu">
                                <nav id="mobile-menu">
                                    <ul>
                                        <li>
                                            <a href="{{ route('website.home') }}">
                                                {{ __('Home') }}
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route('website.home') }}#pricing">
                                                {{ __('Pricing') }}
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route('website.faq') }}">
                                                {{ __("FAQ's") }}
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route('login') }}">
                                                {{ __('Login') }}
                                            </a>
                                        </li>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                    </div>
                    <div class="header-right d-flex justify-content-end align-items-center">
                        <div class="header-button ms-4">
                            <a href="{{ route('register') }}" class="theme-btn">
                                <span>
                                    Get Started
                                    <i class="fas fa-arrow-circle-right"></i>
                                </span>
                            </a>
                        </div>
                        <div class="header__hamburger d-block d-xl-none my-auto">
                            <div class="sidebar__toggle">
                                <i class="fas fa-bars"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
