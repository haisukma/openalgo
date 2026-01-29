@extends('layouts.auth')
@section('tab-title')
{{ __('Reset Password') }}
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="d-flex justify-content-center">
                <div class="auth-header">
                    <h2 class="text-secondary"><b>{{ __('Reset your password') }} </b></h2>
                    <p class="f-16 mt-2">{{ __('You have successfully verified your account. Enter') }} <br>
                        {{ __('new password below.') }}</p>
                </div>
            </div>
        </div>

        <form action="{{ route('password.update') }}" method="POST" id="loginForm">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            @if (session('status'))
                <div class="alert alert-secondary">
                    {{ session('status') }}
                </div>
            @endif

            <div class="form-floating mb-3">
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $request->get('email')) }}" placeholder="{{ __('Email address') }}" required>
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

            <div class="d-grid mt-4">
                <button type="submit" class="btn btn-secondary p-2">
                    {{ __('Update Password') }}
                </button>
            </div>
        </form>

    </div>
</div>
@endsection
@push('script-page')
<script src="{{ asset('assets/js/pages/custom.js') }}"></script>
@endpush
