@php
    $admin_logo = getSettingsValByNameLogo();
    $ids = parentId();
    $authUser = \App\Models\User::find($ids);
    $routeName = \Request::route()->getName();
    $pricing_feature_settings = getSettingsValByIdName(1, 'pricing_feature');
@endphp
<nav class="pc-sidebar">
    <div class="navbar-wrapper">
        <div class="m-header">
        <a href="{{ route('dashboard') }}" class="b-brand text-primary">
            <img src="{{ isset($settings['company_logo']) && !empty($settings['company_logo']) 
                    ? asset('storage/' . $settings['company_logo']) 
                    : asset('assets/images/dummy/logo.png') }}"
                alt="Company Logo" 
                class="logo logo-lg"
            />
        </a>
        </div>
        <div class="navbar-content">
            <ul class="pc-navbar">
                <li class="pc-item pc-caption">
                    <label>{{ __('Home') }}</label>
                    <i class="ti ti-dashboard"></i>
                </li>
                <li class="pc-item {{ request()->routeIs(['dashboard', 'home','web.home']) ? 'active' : '' }}">
                    <a href="{{ route('dashboard') }}" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-dashboard"></i></span>
                        <span class="pc-mtext">{{ __('Dashboard') }}</span>
                    </a>
                </li>
                @canany(['manage-user', 'manage-module', 'manage-permission',  'manage-role'])
                    <li class="pc-item pc-hasmenu {{ request()->routeIs(['users.*', 'role.*', 'module.*', 'permission.*']) ? 'pc-trigger active' : '' }}">
                        <a class="pc-link">
                            <span class="pc-micon">
                                <i class="ti ti-users"></i>
                            </span>
                            <span class="pc-mtext">{{ __('Staff Management') }}</span>
                            <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                        </a>
                        <ul class="pc-submenu">
                            @can('manage-user')
                                <li class="pc-item {{ request()->routeIs('users.*') ? 'active' : '' }}">
                                    <a class="pc-link" href="{{ route('users.index') }}">
                                        <span class="pc-mtext">{{ __('Users') }}</span>
                                    </a>
                                </li>
                            @endcan

                            @can('manage-module')
                                <li class="pc-item {{ request()->routeIs('module.*') ? 'active' : '' }}">
                                    <a class="pc-link" href="{{ route('module.index') }}">
                                        <span class="pc-mtext">{{ __('Modules') }}</span>
                                    </a>
                                </li>
                            @endcan

                            @can('manage-permission')
                                <li class="pc-item {{ request()->routeIs('permission.*') ? 'active' : '' }}">
                                    <a class="pc-link" href="{{ route('permission.index') }}">
                                        <span class="pc-mtext">{{ __('Permissions') }}</span>
                                    </a>
                                </li>
                            @endcan

                            @can('manage-role')
                                <li class="pc-item {{ request()->routeIs('role.*') ? 'active' : '' }}">
                                    <a class="pc-link" href="{{ route('role.index') }}">
                                        <span class="pc-mtext">{{ __('Roles') }}</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcanany

                @canany(['manage-account', 'manage-suspension', 'manage-plan-membership'])
                    <li class="pc-item pc-caption">
                        <label>{{ __('Business Management') }}</label>
                        <i class="ti ti-chart-arcs"></i>
                    </li>

                    @can('manage-account')
                        <li class="pc-item {{ request()->routeIs('member.admin.*') ? 'active' : '' }}">
                            <a class="pc-link" href="{{ route('member.admin.index') }}">
                                <span class="pc-micon"><i data-feather="user"></i></span>
                                <span class="pc-mtext">{{ __('Account Member') }}</span>
                            </a>
                        </li>
                    @endcan

                    @can('manage-suspension')
                        <li class="pc-item {{ request()->routeIs('membership-suspension.*') ? 'active' : '' }}">
                            <a class="pc-link" href="{{ route('membership-suspension.index') }}">
                                <span class="pc-micon"><i data-feather="user-x"></i></span>
                                <span class="pc-mtext">{{ __('Suspension Member') }}</span>
                            </a>
                        </li>
                    @endcan

                    @can('manage-features-detail')
                        <li class="pc-item {{ request()->routeIs('admin.feature.detail.*') ? 'active' : '' }}">
                            <a class="pc-link" href="{{ route('admin.feature.detail.index') }}">
                                <span class="pc-micon"><i data-feather="clipboard"></i></span>
                                <span class="pc-mtext">{{ __('Features Detail') }}</span>
                            </a>
                        </li>
                    @endcan

                    @can('manage-plan-membership')
                        <li class="pc-item {{ request()->routeIs('admin.plan.membership.*') ? 'active' : '' }}">
                            <a class="pc-link" href="{{ route('admin.plan.membership.index') }}">
                                <span class="pc-micon"><i data-feather="file-text"></i></span>
                                <span class="pc-mtext">{{ __('Plan Membership') }}</span>
                            </a>
                        </li>
                    @endcan

                    @can('manage membership')
                        <li class="pc-item {{ in_array($routeName, ['membership.index']) ? 'active' : '' }}">
                            <a class="pc-link" href="{{ route('membership.index') }}">
                                <span class="pc-micon"><i data-feather="clipboard"></i></span>
                                <span class="pc-mtext">{{ __('Membership') }}</span>
                            </a>
                        </li>
                    @endcan
                @endcanany

                @canany(['manage-profile-member', 'manage-subscription-plan'])
                    <li class="pc-item pc-caption">
                        <label>{{ __('Data Member') }}</label>
                        <i class="ti ti-chart-arcs"></i>
                    </li>
                    @can('manage-profile-member')
                        <li class="pc-item {{ in_array($routeName, ['member.profile.*']) ? 'active' : '' }}">
                            <a class="pc-link" href="{{ route('member.profile.index') }}">
                                <span class="pc-micon"><i data-feather="user"></i></span>
                                <span class="pc-mtext">{{ __('Profile Member') }}</span>
                            </a>
                        </li>
                    @endcan
                    @can('manage-subscription-plan')
                        <li class="pc-item {{ request()->routeIs('subscription.plan.*') ? 'active' : '' }}">
                            <a class="pc-link" href="{{ route('subscription.plan.index') }}">
                                <span class="pc-micon"><i data-feather="credit-card"></i></span>
                                <span class="pc-mtext">{{ __('Subscription Plan') }}</span>
                            </a>
                        </li>
                    @endcan
                @endcanany
                
                @canany(['manage-home-page', 'manage-page', 'manage-faq', 'manage-footer', 'manage-auth-page', 'manage-setting', 'manage-setting-member', 'manage-banner', 'manage-our-service'])
                    <li class="pc-item pc-caption">
                        <label>{{ __('System Settings') }}</label>
                        <i class="ti ti-chart-arcs"></i>
                    </li>

                    @canany(['manage-home-page', 'manage-page', 'manage-faq', 'manage-footer', 'manage-auth-page', 'manage-banner', 'manage-our-service'])
                        <li class="pc-item pc-hasmenu {{ request()->routeIs(['homepage.*', 'FAQ.*', 'pages.*', 'footerSetting', 'settings.*', 'settings.banner.*', 'settings.our-service.*']) ? 'pc-trigger active' : '' }}">
                            <a class="pc-link">
                                <span class="pc-micon"><i class="ti ti-layout-rows"></i></span>
                                <span class="pc-mtext">{{ __('CMS') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu" style="display: {{ request()->routeIs(['homepage.*', 'FAQ.*', 'pages.*', 'footerSetting', 'settings.*', 'settings.banner.*', 'settings.our-service.*']) ? 'block' : 'none' }}">
                                
                                @can('manage-banner')
                                    <li class="pc-item">
                                        <a href="{{ route('settings.banner.index') }}" class="pc-link">{{ __('Banner Page') }}</a>
                                    </li>
                                @endcan

                                @can('manage-footer')
                                    <li class="pc-item">
                                        <a href="{{ route('settings.footer.index') }}" class="pc-link">{{ __('Footer Page') }}</a>
                                    </li>                                
                                @endcan

                                @can('manage-our-service')
                                    <li class="pc-item">
                                        <a href="{{ route('settings.our-service.index') }}" class="pc-link">{{ __('Our Service') }}</a>
                                    </li>
                                @endcan

                                @can('manage-page')
                                    <li class="pc-item {{ $routeName == 'pages.index' ? 'active' : '' }}">
                                        <a href="{{ route('pages.index') }}" class="pc-link">{{ __('Custom Page') }}</a>
                                    </li>
                                @endcan

                                @can('manage-faq')
                                    <li class="pc-item {{ request()->routeIs('FAQ.*') ? 'active' : '' }}">
                                        <a href="{{ route('FAQ.index') }}" class="pc-link">{{ __('FAQ') }}</a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endcanany

                    @canany(['manage-setting', 'manage-setting-member'])
                        <li class="pc-item {{ $routeName == 'setting.*' ? 'active' : '' }}">
                            <a href="{{ route('setting.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-settings"></i></span>
                                <span class="pc-mtext">{{ __('Settings') }}</span>
                            </a>
                        </li>
                    @endcanany
                @endcanany
            </ul>

            <div class="w-100 text-center">
                <div class="badge theme-version badge rounded-pill bg-light text-dark f-12"></div>
            </div>
        </div>
    </div>
</nav>
