@extends('layouts.auth')
@section('tab-title')
{{ __('Login') }}
@endsection
@push('script-page')

@endpush
@section('content')
@php
$registerPage = getSettingsValByName('register_page');
@endphp
<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="d-flex justify-content-center">
                <div class="auth-header">
                    <h2 class="text-secondary"><b>{{ __('Hi, Welcome Back') }} </b></h2>
                    <p class="f-16 mt-2">{{ __('Enter your credentials to continue') }}</p>
                </div>
            </div>
        </div>

        <form action="{{ route('login') }}" method="POST" id="loginForm" class="login-form">
            @csrf

            @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
            @endif
            @if (session('success'))
            <div class="alert alert-success" role="alert">{{ session('success') }}</div>
            @endif
            @if (session('status'))
            <div class="alert alert-success" role="alert">{{ session('status') }}</div>
            @endif

            <div class="form-floating mb-3">
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="{{ __('Email address') }}" required autofocus>
                <label for="email">{{ __('Email address') }}</label>
                @error('email')
                <div class="invalid-feedback">
                    <strong>{{ $message }}</strong>
                </div>
                @enderror
            </div>

            <div class="form-floating mb-3 position-relative">
                <input type="password" class="form-control pe-5 @error('password') is-invalid @enderror" id="password" name="password" placeholder="{{ __('Password') }}" autocomplete="off">
                <label for="password">{{ __('Password') }}</label>

                <button type="button" class="btn btn-secondary toggle-password position-absolute top-0 end-0 h-100 border-start overflow-hidden btn-password-lable" data-target="#password">
                    <span class="text-show">{{ __('Show') }}</span>
                    <span class="text-hide d-none">{{ __('Hide') }}</span>
                </button>

                @error('password')
                    <div class="invalid-feedback d-block">
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <div class="d-flex mt-1 justify-content-between">
                <div class="form-check">
                    <input class="form-check-input input-primary" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label text-muted" for="remember">{{ __('Remember me') }}</label>
                </div>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-secondary">{{ __('Forgot Password?') }}</a>
                @endif
            </div>

            @if( captchaSettings()['google_recaptcha'] === 'on' )
            <div class="mt-3">
                {!! app('captcha')->display() !!}
                @error('g-recaptcha-response')
                    <div class="text-danger">
                        <strong>{{ $message }}</strong>
                    </div>
                @enderror
            </div>
            @elseif( captchaSettings()['cloudflare_recaptcha'] === 'on' )
            <div class="mt-3">
                <div class="cf-turnstile" data-sitekey="{{ captchaSettings()['cloudflare_turnstile_sitekey'] ?? '' }}" data-theme="light" data-size="flexible"></div>
                @error('cf-turnstile-response')
                    <div class="text-danger">
                        <strong>{{ $message }}</strong>
                    </div>
                @enderror
            </div>
            @endif

            <div class="d-grid mt-4">
                <button type="submit" class="btn btn-secondary p-2">{{ __('Sign In') }}</button>
            </div>

            @if ($registerPage == 'on')
                <hr>
                <h5 class="d-flex justify-content-center">
                    {{ __("Don't Have An Account?") }}
                    <a class="ms-1 text-secondary" href="{{ route('register') }}">{{ __('Create an account') }}</a>
                </h5>
            @endif
        </form>
    </div>
</div>
@endsection
@push('script-page')
@if( (captchaSettings()['cloudflare_recaptcha'] === 'on') )
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
<script src="{{ asset('assets/js/pages/custom.js') }}"></script>
@endpush
