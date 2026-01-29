@extends('layouts.app')
@section('page-title')
{{ __('Verify Account') }}
@endsection
@section('breadcrumb')
<ul class="breadcrumb mb-0">
    <li class="breadcrumb-item active">
        <a href="#">
            {{ __('Verify Account') }}
        </a>
    </li>
</ul>
@endsection
@section('content')
<div class="row justify-content-center">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <h2 class="text-secondary mb-4">
                    <b>{{ __('Verify your Email Address') }}</b>
                </h2>
                @if (session('resent'))
                <div class="alert alert-secondary" role="alert">
                    {{ __('A fresh verification link has been sent to your email address.') }}
                </div>
                @endif
                <p class="mb-4">
                    {{ __('Before proceeding, please check your email for a verification link. We have sent an account verification email to your registered email inbox. Please check your email and follow the instructions to verify your account.') }}
                </p>
                <hr class="my-4" />
                <h5>
                    {{ __('If you did not receive the email') }}
                </h5>

                <form method="POST" action="{{ route('verification.resend') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-link p-0 ms-1 text-secondary align-baseline">
                        {{ __('click here to request another') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
