@extends('layouts.app')

@section('page-title')
    {{ __('Membership Access Error') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('website.home') }}">{{ __('Home') }}</a>
        </li>
        <li class="breadcrumb-item active">
            {{ __('Membership Error') }}
        </li>
    </ul>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5">
                <h2 class="text-danger mb-3">
                    <b>{{ __('Access Restricted') }}</b>
                </h2>

                @if (session('resent'))
                    <div class="alert alert-warning" role="alert">
                        {{ __('Your membership verification link has been resent.') }}
                    </div>
                @endif

                <p class="text-muted mb-4">
                    {{ __('You do not have access to this feature because your membership is inactive or your current plan does not include this feature.') }}
                </p>

                <a href="{{ route('subscription.plan.index') }}" class="btn btn-primary">
                    {{ __('Upgrade Membership') }}
                </a>
                <a href="{{ route('website.home') }}" class="btn btn-outline-secondary ms-2">
                    {{ __('Back to Home') }}
                </a>
            </div>
        </div>
    </div>
</div>
@endsection