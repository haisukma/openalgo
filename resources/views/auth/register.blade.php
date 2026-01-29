@extends('layouts.auth')
@php
$settings = settings();
@endphp
@section('tab-title')
{{ __('Register') }}
@endsection
@push('script-page')

@endpush
@section('content')
<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="d-flex justify-content-center">
                <div class="auth-header">
                    <h2 class="text-secondary"><b>Sign up</b></h2>
                    <p class="f-16 mt-2">Enter your details and create account</p>
                </div>
            </div>
        </div>

        <form action="{{ route('register.store') }}" method="POST" id="register-Form">
            @csrf

            @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
            @endif
            @if (session('success'))
            <div class="alert alert-success" role="alert">{{ session('success') }}</div>
            @endif

            <div class="form-floating mb-3">
                <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" placeholder="{{ __('Name') }}" value="{{ old('name') }}" />
                <label for="name">{{ __('Name') }}</label>
                @error('name')
                <span class="invalid-name text-danger" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            <div class="form-floating mb-3">
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" placeholder="{{ __('Email address') }}" value="{{ old('email') }}" />
                <label for="email">{{ __('Email address') }}</label>
                @error('email')
                <span class="invalid-email text-danger" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            <div class="form-floating mb-3">
                <select name="plan_id" id="plan_id" class="form-control @error('plan_id') is-invalid @enderror">
                    @foreach ($membership as $key => $value)
                    <option value="{{ $key }}" {{ old('plan_id') == $key ? 'selected' : '' }}>
                        {{ $value }}
                    </option>
                    @endforeach
                </select>
                <label for="plan_id">{{ __('Subscription Plan') }}</label>
                @error('plan_id')
                <strong class="text-danger">{{ $message }}</strong>
                @enderror
            </div>

            <div class="form-floating mb-3">
                <input type="date" name="start_date" id="start_date" class="form-control" value="{{ old('start_date', today()->toDateString()) }}" required readonly>
                <label for="email">{{ __('Start Date') }}</label>
                @error('start_date')
                <strong class="text-danger">{{ $message }}</strong>
                @enderror
            </div>

            <div class="form-floating mb-3">
                <input type="date" name="expiry_date" id="expiry_date" class="form-control @error('expiry_date') is-invalid @enderror" value="{{ old('expiry_date') }}" required readonly>
                <label for="expiry_date" class="form-label">{{ __('Expiry Date') }}</label>
                @error('expiry_date')
                <strong class="text-danger">{{ $message }}</strong>
                @enderror
            </div>

            <div class="form-floating mb-3 position-relative">
                <input type="password" class="form-control pe-5 @error('password') is-invalid @enderror" id="password" name="password" placeholder="{{ __('Password') }}" autocomplete="off">
                <label for="password">{{ __('Password') }}</label>

                <button type="button" class="btn btn-secondary toggle-password position-absolute top-0 end-0 h-100 border-start overflow-hidden btn-password-lable" data-target="#password">
                    <span class="text-show">Show</span>
                    <span class="text-hide d-none">Hide</span>
                </button>

                @error('password')
                <div class="invalid-feedback d-block">
                    {{ $message }}
                </div>
                @enderror
            </div>

            <div class="form-floating mb-3 position-relative">
                <input type="password" class="form-control pe-5 @error('password_confirmation') is-invalid @enderror" id="password_confirmation" name="password_confirmation" placeholder="{{ __('Password Confirmation') }}" autocomplete="off">
                <label for="password_confirmation">{{ __('Password Confirmation') }}</label>

                <button type="button" class="btn btn-secondary toggle-password position-absolute top-0 end-0 h-100 border-start overflow-hidden btn-password-lable" data-target="#password_confirmation">
                    <span class="text-show">Show</span>
                    <span class="text-hide d-none">Hide</span>
                </button>

                @error('password_confirmation')
                <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-check mt-3">
                <input class="form-check-input input-primary" type="checkbox" id="agree" name="agree" />
                <label class="form-check-label" for="agree">
                    <span class="h5 mb-0">
                        {{ __('Agree with') }}
                        <span><a href="{{ !empty($menu->slug) ? route('page', $menu->slug) : '#' }}">{{ __('Terms and conditions') }}</a>.</span>
                    </span>
                </label>
                @error('agree')
                <div class="invalid-agree text-danger" role="alert">
                    <strong>{{ $message }}</strong>
                </div>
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
                <button type="submit" class="btn btn-secondary p-2">{{ __('Sign Up') }}</button>
            </div>
            <hr />
            <div class="d-flex justify-content-center">
                <h5>{{ __('Already have an account?') }} <a class="ms-1 text-secondary" href="{{ route('login') }}">{{ __('Login in here') }}</a></h5>
            </div>
        </form>
    </div>
</div>
@endsection
@push('script-page')
@if( (captchaSettings()['cloudflare_recaptcha'] === 'on') )
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
<script>
    $(document).ready(function() {
        $(document).on('change', '#plan_id', function() {
            var plan_id = $('#plan_id').val();
            $.ajax({
                url: "{{ route('getDurationPlans') }}"
                , type: "GET"
                , data: {
                    plan_id: plan_id
                }
                , success: function(data) {

                    var duration = parseInt(data.duration, 10);
                    var start_date = $('#start_date').val();
                    let startDate = new Date(start_date);

                    if (isNaN(startDate.getTime())) {
                        console.error(
                            "Invalid date format. Please provide a valid date.");
                    } else if (isNaN(duration)) {
                        console.error(
                            "Invalid duration format. Please provide a valid number."
                        );
                    } else {
                        startDate.setMonth(startDate.getMonth() + duration);
                        const year = startDate.getFullYear();
                        const month = String(startDate.getMonth() + 1).padStart(2, '0');
                        const day = String(startDate.getDate()).padStart(2, '0');
                        const formattedEndDate = `${year}-${month}-${day}`;
                        $('#expiry_date').val(formattedEndDate);
                    }
                }
            , });
        });
    });
</script>
<script src="{{ asset('assets/js/pages/custom.js') }}"></script>
@endpush
