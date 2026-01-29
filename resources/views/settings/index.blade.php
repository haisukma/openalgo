@extends('layouts.app')
@section('page-title')
    {{ __('System Settings') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('System Settings') }}</li>
@endsection
@php
    $admin_logo = getSettingsValByNameLogo();
    $profile = asset(Storage::url('upload/profile'));
    $activeTab = session('tab', 'user_profile_settings');
@endphp
@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-4">
                            <ul class="nav flex-column nav-tabs account-tabs mb-3" id="myTab" role="tablist">
                                @canany(['manage-account-settings', 'manage-account-member'])                                    
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'user_profile_settings' ? ' active ' : '' }}"
                                            id="profile-tab-1" data-bs-toggle="tab" href="#user_profile_settings"
                                            role="tab" aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-user-check me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('User Profile') }}</h5>
                                                    <small class="text-muted">{{ __('User Account Profile Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endcanany
                                @canany(['manage-password-settings', 'manage-password-member'])                                    
                                    <li class="nav-item">
                                        <a class="nav-link  {{ empty($activeTab) || $activeTab == 'password_settings' ? ' active ' : '' }}"
                                            id="profile-tab-2" data-bs-toggle="tab" href="#password_settings" role="tab"
                                            aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-key me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Password') }}</h5>
                                                    <small class="text-muted">{{ __('Password Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endcanany
                                @canany(['manage-general-settings'])                                    
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'general_settings' ? ' active ' : '' }}"
                                            id="profile-tab-3" data-bs-toggle="tab" href="#general_settings" role="tab"
                                            aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-settings me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('General') }}</h5>
                                                    <small class="text-muted">{{ __('General Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endcan
                                @can('manage-company-settings')
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'company_settings' ? ' active ' : '' }}"
                                            id="profile-tab-4" data-bs-toggle="tab" href="#company_settings" role="tab"
                                            aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-building me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Company') }}</h5>
                                                    <small class="text-muted">{{ __('Company Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endcan
                                @can('manage-email-settings')                                    
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'email_SMTP_settings' ? ' active ' : '' }} "
                                            id="profile-tab-5" data-bs-toggle="tab" href="#email_SMTP_settings"
                                            role="tab" aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-mail me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Email') }}</h5>
                                                    <small class="text-muted">{{ __('Email SMTP Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endcan
                                @can('manage-payment-settings')                                    
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'payment_settings' ? ' active ' : '' }}"
                                            id="profile-tab-6" data-bs-toggle="tab" href="#payment_settings" role="tab"
                                            aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-credit-card me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Payment') }}</h5>
                                                    <small class="text-muted">{{ __('Payment Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endcan
                                @can('manage-seo-settings')                                    
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'site_SEO_settings' ? ' active ' : '' }} "
                                            id="profile-tab-7" data-bs-toggle="tab" href="#site_SEO_settings" role="tab"
                                            aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-sitemap me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Site SEO') }}</h5>
                                                    <small class="text-muted">{{ __('Site SEO Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endcan
                                @can('manage-recaptcha-settings')                                    
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'recaptcha_settings' ? ' active ' : '' }} "
                                            id="profile-tab-8" data-bs-toggle="tab" href="#recaptcha_settings"
                                            role="tab" aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-shield-lock me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Recaptcha') }}</h5>
                                                    <small
                                                        class="text-muted">{{ __('Recaptcha Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endcan
                                @canany(['manage-2fa-settings','manage-2fa-member'])
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == '2FA' ? ' active ' : '' }} "
                                            id="profile-tab-9" data-bs-toggle="tab" href="#2FA" role="tab"
                                            aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-barcode me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Authentication 2FA') }}</h5>
                                                    <small
                                                        class="text-muted">{{ __('2 Factors Authentication Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endcanany
                            </ul>
                        </div>
                        <div class="col-lg-8">
                            <div class="tab-content">
                                @canany(['manage-account-settings', 'manage-account-member'])                                    
                                    <div class="tab-pane {{ empty($activeTab) || $activeTab == 'user_profile_settings' ? ' active show ' : '' }}" id="user_profile_settings" role="tabpanel" aria-labelledby="user_profile_settings">
                                        <form action="{{ route('setting.account') }}" method="POST" enctype="multipart/form-data">
                                            @csrf

                                            <div class="d-flex align-items-center mb-3">
                                                <div class="flex-shrink-0">
                                                    <img src="{{ !empty($loginUser->profile) ? asset('storage/' . $loginUser->profile) : asset('assets/images/dummy/avatar.png') }}"
                                                        alt="user-image" class="img-fluid rounded-circle" style="width: 80px; height: 80px; object-fit: cover;" />
                                                </div>
                                            </div>

                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label for="name" class="form-label">{{ __('Name') }}</label>
                                                    <input type="text" id="name" name="name" value="{{ old('name', $loginUser->name) }}" class="form-control @error('name') is-invalid @enderror" placeholder="{{ __('Enter your name') }}" autocomplete="off" autofocus>

                                                    @error('name')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6">
                                                    <label for="email" class="form-label">{{ __('Email Address') }}</label>
                                                    <input type="email" id="email" name="email" value="{{ old('email', $loginUser->email) }}" class="form-control @error('email') is-invalid @enderror" placeholder="{{ __('Enter your email') }}" autocomplete="off">

                                                    @error('email')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6">
                                                    <label for="phone_number" class="form-label">{{ __('Phone Number') }}</label>
                                                    <input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number', $loginUser->phone_number) }}" class="form-control @error('phone_number') is-invalid @enderror" placeholder="{{ __('Enter your Phone Number') }}" autocomplete="off">

                                                    @error('phone_number')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6">
                                                    <label for="profile" class="form-label">{{ __('Profile') }}</label>
                                                    <input type="file" id="profile" name="profile" class="form-control @error('profile') is-invalid @enderror">

                                                    @error('profile')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div class="row mt-3">
                                                <div class="col-6"></div>
                                                <div class="col-6 text-end">
                                                    <button type="submit" class="btn btn-secondary rounded-pill">
                                                        {{ __('Save') }}
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                @endcanany
                                @canany(['manage-password-settings', 'manage-password-member'])                                    
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'password_settings' ? ' active show ' : '' }}" id="password_settings" role="tabpanel" aria-labelledby="password_settings">
                                        <form action="{{ route('setting.password') }}" method="POST">
                                            @method('PUT')
                                            @csrf

                                            <div class="row">
                                                <div class="col-md-12 mb-3">
                                                    <label for="current_password" class="form-label">{{ __('Current Password') }}</label>
                                                    <div class="input-group">
                                                        <input type="password" class="form-control @error('current_password') is-invalid @enderror" 
                                                            id="current_password" name="current_password" 
                                                            placeholder="{{ __('Enter your current password') }}" autocomplete="off">
                                                        <button type="button" class="btn btn-outline-secondary toggle-password" data-target="#current_password">
                                                            Show
                                                        </button>
                                                    </div>
                                                    @error('current_password')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>

                                                <div class="col-md-12 mb-3">
                                                    <label for="new_password" class="form-label">{{ __('New Password') }}</label>
                                                    <div class="input-group">
                                                        <input type="password" class="form-control @error('new_password') is-invalid @enderror" 
                                                            id="new_password" name="new_password" 
                                                            placeholder="{{ __('Enter your new password') }}" autocomplete="off">
                                                        <button type="button" class="btn btn-outline-secondary toggle-password" data-target="#new_password">
                                                            Show
                                                        </button>
                                                    </div>
                                                    @error('new_password')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>

                                                <div class="col-md-12 mb-3">
                                                    <label for="confirm_password" class="form-label">{{ __('Confirm New Password') }}</label>
                                                    <div class="input-group">
                                                        <input type="password" class="form-control @error('confirm_password') is-invalid @enderror" 
                                                            id="confirm_password" name="confirm_password" 
                                                            placeholder="{{ __('Enter your confirm new password') }}" autocomplete="off">
                                                        <button type="button" class="btn btn-outline-secondary toggle-password" data-target="#confirm_password">
                                                            Show
                                                        </button>
                                                    </div>
                                                    @error('confirm_password')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div class="row mt-3">
                                                <div class="col-6"></div>
                                                <div class="col-6 text-end">
                                                    <button type="submit" class="btn btn-secondary btn-rounded">
                                                        {{ __('Save') }}
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                @endcanany
                                @can('manage-general-settings')                                    
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'general_settings' ? ' active show ' : '' }}"
                                        id="general_settings" role="tabpanel" aria-labelledby="general_settings">

                                        <form action="{{ route('setting.general') }}" method="POST" enctype="multipart/form-data">
                                            @csrf

                                            <div class="row">
                                                <div class="col-md-12 mb-3">
                                                    <label for="application_name" class="form-label">{{ __('Application Name') }}</label>
                                                    <input type="text" id="application_name" name="application_name" class="form-control @error('application_name') is-invalid @enderror"
                                                        placeholder="{{ __('Enter your application name') }}" value="{{ old('application_name', !empty($settings['app_name']) ? $settings['app_name'] : env('APP_NAME')) }}" autocomplete="off" autofocus>

                                                    @error('application_name')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6 mb-3">
                                                    <label for="logo" class="form-label">{{ __('Logo') }}</label>
                                                    <input type="file" name="logo" id="logo" class="form-control @error('logo') is-invalid @enderror">
                                                    
                                                    @error('logo')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror

                                                    @if(!empty(settings()['company_logo']))
                                                        <img src="{{ asset('storage/' . settings()['company_logo']) }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                                                    @else
                                                        <img src="{{ asset('assets/images/dummy/logo.png') }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                                                        <div class="form-text">{{ __('Current image is using dummy image') }}</div>
                                                    @endif
                                                </div>

                                                <div class="col-md-6 mb-3">
                                                    <label for="favicon" class="form-label">{{ __('Favicon') }}</label>
                                                    <input type="file" name="favicon" id="favicon" class="form-control @error('favicon') is-invalid @enderror">
                                                    
                                                    @error('favicon')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror

                                                    @if(!empty(settings()['company_favicon']))
                                                        <img src="{{ asset('storage/' . settings()['company_favicon']) }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                                                    @else
                                                        <img src="{{ asset('assets/images/dummy/favicon.png') }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                                                        <div class="form-text">{{ __('Current image is using dummy image') }}</div>
                                                    @endif
                                                </div>

                                                <div class="col-md-6 mb-3">
                                                    <label for="light_logo" class="form-label">{{ __('Light Logo') }}</label>
                                                    <input type="file" name="light_logo" id="light_logo" class="form-control @error('light_logo') is-invalid @enderror">
                                                    
                                                    @error('light_logo')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror

                                                    @if(!empty(settings()['light_logo']))
                                                        <img src="{{ asset('storage/' . settings()['light_logo']) }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                                                    @else
                                                        <img src="{{ asset('assets/images/dummy/logo.png') }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                                                        <div class="form-text">{{ __('Current image is using dummy image') }}</div>
                                                    @endif
                                                </div>

                                                <div class="col-md-6 mb-3">
                                                    <label for="landing_logo" class="form-label">{{ __('Landing Page Logo') }}</label>
                                                    <input type="file" name="landing_logo" id="landing_logo" class="form-control @error('landing_logo') is-invalid @enderror">
                                                    
                                                    @error('landing_logo')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror

                                                    @if(!empty(settings()['landing_logo']))
                                                        <img src="{{ asset('storage/' . settings()['landing_logo']) }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                                                    @else
                                                        <img src="{{ asset('assets/images/dummy/logo.png') }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                                                        <div class="form-text">{{ __('Current image is using dummy image') }}</div>
                                                    @endif
                                                </div>

                                                <div class="col-md-4 mb-3">
                                                    <label class="form-label">{{ __('Owner Email Verification') }}</label>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" id="owner_email_verification" name="owner_email_verification" {{ $settings['owner_email_verification'] == 'on' ? 'checked' : '' }} >
                                                    </div>
                                                </div>

                                                <div class="col-md-4 mb-3">
                                                    <label class="form-label">{{ __('Registration Page') }}</label>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" id="register_page" name="register_page" {{ $settings['register_page'] == 'on' ? 'checked' : '' }} >
                                                    </div>
                                                </div>

                                                <div class="col-md-4 mb-3">
                                                    <label class="form-label">{{ __('Landing Page') }}</label>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" id="landing_page"  name="landing_page" {{ $settings['landing_page'] == 'on' ? 'checked' : '' }}>
                                                    </div>
                                                </div>

                                                <div class="col-md-4 mb-3">
                                                    <label class="form-label">{{ __('Pricing Feature') }}</label>
                                                    <div class="form-check form-switch">
                                                        <input type="hidden" name="pricing_feature" value="off">
                                                        <input class="form-check-input" type="checkbox" id="pricing_feature"  name="pricing_feature" value="on" {{ $settings['pricing_feature'] == 'on' ? 'checked' : '' }}>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row mt-3">
                                                <div class="col-6"></div>
                                                <div class="col-6 text-end">
                                                    <button type="submit" class="btn btn-secondary btn-rounded">{{ __('Save') }}</button>
                                                </div>
                                            </div>
                                        </form>

                                    </div>
                                @endcan
                                @can('manage-company-settings')                                    
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'company_settings' ? ' active show ' : '' }}" id="company_settings" role="tabpanel" aria-labelledby="company_settings">
                                        <form action="{{ route('setting.company') }}" method="post">
                                            @csrf

                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label for="company_name" class="form-label">{{ __('Name') }}</label>
                                                    <input type="text" name="company_name" id="company_name" class="form-control @error('company_name') is-invalid @enderror" placeholder="{{ __('Enter company name') }}" value="{{ old('company_name', $settings['company_name']) }}" autocomplete="off" autofocus>

                                                    @error('company_name')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="company_email" class="form-label">{{ __('Email') }}</label>
                                                    <input type="email" name="company_email" id="company_email" class="form-control @error('company_email') is-invalid @enderror" placeholder="{{ __('Enter company email') }}" value="{{ old('company_email', $settings['company_email']) }}" autocomplete="off">

                                                    @error('company_email')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="company_phone" class="form-label">{{ __('Phone Number') }}</label>
                                                    <input type="text" name="company_phone" id="company_phone" class="form-control @error('company_phone') is-invalid @enderror" placeholder="{{ __('Enter company phone') }}" value="{{ old('company_phone', $settings['company_phone']) }}" autocomplete="off">

                                                    @error('company_phone')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="company_address" class="form-label">{{ __('Address') }}</label>
                                                    <textarea name="company_address" id="company_address" rows="2" class="form-control @error('company_address') is-invalid @enderror" placeholder="{{ __('Enter company address') }}">{{ old('company_address', $settings['company_address']) }}</textarea>

                                                    @error('company_address')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="CURRENCY_SYMBOL" class="form-label">{{ __('Currency Icon') }}</label>
                                                    <input type="text" name="CURRENCY_SYMBOL" id="CURRENCY_SYMBOL" class="form-control @error('CURRENCY_SYMBOL') is-invalid @enderror" placeholder="{{ __('Enter currency symbol') }}" value=" {{ old('CURRENCY_SYMBOL',$settings['CURRENCY_SYMBOL']) }}" autocomplete="off">

                                                    @error('CURRENCY_SYMBOL')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="timezone" class="form-label">{{ __('Timezone') }}</label>
                                                    <select name="timezone" id="timezone" class="form-select">
                                                        <option value="">{{ __('Select Timezone') }}</option>
                                                        @foreach ($timezones as $k => $timezone)
                                                            <option value="{{ $k }}" 
                                                                {{ old('timezone', $settings['timezone']) == $k ? 'selected' : '' }}>
                                                                {{ $timezone }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="invoice_number_prefix" class="form-label">{{ __('Invoice Number Prefix') }}</label>
                                                    <input type="text" name="invoice_number_prefix" id="invoice_number_prefix" class="form-control @error('invoice_number_prefix') is-invalid @enderror" placeholder="{{ __('Enter invoice number prefix') }}" value="{{ old('invoice_number_prefix', $settings['invoice_number_prefix']) }}" autocomplete="off">

                                                    @error('invoice_number_prefix')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="expense_number_prefix" class="form-label">{{ __('Expense Number Prefix') }}</label>
                                                    <input type="text" name="expense_number_prefix" id="expense_number_prefix" class="form-control @error('expense_number_prefix') is-invalid @enderror" placeholder="{{ __('Enter expense number prefix') }}" value="{{ old('expense_number_prefix', $settings['expense_number_prefix']) }}" autocomplete="off">

                                                    @error('expense_number_prefix')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>

                                                <div class="col-md-3">
                                                    <label class="form-label">{{ __('System Date Format') }}</label>

                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="company_date_format" id="company_date_format1" value="M j, Y" {{ old('company_date_format', $settings['company_date_format']) == 'M j, Y' ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="company_date_format1">{{ date('M d,Y') }}</label>
                                                    </div>

                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="company_date_format" id="company_date_format2" value="y-m-d" {{ old('company_date_format', $settings['company_date_format']) == 'y-m-d' ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="company_date_format2">{{ date('y-m-d') }}</label>
                                                    </div>

                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="company_date_format" id="company_date_format3" value="d-m-y" {{ old('company_date_format', $settings['company_date_format']) == 'd-m-y' ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="company_date_format3">{{ date('d-m-y') }}</label>
                                                    </div>

                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="company_date_format" id="company_date_format4" value="m-d-y" {{ old('company_date_format', $settings['company_date_format']) == 'm-d-y' ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="company_date_format4">{{ date('m-d-y') }}</label>
                                                    </div>
                                                </div>

                                                <div class="col-md-3">
                                                    <label class="form-label">{{ __('System Time Format') }}</label>

                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="company_time_format" id="company_time_format1" value="H:i" {{ old('company_time_format', $settings['company_time_format']) == 'H:i' ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="company_time_format1">{{ date('H:i') }}</label>
                                                    </div>

                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="company_time_format" id="company_time_format2" value="g:i A" {{ old('company_time_format', $settings['company_time_format']) == 'g:i A' ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="company_time_format2">{{ date('g:i A') }}</label>
                                                    </div>

                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="company_time_format" id="company_time_format3" value="g:i a" {{ old('company_time_format', $settings['company_time_format']) == 'g:i a' ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="company_time_format3">{{ date('g:i a') }}</label>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row mt-3">
                                                <div class="col-6"></div>
                                                <div class="col-6 text-end">
                                                    <button type="submit" class="btn btn-secondary btn-rounded">{{ __('Save') }}</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                @endcan
                                @can('manage-email-settings')                                    
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'email_SMTP_settings' ? 'active show' : '' }}"
                                        id="email_SMTP_settings" role="tabpanel" aria-labelledby="email_SMTP_settings">

                                        <form action="{{ route('setting.smtp') }}" method="POST">
                                            @csrf

                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="sender_name" class="form-label">{{ __('Sender Name') }}</label>
                                                    <input type="text" id="sender_name" name="sender_name" value="{{ $settings['FROM_NAME'] ?? '' }}" class="form-control @error('sender_name') is-invalid @enderror" placeholder="{{ __('Enter sender name') }}" autocomplete="off" autofocus>

                                                    @error('sender_name')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6 mb-3">
                                                    <label for="sender_email" class="form-label">{{ __('Sender Email') }}</label>
                                                    <input type="email" id="sender_email" name="sender_email" value="{{ $settings['FROM_EMAIL'] ?? '' }}" class="form-control @error('sender_email') is-invalid @enderror" placeholder="{{ __('Enter sender email') }}" autocomplete="off">

                                                    @error('sender_email')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6 mb-3">
                                                    <label for="server_driver" class="form-label">{{ __('SMTP Driver') }}</label>
                                                    <input type="text" id="server_driver" name="server_driver" value="{{ $settings['SERVER_DRIVER'] ?? '' }}" class="form-control @error('server_driver') is-invalid @enderror" placeholder="{{ __('Enter smtp driver') }}" autocomplete="off">

                                                    @error('server_driver')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6 mb-3">
                                                    <label for="server_host" class="form-label">{{ __('SMTP Host') }}</label>
                                                    <input type="text" id="server_host" name="server_host" value="{{ $settings['SERVER_HOST'] ?? '' }}" class="form-control @error('server_host') is-invalid @enderror" placeholder="{{ __('Enter smtp host') }}" autocomplete="off">

                                                    @error('server_host')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6 mb-3">
                                                    <label for="server_username" class="form-label">{{ __('SMTP Username') }}</label>
                                                    <input type="text" id="server_username" name="server_username" value="{{ $settings['SERVER_USERNAME'] ?? '' }}" class="form-control @error('server_username') is-invalid @enderror" placeholder="{{ __('Enter smtp username') }}" autocomplete="off">

                                                    @error('server_username')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6 mb-3">
                                                    <label for="server_password" class="form-label">{{ __('SMTP Password') }}</label>
                                                    <input type="text" id="server_password" name="server_password" value="{{ $settings['SERVER_PASSWORD'] ?? '' }}" class="form-control @error('server_password') is-invalid @enderror" placeholder="{{ __('Enter smtp password') }}" autocomplete="off">

                                                    @error('server_password')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6 mb-3">
                                                    <label for="server_encryption" class="form-label">{{ __('SMTP Encryption') }}</label>
                                                    <input type="text" id="server_encryption" name="server_encryption" value="{{ $settings['SERVER_ENCRYPTION'] ?? '' }}" class="form-control @error('server_encryption') is-invalid @enderror" placeholder="{{ __('Enter smtp encryption') }}" autocomplete="off">

                                                    @error('server_encryption')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6 mb-3">
                                                    <label for="server_port" class="form-label">{{ __('SMTP Port') }}</label>
                                                    <input type="text" id="server_port" name="server_port" value="{{ $settings['SERVER_PORT'] ?? '' }}" class="form-control @error('server_port') is-invalid @enderror" placeholder="{{ __('Enter smtp port') }}" autocomplete="off">

                                                    @error('server_port')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div class="row mt-3">
                                                <div class="col-6"></div>
                                                <div class="col-6 text-end">
                                                    <a href="{{ route('setting.smtp.test') }}" data-size="md"
                                                    data-title="{{ __('Add Email') }}"
                                                    class="btn btn-primary btn-rounded customModal me-1">
                                                        {{ __('Test Mail') }}
                                                    </a>
                                                    <button type="submit" class="btn btn-secondary btn-rounded">
                                                        {{ __('Save') }}
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                @endcan
                                @can('manage-payment-settings')                                    
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'payment_settings' ? ' active show ' : '' }}" id="payment_settings" role="tabpanel" aria-labelledby="payment_settings">
                                        <form action="{{ route('setting.payment') }}" method="POST">
                                            @csrf
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="CURRENCY_SYMBOL" class="form-label">{{ __('Currency Icon') }}</label>
                                                    <input type="text" name="CURRENCY_SYMBOL" id="CURRENCY_SYMBOL" value="{{ $settings['CURRENCY_SYMBOL'] ?? '' }}" class="form-control @error('CURRENCY_SYMBOL') is-invalid @enderror" placeholder="{{ __('Enter currency icon') }}" autocomplete="off" autofocus>

                                                    @error('CURRENCY_SYMBOL')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="CURRENCY" class="form-label">{{ __('Currency Code') }}</label>
                                                    <input type="text" name="CURRENCY" id="CURRENCY" value="{{ $settings['CURRENCY'] ?? '' }}" class="form-control font-style @error('CURRENCY') is-invalid @enderror" placeholder="{{ __('Enter currency code') }}" autocomplete="off">

                                                    @error('CURRENCY')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                            </div>

                                            <hr>

                                            <!-- Stripe Payment -->
                                            <div class="row mt-2">
                                                <div class="col-auto">
                                                    <label for="stripe_payment" class="form-label">{{ __('Stripe Payment') }}</label>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="stripe_payment" id="stripe_payment" {{ ($settings['STRIPE_PAYMENT'] ?? '') === 'on' ? 'checked' : '' }}>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="stripe_key" class="form-label">{{ __('Account Key') }}</label>
                                                    <input type="text" name="stripe_key" id="stripe_key" value="{{ $settings['STRIPE_KEY'] ?? '' }}" class="form-control @error('stripe_key') is-invalid @enderror" placeholder="{{ __('Enter stripe key') }}" autocomplete="off">

                                                    @error('stripe_key')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="stripe_secret" class="form-label">{{ __('Account Secret Key') }}</label>
                                                    <input type="text" name="stripe_secret" id="stripe_secret" value="{{ $settings['STRIPE_SECRET'] ?? '' }}" class="form-control @error('stripe_secret') is-invalid @enderror" placeholder="{{ __('Enter stripe secret') }}" autocomplete="off">

                                                    @error('stripe_secret')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>

                                                <div class="col-md-12 mb-3">
                                                    <label for="stripe_Webhook_secret" class="form-label">{{ __('Stripe webhook Secret ') }}</label>
                                                    <input type="text" name="stripe_Webhook_secret" id="stripe_Webhook_secret" value="{{ $settings['STRIPE_WEBHOOK_SECRET'] ?? '' }}" class="form-control @error('stripe_Webhook_secret') is-invalid @enderror" placeholder="{{ __('Enter stripe secret') }}" autocomplete="off">

                                                    @error('stripe_Webhook_secret')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                            </div>

                                            <hr>

                                            <!-- Paypal Payment -->
                                            <div class="row mt-2">
                                                <div class="col-auto">
                                                    <label for="paypal_payment" class="form-label">{{ __('Paypal Payment') }}</label>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-check">
                                                        <input class="form-check-input @error('paypal_payment') is-invalid @enderror" type="checkbox" name="paypal_payment" id="paypal_payment" {{ ($settings['paypal_payment'] ?? '') === 'on' ? 'checked' : '' }}>

                                                        @error('paypal_payment')
                                                            <small class="text-danger">{{ $message }}</small>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-12 mb-3">
                                                    <label class="form-label me-2">{{ __('Account Mode') }}</label>
                                                    <div class="form-check form-check-inline">
                                                        <input class="form-check-input @error('paypal_mode') is-invalid @enderror" type="radio" name="paypal_mode" id="sandbox" value="sandbox" {{ ($settings['paypal_mode'] ?? '') === 'sandbox' ? 'checked' : '' }}>
                                                        <label for="sandbox" class="form-check-label">{{ __('Sandbox') }}</label>

                                                        @error('sandbox')
                                                            <small class="text-danger">{{ $message }}</small>
                                                        @enderror
                                                    </div>
                                                    <div class="form-check form-check-inline">
                                                        <input class="form-check-input @error('paypal_mode') is-invalid @enderror" type="radio" name="paypal_mode" id="live" value="live" {{ ($settings['paypal_mode'] ?? '') === 'live' ? 'checked' : '' }}>
                                                        <label for="live" class="form-check-label">{{ __('Live') }}</label>
                                                        
                                                        @error('live')
                                                            <small class="text-danger">{{ $message }}</small>
                                                        @enderror
                                                    </div>
                                                </div>

                                                <div class="col-md-6 mb-3">
                                                    <label for="paypal_client_id" class="form-label">{{ __('Account Client ID') }}</label>
                                                    <input type="text" name="paypal_client_id" id="paypal_client_id" value="{{ $settings['paypal_client_id'] ?? '' }}" class="form-control @error('paypal_client_id') is-invalid @enderror" placeholder="{{ __('Enter client id') }}" autocomplete="off">

                                                    @error('paypal_client_id')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="paypal_secret_key" class="form-label">{{ __('Account Secret Key') }}</label>
                                                    <input type="text" name="paypal_secret_key" id="paypal_secret_key" value="{{ $settings['paypal_secret_key'] ?? '' }}" class="form-control @error('paypal_secret_key') is-invalid @enderror" placeholder="{{ __('Enter secret key') }}" autocomplete="off">

                                                    @error('paypal_secret_key')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                            </div>

                                            <hr>

                                            <!-- Bank Transfer -->
                                            <div class="row mt-2">
                                                <div class="col-auto">
                                                    <label for="bank_transfer_payment" class="form-label">{{ __('Bank Transfer Payment') }}</label>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-check">
                                                        <input class="form-check-input @error('bank_transfer_payment') is-invalid @enderror" type="checkbox" name="bank_transfer_payment" id="bank_transfer_payment" {{ ($settings['bank_transfer_payment'] ?? '') === 'on' ? 'checked' : '' }}>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="bank_name" class="form-label">{{ __('Bank Name') }}</label>
                                                    <input type="text" name="bank_name" id="bank_name" value="{{ $settings['bank_name'] ?? '' }}" class="form-control @error('bank_name') is-invalid @enderror" placeholder="{{ __('Enter bank name') }}" autocomplete="off">

                                                    @error('bank_name')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="bank_holder_name" class="form-label">{{ __('Bank Holder Name') }}</label>
                                                    <input type="text" name="bank_holder_name" id="bank_holder_name" value="{{ $settings['bank_holder_name'] ?? '' }}" class="form-control @error('bank_holder_name') is-invalid @enderror" placeholder="{{ __('Enter bank holder name') }}" autocomplete="off">

                                                    @error('bank_holder_name')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="bank_account_number" class="form-label">{{ __('Bank Account Number') }}</label>
                                                    <input type="text" name="bank_account_number" id="bank_account_number" value="{{ $settings['bank_account_number'] ?? '' }}" class="form-control @error('bank_account_number') is-invalid @enderror" placeholder="{{ __('Enter bank account number') }}" autocomplete="off">

                                                    @error('bank_account_number')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="bank_ifsc_code" class="form-label">{{ __('Bank IFSC') }}</label>
                                                    <input type="text" name="bank_ifsc_code" id="bank_ifsc_code" value="{{ $settings['bank_ifsc_code'] ?? '' }}" class="form-control @error('bank_ifsc_code') is-invalid @enderror" placeholder="{{ __('Enter bank ifsc code') }}" autocomplete="off">

                                                    @error('bank_ifsc_code')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="bank_other_details" class="form-label">{{ __('Other Details') }}</label>
                                                    <textarea name="bank_other_details" id="bank_other_details" class="form-control @error('bank_other_details') is-invalid @enderror" rows="1" placeholder="{{ __('Enter bank other details') }}">{{ $settings['bank_other_details'] ?? '' }}</textarea>

                                                    @error('bank_other_details')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                            </div>

                                            <hr>

                                            <!-- Flutterwave -->
                                            <div class="row mt-2">
                                                <div class="col-auto">
                                                    <label for="flutterwave_payment" class="form-label">{{ __('Flutterwave Payment') }}</label>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="flutterwave_payment" id="flutterwave_payment" {{ ($settings['flutterwave_payment'] ?? '') === 'on' ? 'checked' : '' }}>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="flutterwave_public_key" class="form-label">{{ __('Public Key') }}</label>
                                                    <input type="text" name="flutterwave_public_key" id="flutterwave_public_key" value="{{ $settings['flutterwave_public_key'] ?? '' }}" class="form-control @error('flutterwave_public_key') is-invalid @enderror" placeholder="{{ __('Enter flutterwave public key') }}" autocomplete="off">

                                                    @error('flutterwave_public_key')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="flutterwave_secret_key" class="form-label">{{ __('Secret Key') }}</label>
                                                    <input type="text" name="flutterwave_secret_key" id="flutterwave_secret_key" value="{{ $settings['flutterwave_secret_key'] ?? '' }}" class="form-control @error('flutterwave_secret_key') is-invalid @enderror" placeholder="{{ __('Enter flutterwave secret key') }}" autocomplete="off">

                                                    @error('flutterwave_secret_key')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div class="row mt-3">
                                                <div class="col-6"></div>
                                                <div class="col-6 text-end">
                                                    <button type="submit" class="btn btn-secondary btn-rounded">{{ __('Save') }}</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                @endcan
                                @can('manage-seo-settings')
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'site_SEO_settings' ? ' active show ' : '' }}" id="site_SEO_settings" role="tabpanel" aria-labelledby="site_SEO_settings">
                                        <form action="{{ route('setting.site.seo') }}" method="POST" enctype="multipart/form-data">
                                            @csrf
                                            <div class="row">
                                                <div class="col-xl-12 col-lg-12">
                                                    <div class="card">
                                                        <div class="card-body">
                                                            <div class="row">
                                                                <div class="col-md-12">
                                                                    <div class="mb-3">
                                                                        <label for="meta_seo_title" class="form-label">Meta Title</label>
                                                                        <input type="text" id="meta_seo_title" name="meta_seo_title" class="form-control @error('meta_seo_title') is-invalid @enderror" placeholder="Enter meta SEO title" value="{{ $settings['meta_seo_title'] ?? '' }}" autocomplete="off" autofocus>

                                                                         @error('meta_seo_title')
                                                                            <small class="text-danger">{{ $message }}</small>
                                                                        @enderror
                                                                    </div>
                                                                </div>

                                                                <div class="col-md-12">
                                                                    <div class="mb-3">
                                                                        <label for="meta_seo_keyword" class="form-label">Meta Keyword</label>
                                                                        <input type="text" id="meta_seo_keyword" name="meta_seo_keyword" class="form-control @error('meta_seo_keyword') is-invalid @enderror" placeholder="Enter meta SEO keyword" value="{{ $settings['meta_seo_keyword'] ?? '' }}" autocomplete="off">

                                                                        @error('meta_seo_keyword')
                                                                            <small class="text-danger">{{ $message }}</small>
                                                                        @enderror
                                                                    </div>
                                                                </div>

                                                                <div class="col-md-12">
                                                                    <div class="mb-3">
                                                                        <label for="meta_seo_description" class="form-label">Meta Description</label>
                                                                        <textarea id="meta_seo_description" name="meta_seo_description" class="form-control @error('meta_seo_description') is-invalid @enderror" placeholder="Enter meta SEO description" rows="2">{{ $settings['meta_seo_description'] ?? '' }}</textarea>

                                                                        @error('meta_seo_description')
                                                                            <small class="text-danger">{{ $message }}</small>
                                                                        @enderror
                                                                    </div>
                                                                </div>

                                                                <div class="col-md-12">
                                                                    <div class="mb-3">
                                                                        <label for="meta_seo_image" class="form-label">Meta Image</label>
                                                                        <input type="file" id="meta_seo_image" name="meta_seo_image" class="form-control @error('meta_seo_image') is-invalid @enderror">

                                                                        @error('meta_seo_image')
                                                                            <small class="text-danger">{{ $message }}</small>
                                                                        @enderror
                                                                    </div>
                                                                </div>

                                                                @if (!empty($settings['meta_seo_image']))
                                                                    <div class="col-12 mt-3">
                                                                        <img src="{{ Storage::url('upload/seo/'.$settings['meta_seo_image']) }}" 
                                                                            class="img-fluid rounded border w-50" 
                                                                            alt="Meta SEO Image">
                                                                    </div>
                                                                @endif
                                                            </div>

                                                            <div class="row mt-3">
                                                                <div class="col-6"></div>
                                                                <div class="col-6 text-end">
                                                                    <button type="submit" class="btn btn-secondary rounded-pill">Save</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                @endcan
                                @can('manage-recaptcha-settings')                                    
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'recaptcha_settings' ? ' active show ' : '' }}" id="recaptcha_settings" role="tabpanel" aria-labelledby="recaptcha_settings">
                                        <form action="{{ route('setting.recaptcha') }}" method="POST">
                                            @csrf

                                                <div class="row mt-2 align-items-center">    
                                                    <div class="form-check form-check-inline">
                                                    <input type="hidden" name="cloudflare_recaptcha" value="off">
                                                    <input class="form-check-input" type="checkbox" id="cloudflare_recaptcha" name="cloudflare_recaptcha" value="on" {{ $settings['cloudflare_recaptcha'] == 'on' ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="cloudflare_recaptcha">Cloudflare Turnstile {{ __('(Recommended)') }}</label>
                                                    </div>
                                                </div>

                                                <div class="row mt-3">
                                                    <div class="col-md-6 mb-3">
                                                        <label for="cloudflare_turnstile_sitekey" class="form-label">Turnstile Sitekey</label>
                                                        <input type="text" class="form-control" id="cloudflare_turnstile_sitekey" name="cloudflare_turnstile_sitekey" placeholder="Enter Turnstile Sitekey" value="{{ $settings['cloudflare_turnstile_sitekey'] ?? '' }}" autocomplete="off">

                                                        @error('cloudflare_turnstile_sitekey')
                                                            <small class="text-danger">{{ $message }}</small>
                                                        @enderror
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label for="cloudflare_turnstile_secret" class="form-label">Turnstile Secret</label>
                                                        <input type="text" class="form-control" id="cloudflare_turnstile_secret" name="cloudflare_turnstile_secret" placeholder="Enter Turnstile Secret" value="{{ $settings['cloudflare_turnstile_secret'] ?? '' }}" autocomplete="off">

                                                        @error('cloudflare_turnstile_secret')
                                                            <small class="text-danger">{{ $message }}</small>
                                                        @enderror
                                                    </div>
                                                </div>

                                                <div class="row mt-2 align-items-center">
                                                    <div class="form-check form-check-inline">
                                                        <input type="hidden" name="google_recaptcha" value="off">
                                                        <input class="form-check-input" type="checkbox" id="google_recaptcha" name="google_recaptcha" value="on" {{ $settings['google_recaptcha'] == 'on' ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="google_recaptcha">
                                                            Google reCAPTCHA
                                                        </label>
                                                    </div>
                                                </div>

                                                <div class="row mt-3">
                                                    <div class="col-md-6 mb-3">
                                                        <label for="google_recaptcha_key" class="form-label">Recaptcha Key</label>
                                                        <input type="text" class="form-control @error('google_recaptcha_key') is-invalid @enderror" id="google_recaptcha_key" name="google_recaptcha_key" value="{{ $settings['google_recaptcha_key'] ?? '' }}" placeholder="Enter Google recaptcha key" autocomplete="off">

                                                        @error('google_recaptcha_key')
                                                            <small class="text-danger">{{ $message }}</small>
                                                        @enderror
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label for="google_recaptcha_secret" class="form-label">Recaptcha Secret</label>
                                                        <input type="text" class="form-control @error('google_recaptcha_secret') is-invalid @enderror" id="google_recaptcha_secret" name="google_recaptcha_secret" value="{{ $settings['google_recaptcha_secret'] ?? '' }}" placeholder="Enter recaptcha secret" autocomplete="off">

                                                        @error('google_recaptcha_secret')
                                                            <small class="text-danger">{{ $message }}</small>
                                                        @enderror
                                                    </div>
                                                </div>
                                                
                                            <div class="row mt-3">
                                                <div class="col-6"></div>
                                                <div class="col-6 text-end">
                                                    <button type="submit" class="btn btn-secondary rounded-pill">Save</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                @endcan
                                @canany(['manage-2fa-settings','manage-2fa-member'])                                    
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == '2FA' ? ' active show ' : '' }}" id="2FA" role="tabpanel" aria-labelledby="2FA">
                                        <form action="{{ route('setting.twofa.enable') }}" method="POST">
                                            @csrf
                                            
                                            <div class="row mt-2">
                                                <div class="col-12">
                                                    @if (\Auth::user()->is_2fa == false)
                                                        <label class="form-label">
                                                            {{ __('2-factors authentication is currently') }}
                                                            <span class="badge bg-warning">{{ __('disabled') }}</span>.
                                                            {{ __('To enable') }}:
                                                        </label>
                                                    @else
                                                        <h5>
                                                            {{ __('2-factors authentication is currently enable.') }}
                                                            <a href="{{ route('2fa.disable') }}" class="ms-2">
                                                                <span class="btn btn-danger rounded-pill">{{ __('click to disabled') }}</span>
                                                            </a>
                                                        </h5>
                                                    @endif
                                                </div>

                                                @if (\Auth::user()->is_2fa == false)
                                                    <div class="col-6">
                                                        <ol class="list-left-align mt-3">
                                                            <li>
                                                                {!! __('Open your OTP app and <b>scan the following QR-code</b>') !!}
                                                                <p class="text-center">
                                                                    <img src="{!! QrCode2FA() !!}" alt="2FA QR Code">
                                                                </p>
                                                            </li>

                                                            <li>
                                                                {{ __('Generate a One Time Password (OTP) and enter the value below.') }}
                                                                <div class="col-md-12">
                                                                    <div class="mb-3">
                                                                        <input type="text" 
                                                                            name="otp" 
                                                                            class="form-control @error('otp') is-invalid @enderror" 
                                                                            autocomplete="off" 
                                                                            placeholder="Enter OTP code">
                                                                        @error('otp')
                                                                            <div class="invalid-feedback">
                                                                                {{ $message }}
                                                                            </div>
                                                                        @enderror
                                                                    </div>
                                                                </div>
                                                            </li>
                                                        </ol>
                                                    </div>
                                                @endif
                                            </div>

                                            @if (\Auth::user()->is_2fa == false)
                                                <div class="row mt-3">
                                                    <div class="col-6 text-end">
                                                        <button type="submit" class="btn btn-secondary rounded-pill">
                                                            {{ __('Verify') }}
                                                        </button>
                                                    </div>
                                                </div>
                                            @endif
                                        </form>
                                    </div>
                                @endcanany
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('script-page')
<script>
    document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('click', function () {
            const input = document.querySelector(this.dataset.target);
            if (input.type === 'password') {
                input.type = 'text';
                this.textContent = 'Hide';
            } else {
                input.type = 'password';
                this.textContent = 'Show';
            }
        });
    });
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const cloudflare = document.getElementById("cloudflare_recaptcha");
    const google = document.getElementById("google_recaptcha");

    cloudflare.addEventListener("change", function () {
        if (this.checked) {
            google.checked = false;
        }
    });

    google.addEventListener("change", function () {
        if (this.checked) {
            cloudflare.checked = false;
        }
    });
});
</script>
@endpush
