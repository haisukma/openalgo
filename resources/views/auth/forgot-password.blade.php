@extends('layouts.auth')
@php
$settings = settings();
@endphp
@section('tab-title')
{{ __('Reset Password') }}
@endsection
@push('script-page')

@endpush
@section('content')

<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="d-flex justify-content-center">
                <div class="auth-header">
                    <h2 class="text-secondary"><b>{{ __('Forgot Password ?') }} </b></h2>
                    <p class="f-16 mt-2">{{ __('Enter your email and well send you a link to reset') }}</p>
                </div>
            </div>
        </div>

        @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif
        @if (session('success'))
            <div class="alert alert-success" role="alert">{{ session('success') }}</div>
        @endif
        @if (session('status'))
            <div class="alert alert-success" role="alert">{{ session('status') }}</div>
        @endif


        <form action="{{ route('password.email') }}" method="POST" id="forgotpasswordForm">
            @csrf

            <div class="form-floating mb-3">
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" placeholder="{{ __('Email address') }}" value="{{ old('email') }}" required autocomplete="email" />
                <label for="email">{{ __('Email address') }}</label>

                @error('email')
                    <span class="invalid-feedback d-block" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                @enderror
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
                <button type="submit" class="btn btn-secondary p-2">
                    {{ __('Send Reset Link') }}
                </button>
            </div>

            <hr />

            <h5 class="d-flex justify-content-center">
                {{ __('Back to') }}
                <a class="ms-1 text-secondary" href="{{ route('login') }}">
                    {{ __('Log In') }}
                </a>
            </h5>
        </form>
    </div>
</div>
@endsection
@push('script-page')
@if( (captchaSettings()['cloudflare_recaptcha'] === 'on') )
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
@endpush