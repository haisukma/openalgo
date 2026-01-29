@extends('layouts.auth')
@php
$settings = settings();
@endphp
@section('tab-title')
{{ __('Login') }}
@endsection
@push('script-page')
@endpush
@section('content')
<style>
    /* Chrome, Safari, Edge, Opera */
    input::-webkit-outer-spin-button,
    input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    /* Firefox */
    input[type=number] {
        -moz-appearance: textfield;
    }
</style>
<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="d-flex justify-content-center">
                <div class="auth-header">
                    <h2 class="text-secondary"><b>{{ settings()["app_name"] ?? 'App Name' }}</b></h2>
                    <h4 class="mx-2"><b>{{ __('Enter your 2FA Verification Code (OTP)') }}</b></h4>
                </div>
            </div>
        </div>

       <form action="{{ route('otp.check') }}" method="POST" id="loginForm" class="login-form">
            @csrf

            @if (session('error'))
                <div class="alert alert-danger mb-0" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @if (session('success'))
                <div class="alert alert-success mb-0" role="alert">
                    {{ session('success') }}
                </div>
            @endif

            <div class="row text-center">
                <div class="col-12">
                    <input type="number" name="otp" id="otp" class="form-control w-100 mx-2 mt-3 text-center @error('otp') is-invalid @enderror" placeholder="{{ __('Enter OTP Code') }}" min="0" max="999999" required />
                    @error('otp')
                        <span class="invalid-feedback d-block" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                    @enderror
                </div>
            </div>

            <div class="d-grid mt-4">
                <button type="submit" class="btn btn-secondary p-2">
                    {{ __('Continue') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
