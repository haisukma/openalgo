@extends('layouts.auth')

@php
    $settings = settings();
@endphp

@section('tab-title')
    {{ __('Unauthorized') }}
@endsection

@push('script-page')
@endpush

@section('content')
    <div class="card">
        <div class="card-body text-center py-5">
            <div class="auth-header mb-4">
                <h2 class="text-danger"><b>{{ __('Unauthorized Access') }}</b></h2>
                <p class="f-16 mt-2 text-muted">
                    {{ __('You are not authorized to access this page. Please login or contact the administrator if you believe this is a mistake.') }}
                </p>
            </div>

            @guest
                <div class="d-grid mt-3">
                    <a href="{{ route('login') }}" class="btn btn-secondary p-2">
                        {{ __('Login') }}
                    </a>
                </div>
                <div class="d-grid mt-2">
                    <a href="{{ route('register') }}" class="btn btn-outline-secondary p-2">
                        {{ __('Register') }}
                    </a>
                </div>
            @else
                <div class="d-grid mt-3">
                    <a href="{{ route('website.home') }}" class="btn btn-secondary p-2">
                        {{ __('Back to Home') }}
                    </a>
                </div>
            @endguest
        </div>
    </div>
@endsection