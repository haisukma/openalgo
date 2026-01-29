@extends('layouts.app')

@section('page-title')
    {{ __('No Active Membership') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('website.home') }}">{{ __('Home') }}</a>
        </li>
        <li class="breadcrumb-item active">
            {{ __('No Active Membership') }}
        </li>
    </ul>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5">
                <h2 class="text-warning mb-3">
                    <b>{{ __('No Active Membership Found') }}</b>
                </h2>

                <p class="text-muted mb-4">
                    {{ __('You currently do not have an active membership. Please subscribe or renew your membership to access premium features.') }}
                </p>

                <a href="{{ route('subscription.plan.index') }}" class="btn btn-primary">
                    {{ __('View Membership Plans') }}
                </a>
                <a href="{{ route('website.home') }}" class="btn btn-outline-secondary ms-2">
                    {{ __('Back to Home') }}
                </a>
            </div>
        </div>
    </div>
</div>
@endsection